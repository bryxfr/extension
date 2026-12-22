<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\badges\event;

use bryxfr\badges\counter;
use bryxfr\badges\features;
use bryxfr\badges\rules;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Keeps the counters up to date, shows the level under the posts and the badges on the profiles, and adds the
 * settings.
 */
class listener implements EventSubscriberInterface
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
			'core.user_setup'						=> 'load_language',
			'core.submit_post_end'					=> 'count_post',
			'bryxfr.badges.reaction_after'			=> 'count_reaction',
			features::FORMER_EVENT					=> 'count_reaction',
			'core.delete_posts_after'				=> 'posts_deleted',
			'core.delete_topics_before_query'		=> 'topics_deleting',
			'core.delete_topics_after_query'		=> 'topics_deleted',
			'core.set_post_visibility_after'		=> 'post_visibility_changed',
			'core.set_topic_visibility_after'		=> 'topic_visibility_changed',
			'core.mcp_change_poster_after'			=> 'poster_changed',
			'core.move_posts_after'					=> 'posts_moved',
			'core.move_posts_sync_after'			=> 'posts_synced',
			'core.mcp_topics_merge_posts_after'		=> 'posts_synced',
			'core.mcp_forum_merge_topics_after'		=> 'posts_synced',
			'core.viewtopic_cache_user_data'		=> 'cache_level',
			'core.viewtopic_modify_post_row'		=> 'show_post_level',
			'core.memberlist_view_profile'			=> 'show_profile',
			'core.acp_board_config_edit_add'		=> 'add_acp_settings',
		);
	}

	/**
	 * Level names and notification texts, needed on every page for the notifications list.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function load_language($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = array(
			'ext_name'	=> 'bryxfr/badges',
			'lang_set'	=> 'levels',
		);
		$event['lang_set_ext'] = $lang_set_ext;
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
	 * Posts approved, disapproved, soft deleted or restored: reactions received by their authors recounted, and
	 * topics started when the first post changed. The level is checked, since phpBB also changed the post count.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function post_visibility_changed($event)
	{
		$posters = $this->counter->post_posters((array) $event['post_id']);
		$this->counter->refresh($posters, false, true);

		if (!empty($event['is_starter']))
		{
			$this->counter->refresh($this->counter->topic_posters(array((int) $event['topic_id'])), true, false);
		}
	}

	/**
	 * Topic approved, disapproved, soft deleted or restored: topics started by its author recounted.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function topic_visibility_changed($event)
	{
		$this->counter->refresh($this->counter->topic_posters(array((int) $event['topic_id'])));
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
		if (!features::levels($this->config) || empty($this->config[rules::CONFIG_PREFIX . 'post_level']) || (int) $event['poster_id'] === ANONYMOUS || (int) $row['user_type'] === USER_IGNORE)
		{
			return;
		}

		$user_cache_data = $event['user_cache_data'];
		$user_cache_data['bryxfr_badges_level'] = $this->rules->level($this->rules->points($this->rules->counters($row)));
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
		if (empty($user_poster_data['bryxfr_badges_level']))
		{
			return;
		}

		$level = $user_poster_data['bryxfr_badges_level'];
		$this->template->assign_var('S_BRYXFR_BADGES', true);

		$post_row = $event['post_row'];
		$post_row['BRYXFR_BADGES_LEVEL'] = $this->language->lang('BRYXFR_BADGES_LEVEL_' . strtoupper($level['key']));
		$post_row['BRYXFR_BADGES_LEVEL_KEY'] = $level['key'];
		$post_row['U_BRYXFR_BADGES'] = $this->helper->route('bryxfr_badges_page');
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
		if (!features::levels($this->config) || (int) $member['user_type'] === USER_IGNORE)
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/badges');

		$counters = $this->rules->counters($member);
		$points = $this->rules->points($counters);
		$level = $this->rules->level($points);

		foreach ($this->rules->badges($counters) as $key => $badge)
		{
			if ($badge['earned'])
			{
				$this->template->assign_block_vars('bryxfr_badges_profile', array(
					'ICON'		=> $badge['icon'],
					'NAME'		=> $this->language->lang('BRYXFR_BADGES_BADGE_' . strtoupper($key)),
					'EXPLAIN'	=> $this->language->lang('BRYXFR_BADGES_BADGE_' . strtoupper($key) . '_EXPLAIN'),
				));
			}
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_BADGES'				=> true,
			'BRYXFR_BADGES_LEVEL'			=> $this->language->lang('BRYXFR_BADGES_LEVEL_' . strtoupper($level['key'])),
			'BRYXFR_BADGES_LEVEL_KEY'		=> $level['key'],
			'BRYXFR_BADGES_POINTS'			=> $this->language->lang('BRYXFR_BADGES_POINTS', $points),
			'BRYXFR_BADGES_NEXT'			=> $level['next'] ? $this->language->lang('BRYXFR_BADGES_NEXT', $level['next'] - $points) : '',
			'U_BRYXFR_BADGES'				=> $this->helper->route('bryxfr_badges_page'),
		));
	}

	/**
	 * ACP › Board configuration › Board features: badges settings.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'features')
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/badges');

		$settings = array('legend_bryxfr_badges' => 'ACP_BRYXFR_BADGES');

		// The switch only exists once the migrations added it
		if (isset($this->config[features::LEVELS]))
		{
			$settings[features::LEVELS] = array('lang' => 'ACP_BRYXFR_BADGES_ENABLED', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true);
		}

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array_merge($settings, array(
			rules::CONFIG_PREFIX . 'post_level'			=> array('lang' => 'ACP_BRYXFR_BADGES_POST_LEVEL', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			rules::CONFIG_PREFIX . 'topic_points'		=> array('lang' => 'ACP_BRYXFR_BADGES_TOPIC_POINTS', 'validate' => 'int:0:100', 'type' => 'number:0:100', 'explain' => true),
			rules::CONFIG_PREFIX . 'reaction_points'	=> array('lang' => 'ACP_BRYXFR_BADGES_REACTION_POINTS', 'validate' => 'int:0:100', 'type' => 'number:0:100', 'explain' => true),
		)), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}
}
