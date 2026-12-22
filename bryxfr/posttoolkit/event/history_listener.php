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

use bryxfr\posttoolkit\history\access;
use bryxfr\posttoolkit\history\versions;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Keeps the replaced version on each edit, forgets the versions of deleted posts, shows the history button and adds
 * the settings.
 */
class history_listener implements EventSubscriberInterface
{
	use post_settings;

	/** @var access */
	protected $access;

	/** @var versions */
	protected $versions;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\user */
	protected $user;

	/** @var array Number of versions of the posts of the topic page whose history the reader may see */
	protected $counts = array();

	/**
	 * Constructor
	 *
	 * @param access					$access
	 * @param versions					$versions
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\user				$user
	 */
	public function __construct(access $access, versions $versions, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\user $user)
	{
		$this->access = $access;
		$this->versions = $versions;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->user = $user;
	}

	/**
	 * Events listened to.
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.submit_post_modify_sql_data'	=> 'keep_version',
			'core.delete_posts_after'			=> 'forget_posts',
			'core.viewtopic_modify_post_data'	=> 'count_versions',
			'core.viewtopic_modify_post_row'	=> 'add_button',
			'core.acp_board_config_edit_add'	=> 'add_acp_settings',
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
		if (!$this->config['bryxfr_posttoolkit_history_enabled'] || strpos($event['post_mode'], 'edit') !== 0 || empty($event['data']['post_id']))
		{
			return;
		}

		$new = $event['sql_data'][POSTS_TABLE]['sql'] ?? array();
		$current = $this->versions->current((int) $event['data']['post_id']);

		if ($current !== null && versions::changed($current, $new))
		{
			$this->versions->save($current, (int) $this->user->data['user_id']);
		}
	}

	/**
	 * Deleted posts, alone or with their topic: their versions go too, even while the history is off.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_posts($event)
	{
		if ($this->versions->installed())
		{
			$this->versions->forget((array) $event['post_ids']);
		}
	}

	/**
	 * Topic page: number of versions of the posts whose history the reader may see, in one query. Readers who may see
	 * none cost no query.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function count_versions($event)
	{
		$post_ids = array();

		foreach ($event['rowset'] as $post_id => $row)
		{
			if ($this->access->can_read((int) $event['forum_id'], (int) $row['user_id']))
			{
				$post_ids[] = (int) $post_id;
			}
		}

		$this->counts = $this->versions->counts($post_ids);
	}

	/**
	 * Topic page: history button of the posts counted before.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_button($event)
	{
		$post_id = (int) $event['row']['post_id'];

		if (empty($this->counts[$post_id]))
		{
			return;
		}

		$this->language->add_lang('history', 'bryxfr/posttoolkit');

		$post_row = $event['post_row'];
		$post_row['U_BRYXFR_POSTTOOLKIT_HISTORY'] = $this->helper->route('bryxfr_posttoolkit_history_view', array('post_id' => $post_id));
		$post_row['BRYXFR_POSTTOOLKIT_HISTORY_COUNT'] = $this->counts[$post_id];
		$event['post_row'] = $post_row;
	}

	/**
	 * Settings in General › Posting › Post settings.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		// Saving the page would create the settings without their table
		if (!$this->versions->installed())
		{
			return;
		}

		$this->insert_post_settings($event, 'history', array(
			'legend_bryxfr_posttoolkit_history'		=> 'ACP_BRYXFR_POSTTOOLKIT_HISTORY',
			'bryxfr_posttoolkit_history_enabled'	=> array('lang' => 'ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			'bryxfr_posttoolkit_history_author'		=> array('lang' => 'ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			'bryxfr_posttoolkit_history_max'		=> array('lang' => 'ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX', 'validate' => 'int:1:100', 'type' => 'number:1:100', 'explain' => true),
			'bryxfr_posttoolkit_history_days'		=> array('lang' => 'ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS', 'validate' => 'int:0:3650', 'type' => 'number:0:3650', 'explain' => true, 'append' => ' ' . $this->language->lang('DAYS')),
		));
	}
}
