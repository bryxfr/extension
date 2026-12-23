<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\event;

use bryxfr\aiassistant\account;
use bryxfr\aiassistant\answers;
use bryxfr\aiassistant\controller\run;
use bryxfr\aiassistant\intake;
use bryxfr\aiassistant\jobs;
use bryxfr\aiassistant\ledger;
use bryxfr\aiassistant\members;
use bryxfr\aiassistant\settings;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds the messages the assistant has to answer to the queue, and shows on the board that it is an AI.
 */
class listener implements EventSubscriberInterface
{
	/** @var account */
	protected $account;

	/** @var intake */
	protected $intake;

	/** @var jobs */
	protected $jobs;

	/** @var ledger */
	protected $ledger;

	/** @var members */
	protected $members;

	/** @var settings */
	protected $settings;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param account					$account
	 * @param intake					$intake
	 * @param jobs						$jobs
	 * @param ledger					$ledger
	 * @param members					$members
	 * @param settings					$settings
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 */
	public function __construct(account $account, intake $intake, jobs $jobs, ledger $ledger, members $members, settings $settings, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->account = $account;
		$this->intake = $intake;
		$this->jobs = $jobs;
		$this->ledger = $ledger;
		$this->members = $members;
		$this->settings = $settings;
		$this->helper = $helper;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'								=> 'add_permissions',
			'core.submit_post_end'							=> 'receive_post',
			'core.approve_posts_after'						=> 'receive_approved_posts',
			'core.approve_topics_after'						=> 'receive_approved_topics',
			'core.viewforum_modify_page_title'				=> 'show_in_forum',
			'core.posting_modify_template_vars'				=> 'show_in_editor',
			'core.viewtopic_assign_template_vars_before'	=> 'show_in_topic',
			'core.viewtopic_modify_post_row'				=> 'mark_post',
			'core.delete_user_after'						=> 'forget_users',
		);
	}

	/**
	 * Permissions, in the Misc tabs.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permissions($event)
	{
		$permissions = $event['permissions'];
		$permissions['a_bryxfr_aiassistant'] = array('lang' => 'ACL_A_BRYXFR_AIASSISTANT', 'cat' => 'misc');
		$permissions['u_bryxfr_aiassistant'] = array('lang' => 'ACL_U_BRYXFR_AIASSISTANT', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * New message, once it is visible.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function receive_post($event)
	{
		if (strpos($event['mode'], 'edit') !== 0 && (int) $event['post_visibility'] === ITEM_APPROVED && $this->intake->mode((int) $event['data']['forum_id']) !== answers::NEVER)
		{
			$this->intake->receive((int) $event['data']['post_id']);
		}
	}

	/**
	 * Messages approved from the moderation queue.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function receive_approved_posts($event)
	{
		if ($event['action'] === 'approve')
		{
			foreach (array_keys($event['post_info']) as $post_id)
			{
				$this->intake->receive((int) $post_id);
			}
		}
	}

	/**
	 * Topics approved from the moderation queue: their first message.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function receive_approved_topics($event)
	{
		if ($event['action'] === 'approve')
		{
			foreach ($event['topic_info'] as $topic)
			{
				$this->intake->receive((int) $topic['topic_first_post_id']);
			}
		}
	}

	/**
	 * List of topics: notice of the forum.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_in_forum($event)
	{
		$this->show_notice((int) $event['forum_id']);
	}

	/**
	 * Editor of a new message: notice of the forum.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_in_editor($event)
	{
		if (in_array($event['mode'], array('post', 'reply', 'quote'), true))
		{
			$this->show_notice((int) $event['forum_id']);
		}
	}

	/**
	 * Topic: notice of the forum, and where the answer to the last message stands.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_in_topic($event)
	{
		$topic_id = (int) $event['topic_id'];

		if (!$this->show_notice((int) $event['forum_id']) || !members::is_member($this->user))
		{
			return;
		}

		$state = $this->intake->state($event['topic_data'], (int) $this->user->data['user_id']);

		if ($state === null)
		{
			return;
		}

		if ($state['objection'] !== '')
		{
			$this->template->assign_vars(array(
				'BRYXFR_AIASSISTANT_STATE'		=> $this->language->lang('BRYXFR_AIASSISTANT_OBJECTION_' . $state['objection'], (int) $this->settings->get('daily_limit')),
				'U_BRYXFR_AIASSISTANT_ACCEPT'	=> in_array($state['objection'], array(intake::CONDITIONS, intake::OFFER), true) ? $this->helper->route('bryxfr_aiassistant_about', array('t' => $topic_id)) : '',
			));

			return;
		}

		$job = $state['job'];
		$is_failed = (int) $job['job_status'] === jobs::FAILED;
		$failure = $job['job_error'] === 'BUDGET' ? 'BRYXFR_AIASSISTANT_BUDGET' : 'BRYXFR_AIASSISTANT_FAILED';
		$progress = $job['job_key'] === '' ? 'BRYXFR_AIASSISTANT_WRITING' : 'BRYXFR_AIASSISTANT_READING';

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_STATE'		=> $this->language->lang($is_failed ? $failure : $progress),
			'U_BRYXFR_AIASSISTANT_RUN'		=> $is_failed ? '' : $this->helper->route('bryxfr_aiassistant_run', array('job_id' => (int) $job['job_id'])),
			'BRYXFR_AIASSISTANT_RUN_HASH'	=> generate_link_hash(run::TOKEN),
			'S_BRYXFR_AIASSISTANT_OWN'		=> (int) $job['user_id'] === (int) $this->user->data['user_id'],
		));
	}

	/**
	 * Marks the messages of the assistant: they say that an AI wrote them, whatever the rank of the account.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function mark_post($event)
	{
		if ((int) $event['poster_id'] === $this->account->id())
		{
			$this->language->add_lang('common', 'bryxfr/aiassistant');

			$post_row = $event['post_row'];
			$post_row['S_BRYXFR_AIASSISTANT'] = true;
			$event['post_row'] = $post_row;
		}
	}

	/**
	 * Deleted members: nothing about them stays. The assistant stops when its own account is deleted.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_users($event)
	{
		$user_ids = array_map('intval', (array) $event['user_ids']);

		$this->members->withdraw($user_ids);
		$this->jobs->forget($user_ids);
		$this->ledger->forget($user_ids);

		if ($this->account->id() && in_array($this->account->id(), $user_ids, true))
		{
			$this->settings->remove_account();
		}
	}

	/**
	 * Notice of a forum where the assistant writes.
	 *
	 * @param int $forum_id
	 * @return bool False when it does not write there
	 */
	protected function show_notice($forum_id)
	{
		$mode = $this->intake->mode($forum_id);

		if ($mode === answers::NEVER)
		{
			return false;
		}

		$this->language->add_lang('common', 'bryxfr/aiassistant');
		$name = $this->account->name();
		$notice = $mode === answers::MESSAGES
			? $this->language->lang('BRYXFR_AIASSISTANT_NOTICE_TALK')
			: $this->language->lang('BRYXFR_AIASSISTANT_NOTICE_ANSWERS', strpos($name, ' ') === false ? '@' . $name : '@&quot;' . $name . '&quot;');

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_NOTICE'		=> $notice,
			'U_BRYXFR_AIASSISTANT_ABOUT'	=> $this->helper->route('bryxfr_aiassistant_about'),
		));

		return true;
	}
}
