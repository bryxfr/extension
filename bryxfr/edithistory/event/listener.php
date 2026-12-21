<?php
/**
 *
 * Edit History. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\edithistory\event;

use bryxfr\edithistory\versions;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Keeps the replaced version on each edit, forgets the versions of deleted posts, shows the History button and
 * adds the settings.
 */
class listener implements EventSubscriberInterface
{
	/** @var versions */
	protected $versions;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\user */
	protected $user;

	/** @var array Number of versions of the posts of the topic page */
	protected $counts = array();

	/**
	 * Constructor
	 *
	 * @param versions					$versions
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\user				$user
	 */
	public function __construct(versions $versions, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\user $user)
	{
		$this->versions = $versions;
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->user = $user;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.submit_post_modify_sql_data'		=> 'keep_version',
			'core.delete_posts_after'				=> 'forget_posts',
			'core.delete_topics_before_query'		=> 'forget_topics',
			'core.viewtopic_modify_post_data'		=> 'count_versions',
			'core.viewtopic_modify_post_row'		=> 'add_button',
			'core.acp_board_config_edit_add'		=> 'add_acp_settings',
		);
	}

	/**
	 * Before an edit is saved, keeps the version it replaces when the subject, the text or its formatting options change.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function keep_version($event)
	{
		if (strpos($event['post_mode'], 'edit') !== 0 || empty($event['data']['post_id']))
		{
			return;
		}

		$new = $event['sql_data'][POSTS_TABLE]['sql'] ?? array();
		$current = $this->versions->current((int) $event['data']['post_id']);

		if ($current === null)
		{
			return;
		}

		if (versions::changed($current, $new))
		{
			$this->versions->save($current, (int) $this->user->data['user_id']);
		}
	}

	/**
	 * Deleted posts: their versions go too.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_posts($event)
	{
		$this->versions->delete_posts((array) $event['post_ids']);
	}

	/**
	 * Deleted topics: the versions of their posts go too.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_topics($event)
	{
		$this->versions->delete_topics((array) $event['topic_ids']);
	}

	/**
	 * Topic page: number of versions of the posts whose history the reader may see, in one query.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function count_versions($event)
	{
		$forum_id = (int) $event['forum_id'];
		$post_ids = array();

		if (versions::moderator($this->auth, $this->user, $forum_id))
		{
			$post_ids = (array) $event['post_list'];
		}
		else if (versions::author($this->config, $this->user, (int) $this->user->data['user_id']))
		{
			foreach ($event['rowset'] as $post_id => $row)
			{
				if ((int) $row['user_id'] === (int) $this->user->data['user_id'])
				{
					$post_ids[] = (int) $post_id;
				}
			}
		}

		// Readers who may see no history cost no query.
		$this->counts = $this->versions->counts($post_ids);
	}

	/**
	 * Topic page: History button of a post with earlier versions, for users who may read them.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_button($event)
	{
		$row = $event['row'];
		$post_id = (int) $row['post_id'];

		if (empty($this->counts[$post_id]) || !versions::can_read($this->auth, $this->config, $this->user, (int) $row['forum_id'], (int) $row['user_id']))
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/edithistory');

		$post_row = $event['post_row'];
		$post_row['U_BRYXFR_EDITHISTORY'] = $this->helper->route('bryxfr_edithistory_view', array('post_id' => $post_id));
		$post_row['BRYXFR_EDITHISTORY_COUNT'] = $this->counts[$post_id];
		$event['post_row'] = $post_row;
	}

	/**
	 * ACP › Board configuration › Post settings: history settings.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'post')
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/edithistory');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_edithistory'				=> 'ACP_BRYXFR_EDITHISTORY',
			versions::CONFIG_PREFIX . 'author'		=> array('lang' => 'ACP_BRYXFR_EDITHISTORY_AUTHOR', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			versions::CONFIG_PREFIX . 'max'			=> array('lang' => 'ACP_BRYXFR_EDITHISTORY_MAX', 'validate' => 'int:1:100', 'type' => 'number:1:100', 'explain' => true),
			versions::CONFIG_PREFIX . 'days'		=> array('lang' => 'ACP_BRYXFR_EDITHISTORY_DAYS', 'validate' => 'int:0:3650', 'type' => 'number:0:3650', 'explain' => true, 'append' => ' ' . $this->language->lang('DAYS')),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}
}
