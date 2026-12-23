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
 * Keeps the replaced version on each edit, forgets the versions of deleted posts and shows the history button.
 */
class history_listener implements EventSubscriberInterface
{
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
			'core.submit_post_modify_sql_data'			=> 'keep_version',
			'core.delete_posts_in_transaction_before'	=> 'add_table',
			'bryxfr.recyclebin.post_tables'				=> 'add_table',
			'core.delete_forum_content_before_query'	=> 'forget_forum',
			'core.delete_posts_after'					=> 'forget_posts',
			'core.viewtopic_modify_post_data'			=> 'count_versions',
			'core.viewtopic_modify_post_row'			=> 'add_button',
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
	 * Versions of deleted posts: phpBB erases them with the posts, so that an extension that keeps a copy of what is
	 * deleted, such as Recycle Bin, keeps them too.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_table($event)
	{
		if ($this->versions->installed())
		{
			$tables = $event['table_ary'];
			$tables[] = $this->versions->table();
			$event['table_ary'] = $tables;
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
	 * Deleted forum: the versions of its posts go too, before the posts are gone.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_forum($event)
	{
		if ($this->versions->installed())
		{
			$this->versions->forget_forum((int) $event['forum_id']);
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
}
