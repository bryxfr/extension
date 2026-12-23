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
use bryxfr\membertoolkit\features;
use bryxfr\membertoolkit\reactions\bar;
use bryxfr\membertoolkit\reactions\manager;

/**
 * Shows the reactions bar under the posts and the most appreciated posts of long topics, and forgets the reactions of
 * deleted posts and members, even while reactions are off.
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
			'core.viewtopic_assign_template_vars_before'	=> 'show_top_posts',
			'core.viewtopic_modify_post_data'				=> 'load_page',
			'core.viewtopic_modify_post_row'				=> 'add_bar',
			'core.delete_posts_in_transaction_before'		=> 'add_table',
			'bryxfr.recyclebin.post_tables'					=> 'add_table',
			'core.delete_posts_after'						=> 'forget_posts',
			'core.delete_topics_before_query'				=> 'forget_topics',
			'core.delete_forum_content_before_query'		=> 'forget_forum',
			'core.delete_user_after'						=> 'forget_users',
		);
	}

	/**
	 * Includes the styles and, on the first page of long topics, lists the most appreciated posts.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_top_posts($event)
	{
		if (!$this->config[features::REACTIONS])
		{
			return;
		}

		$this->language->add_lang('reactions', 'bryxfr/membertoolkit');
		$this->template->assign_var('S_BRYXFR_MTK_REACTIONS', true);

		$topic_data = $event['topic_data'];
		$min_posts = (int) $this->config[manager::CONFIG_PREFIX . 'top_posts'];

		if ($min_posts <= 0 || !empty($this->user->data['is_bot']) || (int) $event['start'] !== 0 || (int) $topic_data['topic_posts_approved'] < $min_posts)
		{
			return;
		}

		$rows = $this->manager->top((int) $event['topic_id']);
		$foes = $this->manager->foes(array_column($rows, 'poster_id'));

		foreach ($rows as $row)
		{
			// phpBB folds the posts of the members on the ignore list
			if (in_array((int) $row['poster_id'], $foes, true))
			{
				continue;
			}

			$post_id = (int) $row['post_id'];

			$excerpt = $this->bar->excerpt((string) $row['post_text'], (string) $row['bbcode_uid']);

			$this->template->assign_block_vars('bryxfr_mtk_reactions_top', array(
				'EXCERPT'	=> ($excerpt !== '') ? $excerpt : censor_text($row['post_subject']),
				'AUTHOR'	=> get_username_string('full', $row['poster_id'], $row['username'], $row['user_colour'], $row['post_username']),
				'TIME'		=> $this->user->format_date((int) $row['post_time']),
				'TOTAL'		=> $this->language->lang('BRYXFR_MTK_REACTIONS_COUNT', (int) $row['total']),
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
		if (!$this->config[features::REACTIONS])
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
		if (!$this->config[features::REACTIONS])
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
		$post_row['BRYXFR_MTK_REACTIONS'] = $this->bar->build(
			$post_id,
			$can_react,
			isset($counts[$post_id]) ? $counts[$post_id] : array(),
			isset($own[$post_id]) ? $own[$post_id] : '',
			isset($latest[$post_id]) ? $latest[$post_id] : array()
		);
		$event['post_row'] = $post_row;
	}

	/**
	 * Reactions to deleted posts: phpBB erases them with the posts, so that an extension that keeps a copy of what is
	 * deleted, such as Recycle Bin, keeps them too.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_table($event)
	{
		$tables = $event['table_ary'];
		$tables[] = $this->manager->table();
		$event['table_ary'] = $tables;
	}

	/**
	 * Forgets the reactions to deleted posts.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_posts($event)
	{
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
		$this->manager->delete_topics((array) $event['topic_ids']);
	}

	/**
	 * Forgets the reactions to the posts of a deleted forum, before the posts are gone.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_forum($event)
	{
		$this->manager->delete_forum((int) $event['forum_id']);
	}

	/**
	 * Forgets the reactions of deleted members.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_users($event)
	{
		$this->manager->delete_users((array) $event['user_ids']);
	}
}
