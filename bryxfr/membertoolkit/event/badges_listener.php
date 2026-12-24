<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use bryxfr\membertoolkit\badges\counter;
use bryxfr\membertoolkit\badges\rules;
use bryxfr\membertoolkit\features;

/**
 * Keeps the counters up to date, shows the level under the name of the authors and the badges on the profiles.
 */
class badges_listener implements EventSubscriberInterface
{
	/** @var rules */
	protected $rules;

	/** @var counter */
	protected $counter;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var array Authors of the topics about to be deleted */
	protected $deleting = array();

	/** @var array Members to recount once phpBB has deleted accounts or forums */
	protected $pending = array();

	/** @var array Topics that lost posts: when the first one is gone, phpBB then gives the topic to another author */
	protected $shortened = array();

	/** @var array Author of a topic whose first post is about to be hidden or shown */
	protected $starter = array();

	/** @var array Topics and authors touched by posts moved before the topics are synchronised */
	protected $moved = array('topics' => array(), 'posters' => array());

	/**
	 * Constructor
	 *
	 * @param rules						$rules
	 * @param counter					$counter
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 */
	public function __construct(rules $rules, counter $counter, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->rules = $rules;
		$this->counter = $counter;
		$this->config = $config;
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
			'core.submit_post_end'					=> 'count_post',
			'bryxfr.membertoolkit.reaction_after'			=> 'count_reaction',
			'core.delete_posts_after'				=> 'posts_deleted',
			'core.delete_post_after'				=> 'post_deleted',
			'core.delete_topics_before_query'		=> 'topics_deleting',
			'core.delete_topics_after_query'		=> 'topics_deleted',
			'core.delete_forum_content_before_query'	=> 'forum_deleting',
			'core.adm_page_footer'					=> 'content_deleted',
			'core.page_footer'						=> 'content_deleted',
			'core.delete_user_before'				=> 'users_deleting',
			'core.delete_user_after'				=> array('content_deleted', -10),
			'core.set_post_visibility_before_sql'	=> 'post_visibility_changing',
			'core.set_post_visibility_after'		=> 'post_visibility_changed',
			'core.set_topic_visibility_after'		=> 'topic_visibility_changed',
			'core.mcp_change_poster_after'			=> 'poster_changed',
			'core.move_posts_after'					=> 'posts_moved',
			'core.move_posts_sync_after'			=> 'posts_synced',
			'core.mcp_topics_merge_posts_after'		=> 'posts_synced',
			'core.mcp_forum_merge_topics_after'		=> 'posts_synced',
			'bryxfr.recyclebin.restored'			=> 'posts_restored',
			'core.viewtopic_cache_user_data'		=> 'cache_level',
			'core.viewtopic_modify_post_row'		=> 'show_post_level',
			'core.memberlist_view_profile'			=> 'show_profile',
		);
	}

	/**
	 * New post: topics started recounted for a new topic, level of the author checked.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function count_post($event)
	{
		if (!in_array($event['mode'], array('post', 'reply', 'quote'), true))
		{
			return;
		}

		$user_id = (int) $this->user->data['user_id'];

		if ($event['mode'] === 'post')
		{
			$this->counter->refresh(array($user_id), true, false);
		}
		else
		{
			$this->counter->check(array($user_id));
		}
	}

	/**
	 * Posts deleted: reactions received by their authors recounted (topics too, for a deleted first post).
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function posts_deleted($event)
	{
		$this->counter->refresh((array) $event['poster_ids']);

		if ($event['where_type'] !== 'topic_id')
		{
			$this->shortened = array_merge($this->shortened, (array) $event['topic_ids']);
		}
	}

	/**
	 * Post deleted from its topic: when it was the first one, phpBB has just given the topic to the author of the next.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function post_deleted($event)
	{
		if ($event['post_mode'] === 'delete_first_post')
		{
			$this->counter->refresh($this->counter->topic_posters(array((int) $event['topic_id'])), true, false);
		}
	}

	/**
	 * Topics about to be deleted: their authors are noted, to recount them once the topics are gone.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function topics_deleting($event)
	{
		$this->deleting = array_merge($this->deleting, $this->counter->topic_posters((array) $event['topic_ids']));
	}

	/**
	 * Topics deleted: topics started by their authors recounted.
	 *
	 * @return void
	 */
	public function topics_deleted()
	{
		$posters = $this->deleting;
		$this->deleting = array();

		$this->counter->refresh($posters, true, false);
	}

	/**
	 * Forum about to be deleted with its content: the authors of its topics and posts are noted.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forum_deleting($event)
	{
		$this->pending = array_merge($this->pending, $this->counter->forum_members((int) $event['forum_id']));
	}

	/**
	 * Members about to be deleted: the authors of the posts they reacted to are noted.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function users_deleting($event)
	{
		$this->pending = array_merge($this->pending, $this->counter->reacted_by((array) $event['user_ids']));
	}

	/**
	 * Posts or forums deleted (phpBB then shows its message), or members deleted with their reactions: noted members
	 * recounted, with the current authors of the topics that lost posts.
	 *
	 * @return void
	 */
	public function content_deleted()
	{
		$posters = array_merge($this->pending, $this->counter->topic_posters($this->shortened));
		$this->pending = $this->shortened = array();

		$this->counter->refresh($posters);
	}

	/**
	 * Posts put back by Recycle Bin: all the authors of their topics recounted, as a first post changes the author of the
	 * topic.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function posts_restored($event)
	{
		$this->counter->refresh($this->counter->topic_members((array) $event['topic_ids']));
	}

	/**
	 * First post of a topic about to be hidden or shown: phpBB gives the topic to another author, the current one is noted.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function post_visibility_changing($event)
	{
		$this->starter = !empty($event['is_starter']) ? $this->counter->topic_posters(array((int) $event['topic_id'])) : array();
	}

	/**
	 * Posts approved, disapproved, soft deleted or restored: reactions received by their authors recounted, and
	 * topics started when the first post changed. The level is checked, since phpBB also changed the post count.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function post_visibility_changed($event)
	{
		$posters = $this->counter->post_posters((array) $event['post_id']);
		$is_starter = !empty($event['is_starter']);

		if ($is_starter)
		{
			// The former and the new author of the topic too
			$posters = array_merge($posters, $this->starter, $this->counter->topic_posters(array((int) $event['topic_id'])));
		}

		$this->counter->refresh($posters, $is_starter, true);
	}

	/**
	 * Topic approved, disapproved, soft deleted or restored: topics started by its author and reactions received by the
	 * authors of its posts recounted.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function topic_visibility_changed($event)
	{
		$this->counter->refresh($this->counter->topic_posters(array((int) $event['topic_id'])), true, false);
		$this->counter->refresh($this->counter->topic_members(array((int) $event['topic_id'])), false, true);
	}

	/**
	 * Author of a post changed by a moderator: former and new authors recounted.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function poster_changed($event)
	{
		$this->counter->refresh(array((int) $event['post_info']['poster_id'], (int) $event['userdata']['user_id']));
	}

	/**
	 * Posts moved: authors of the moved posts and of the topics involved are noted, and recounted once the topics
	 * are synchronised.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function posts_moved($event)
	{
		$topic_ids = array_merge((array) $event['topic_ids'], array((int) $event['topic_id']));

		$this->moved['topics'] = array_merge($this->moved['topics'], $topic_ids);
		$this->moved['posters'] = array_merge($this->moved['posters'], $this->counter->topic_posters($topic_ids), $this->counter->post_posters((array) $event['post_ids']));
	}

	/**
	 * Topics synchronised after posts were moved, split or merged: noted authors and current topic authors
	 * recounted.
	 *
	 * @return void
	 */
	public function posts_synced()
	{
		if (!$this->moved['topics'])
		{
			return;
		}

		$posters = array_merge($this->moved['posters'], $this->counter->topic_posters($this->moved['topics']));
		$this->moved = array('topics' => array(), 'posters' => array());

		$this->counter->refresh($posters);
	}

	/**
	 * Counts the reactions received.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function count_reaction($event)
	{
		$poster_id = (int) $event['poster_id'];
		if ($poster_id === ANONYMOUS || $poster_id === (int) $event['user_id'])
		{
			return;
		}

		if ($event['old'] === '' && $event['new'] !== '')
		{
			$this->counter->reacted($poster_id, 1);
		}
		else if ($event['old'] !== '' && $event['new'] === '')
		{
			$this->counter->reacted($poster_id, -1);
		}
	}

	/**
	 * Computes the level of each author of the topic page once.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function cache_level($event)
	{
		$row = $event['row'];
		if (!$this->config[features::BADGES] || empty($this->config[rules::CONFIG_PREFIX . 'post_level']) || (int) $event['poster_id'] === ANONYMOUS || (int) $row['user_type'] === USER_IGNORE)
		{
			return;
		}

		$user_cache_data = $event['user_cache_data'];
		$user_cache_data['bryxfr_mtk_badges_level'] = $this->rules->level($this->rules->points($this->rules->counters($row)));
		$event['user_cache_data'] = $user_cache_data;
	}

	/**
	 * Level under the name of the author of a post.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_post_level($event)
	{
		$user_poster_data = $event['user_poster_data'];
		if (empty($user_poster_data['bryxfr_mtk_badges_level']))
		{
			return;
		}

		$level = $user_poster_data['bryxfr_mtk_badges_level'];
		$this->template->assign_var('S_BRYXFR_MTK_BADGES', true);

		$post_row = $event['post_row'];
		$post_row['BRYXFR_MTK_BADGES_LEVEL'] = $this->language->lang('BRYXFR_MTK_BADGES_LEVEL_' . strtoupper($level['key']));
		$post_row['BRYXFR_MTK_BADGES_LEVEL_KEY'] = $level['key'];
		$post_row['U_BRYXFR_MTK_BADGES'] = $this->helper->route('bryxfr_membertoolkit_badges');
		$event['post_row'] = $post_row;
	}

	/**
	 * Level, points and badges on the profile of a member.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_profile($event)
	{
		$member = $event['member'];
		if (!$this->config[features::BADGES] || (int) $member['user_type'] === USER_IGNORE)
		{
			return;
		}

		$this->language->add_lang('badges', 'bryxfr/membertoolkit');

		$counters = $this->rules->counters($member);
		$points = $this->rules->points($counters);
		$level = $this->rules->level($points);

		foreach ($this->rules->badges($counters) as $key => $badge)
		{
			if ($badge['earned'])
			{
				$this->template->assign_block_vars('bryxfr_mtk_badges_profile', array(
					'ICON'		=> $badge['icon'],
					'NAME'		=> $this->language->lang('BRYXFR_MTK_BADGES_BADGE_' . strtoupper($key)),
					'EXPLAIN'	=> $this->language->lang('BRYXFR_MTK_BADGES_BADGE_' . strtoupper($key) . '_EXPLAIN'),
				));
			}
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_MTK_BADGES'				=> true,
			'BRYXFR_MTK_BADGES_LEVEL'			=> $this->language->lang('BRYXFR_MTK_BADGES_LEVEL_' . strtoupper($level['key'])),
			'BRYXFR_MTK_BADGES_LEVEL_KEY'		=> $level['key'],
			'BRYXFR_MTK_BADGES_POINTS'			=> $this->language->lang('BRYXFR_MTK_BADGES_POINTS', $points),
			'BRYXFR_MTK_BADGES_NEXT'			=> $level['next'] ? $this->language->lang('BRYXFR_MTK_BADGES_NEXT', $level['next'] - $points) : '',
			'U_BRYXFR_MTK_BADGES'				=> $this->helper->route('bryxfr_membertoolkit_badges'),
		));
	}
}
