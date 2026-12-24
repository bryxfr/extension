<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\event;

use bryxfr\posttoolkit\models\catalog;
use bryxfr\posttoolkit\controller\models as controller;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Permissions, and the list of templates above the editor of posts, the quick reply and private messages.
 */
class models_listener implements EventSubscriberInterface
{
	/** @var catalog */
	protected $catalog;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var int Recipient of the private message being written */
	protected $recipient = 0;

	/**
	 * Constructor
	 *
	 * @param catalog							$catalog
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(catalog $catalog, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->catalog = $catalog;
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->db = $db;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * Assign functions defined in this class to event listeners in the core
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'								=> 'add_permissions',
			'core.posting_modify_template_vars'				=> 'show_in_posting',
			'core.viewtopic_modify_quick_reply_template_vars'	=> 'show_in_quick_reply',
			'core.ucp_pm_compose_modify_data'				=> 'find_recipient',
			'core.message_list_actions'						=> 'follow_recipients',
			'core.ucp_pm_compose_template'					=> 'show_in_pm',
		);
	}

	/**
	 * Adds the permissions of the extension.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permissions($event)
	{
		$permissions = $event['permissions'];
		$permissions['f_bryxfr_posttoolkit_models'] = array('lang' => 'ACL_F_BRYXFR_POSTTOOLKIT_MODELS', 'cat' => 'post');
		$permissions['u_bryxfr_posttoolkit_models_pm'] = array('lang' => 'ACL_U_BRYXFR_POSTTOOLKIT_MODELS_PM', 'cat' => 'pm');
		$permissions['a_bryxfr_posttoolkit_models'] = array('lang' => 'ACL_A_BRYXFR_POSTTOOLKIT_MODELS', 'cat' => 'posting');
		$event['permissions'] = $permissions;
	}

	/**
	 * Offers the templates in the editor of posts. The post replied to is the last one of the topic, or the quoted one.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_in_posting($event)
	{
		$post_data = $event['post_data'];
		$post_id = 0;

		if ($event['mode'] === 'quote')
		{
			$post_id = (int) $event['post_id'];
		}
		else if ($event['mode'] === 'reply' && !empty($post_data['topic_last_post_id']))
		{
			$post_id = (int) $post_data['topic_last_post_id'];
		}

		$this->assign((int) $event['forum_id'], array(
			't'	=> (int) $event['topic_id'],
			'p'	=> $post_id,
		));
	}

	/**
	 * Offers the templates in the quick reply, replying to the last post of the topic.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_in_quick_reply($event)
	{
		$topic_data = $event['topic_data'];

		$this->assign((int) $topic_data['forum_id'], array(
			't'	=> (int) $topic_data['topic_id'],
			'p'	=> (int) $topic_data['topic_last_post_id'],
		));
	}

	/**
	 * Keeps the recipient of the private message: the member chosen, or the author of the message replied to.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function find_recipient($event)
	{
		$this->recipient = (int) $event['to_user_id'];

		if ($this->recipient || !$event['msg_id'] || !in_array($event['action'], array('reply', 'quote'), true))
		{
			return;
		}

		// Only a message the member received gives its author
		$sql = 'SELECT p.author_id
			FROM ' . PRIVMSGS_TABLE . ' p, ' . PRIVMSGS_TO_TABLE . ' t
			WHERE p.msg_id = ' . (int) $event['msg_id'] . '
				AND t.msg_id = p.msg_id
				AND t.user_id = ' . (int) $this->user->data['user_id'];
		$result = $this->db->sql_query_limit($sql, 1);
		$this->recipient = (int) $this->db->sql_fetchfield('author_id');
		$this->db->sql_freeresult($result);
	}

	/**
	 * Follows the recipients added or removed with the form: the first one when the member kept is not in the list.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function follow_recipients($event)
	{
		$recipients = isset($event['address_list']['u']) ? $event['address_list']['u'] : array();
		$shown = array_keys($recipients, 'to');

		// The name goes into the message: that of a hidden recipient is only given when nobody else reads it
		if (!$shown && count($recipients) === 1 && empty($event['address_list']['g']))
		{
			$shown = array_keys($recipients);
		}

		if (!in_array($this->recipient, $shown, true))
		{
			$this->recipient = $shown ? (int) $shown[0] : 0;
		}
	}

	/**
	 * Offers the templates in the editor of private messages.
	 *
	 * @return void
	 */
	public function show_in_pm()
	{
		$this->assign(0, array('u' => $this->recipient));
	}

	/**
	 * Titles of the templates offered here, with the address of their text. The text itself is only sent on insertion.
	 *
	 * @param int	$forum_id
	 * @param array	$context	Topic (t), post (p) or recipient (u) the variables come from
	 * @return void
	 */
	protected function assign($forum_id, array $context)
	{
		if (!$this->config['bryxfr_posttoolkit_models_enabled'] || !controller::allowed($this->auth, $forum_id))
		{
			return;
		}

		$models = $this->catalog->visible($forum_id);
		if (!$models)
		{
			return;
		}

		$this->language->add_lang('models', 'bryxfr/posttoolkit');
		$params = array_filter(array_merge(array('f' => $forum_id), $context));

		foreach ($models as $model)
		{
			$this->template->assign_block_vars('bryxfr_posttoolkit_models', array(
				'TITLE'		=> $model['title'],
				'U_CONTENT'	=> $this->helper->route('bryxfr_posttoolkit_models_content', array_merge(array('model_id' => $model['id']), $params)),
			));
		}

		$this->template->assign_var('S_BRYXFR_POSTTOOLKIT_MODELS', true);
	}
}
