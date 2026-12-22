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

use bryxfr\badges\features;
use bryxfr\badges\reactions\bar;
use bryxfr\badges\reactions\manager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shows the reactions bar under the posts and the most appreciated posts of long topics, forgets the reactions of
 * deleted posts and members, and adds the permission and the settings.
 *
 * Stays out of the way of the former Reactions extension until the migrations took it over. Once they did, the
 * reactions of deleted posts and members are forgotten even while reactions are off.
 */
class reactions_listener implements EventSubscriberInterface
{
	/** @var manager */
	protected $manager;

	/** @var bar */
	protected $bar;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var array Counters, own reactions and latest members of the posts of the topic page */
	protected $page = array(array(), array(), array());

	/**
	 * Constructor
	 *
	 * @param manager					$manager
	 * @param bar						$bar
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 * @param string					$root_path
	 * @param string					$php_ext
	 */
	public function __construct(manager $manager, bar $bar, \phpbb\config\config $config, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->manager = $manager;
		$this->bar = $bar;
		$this->config = $config;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup'								=> 'load_language',
			'core.permissions'								=> 'add_permission',
			'core.viewtopic_assign_template_vars_before'	=> 'show_top_posts',
			'core.viewtopic_modify_post_data'				=> 'load_page',
			'core.viewtopic_modify_post_row'				=> 'add_bar',
			'core.delete_posts_after'						=> 'forget_posts',
			'core.delete_topics_before_query'				=> 'forget_topics',
			'core.delete_user_after'						=> 'forget_users',
			'core.acp_board_config_edit_add'				=> 'add_acp_settings',
		);
	}

	/**
	 * Notification texts, needed on every page for the notifications list.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function load_language($event)
	{
		if (!features::merged($this->config))
		{
			return;
		}

		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = array(
			'ext_name'	=> 'bryxfr/badges',
			'lang_set'	=> 'notifications',
		);
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	 * Permission to react, in the Misc tab of the user permissions.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		if (!features::merged($this->config))
		{
			return;
		}

		$permissions = $event['permissions'];
		$permissions['u_bryxfr_reactions'] = array('lang' => 'ACL_U_BRYXFR_REACTIONS', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * Includes the styles and, on the first page of long topics, lists the most appreciated posts.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_top_posts($event)
	{
		if (!$this->enabled())
		{
			return;
		}

		$this->language->add_lang('reactions', 'bryxfr/badges');
		$this->template->assign_var('S_BRYXFR_BADGES_REACTIONS', true);

		$topic_data = $event['topic_data'];
		$min_posts = (int) $this->config[manager::CONFIG_PREFIX . 'top_posts'];

		if ($min_posts <= 0 || !empty($this->user->data['is_bot']) || (int) $event['start'] !== 0 || (int) $topic_data['topic_posts_approved'] < $min_posts)
		{
			return;
		}

		foreach ($this->manager->top((int) $event['topic_id']) as $row)
		{
			$post_id = (int) $row['post_id'];

			$excerpt = $this->bar->excerpt((string) $row['post_text'], (string) $row['bbcode_uid']);

			$this->template->assign_block_vars('bryxfr_badges_reactions_top', array(
				'EXCERPT'	=> ($excerpt !== '') ? $excerpt : censor_text($row['post_subject']),
				'AUTHOR'	=> get_username_string('full', $row['poster_id'], $row['username'], $row['user_colour'], $row['post_username']),
				'TIME'		=> $this->user->format_date((int) $row['post_time']),
				'TOTAL'		=> $this->language->lang('BRYXFR_REACTIONS_COUNT', (int) $row['total']),
				'U_POST'	=> append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 'p=' . $post_id) . '#p' . $post_id,
			));
		}
	}

	/**
	 * Reads the reactions of the posts of the page at once.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function load_page($event)
	{
		if (!$this->enabled())
		{
			return;
		}

		$this->page = $this->bar->load(array_map('intval', $event['post_list']));
	}

	/**
	 * Reactions bar of a post.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_bar($event)
	{
		if (!$this->enabled())
		{
			return;
		}

		$row = $event['row'];
		$topic_data = $event['topic_data'];
		$post_id = (int) $row['post_id'];
		list($counts, $own, $latest) = $this->page;

		$can_react = $this->manager->can_react(array(
			'poster_id'			=> (int) $event['poster_id'],
			'forum_id'			=> (int) $topic_data['forum_id'],
			'post_visibility'	=> (int) $row['post_visibility'],
			'topic_status'		=> (int) $topic_data['topic_status'],
			'forum_status'		=> (int) $topic_data['forum_status'],
		));

		$post_row = $event['post_row'];
		$post_row['BRYXFR_BADGES_REACTIONS'] = $this->bar->build(
			$post_id,
			$can_react,
			isset($counts[$post_id]) ? $counts[$post_id] : array(),
			isset($own[$post_id]) ? $own[$post_id] : '',
			isset($latest[$post_id]) ? $latest[$post_id] : array()
		);
		$event['post_row'] = $post_row;
	}

	/**
	 * Forgets the reactions to deleted posts.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_posts($event)
	{
		if (!features::merged($this->config))
		{
			return;
		}

		$this->manager->delete_posts((array) $event['post_ids']);
	}

	/**
	 * Forgets the reactions to the posts of deleted topics, before the posts are gone.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_topics($event)
	{
		if (!features::merged($this->config))
		{
			return;
		}

		$this->manager->delete_topics((array) $event['topic_ids']);
	}

	/**
	 * Forgets the reactions of deleted members.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_users($event)
	{
		if (!features::merged($this->config))
		{
			return;
		}

		$this->manager->delete_users((array) $event['user_ids']);
	}

	/**
	 * ACP › Board configuration › Board features: reactions settings.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'features' || !features::merged($this->config))
		{
			return;
		}

		$this->language->add_lang('reactions', 'bryxfr/badges');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_reactions'					=> 'ACP_BRYXFR_REACTIONS',
			features::REACTIONS							=> array('lang' => 'ACP_BRYXFR_REACTIONS_ENABLED', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			manager::CONFIG_PREFIX . 'top_posts'		=> array('lang' => 'ACP_BRYXFR_REACTIONS_TOP_POSTS', 'validate' => 'int:0:100000', 'type' => 'number:0:100000', 'explain' => true),
			manager::CONFIG_PREFIX . 'top_count'		=> array('lang' => 'ACP_BRYXFR_REACTIONS_TOP_COUNT', 'validate' => 'int:1:10', 'type' => 'number:1:10', 'explain' => true),
			manager::CONFIG_PREFIX . 'rate'				=> array('lang' => 'ACP_BRYXFR_REACTIONS_RATE', 'validate' => 'int:0:1000', 'type' => 'number:0:1000', 'explain' => true),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Whether members can react through this extension.
	 *
	 * @return bool
	 */
	protected function enabled()
	{
		return features::merged($this->config) && $this->config[features::REACTIONS];
	}
}
