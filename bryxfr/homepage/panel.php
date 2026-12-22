<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage;

use bryxfr\homepage\activity\view;

/**
 * Fills the template with the blocks of the panel.
 */
class panel
{
	/** @var int Lifetime of the latest topics in the cache */
	const NEWS_TTL = 300;

	/** @var settings */
	protected $settings;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var view|null */
	protected $activity;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param settings								$settings
	 * @param \phpbb\auth\auth						$auth
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\language\language				$language
	 * @param \phpbb\template\template				$template
	 * @param \phpbb\user							$user
	 * @param string								$root_path
	 * @param string								$php_ext
	 */
	public function __construct(settings $settings, \phpbb\auth\auth $auth, \phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->settings = $settings;
		$this->auth = $auth;
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Sets the activity block. It is not a parameter of the constructor, so that a container built by an earlier
	 * version still works until the cache of the board is purged.
	 *
	 * @param view $activity
	 * @return void
	 */
	public function set_activity(view $activity)
	{
		$this->activity = $activity;
	}

	/**
	 * Assigns the enabled blocks.
	 *
	 * @return void
	 */
	public function assign()
	{
		$this->language->add_lang('common', 'bryxfr/homepage');
		$settings = $this->settings->get();

		foreach ($this->settings->blocks() as $name)
		{
			if ($name === 'activity' && !$this->activity_shown_in('panel'))
			{
				continue;
			}

			$block = array(
				'NAME'	=> $name,
				'TITLE'	=> $this->title($name),
				'S_WIDE'	=> in_array($name, settings::WIDE_BLOCKS, true),
			);

			switch ($name)
			{
				case 'welcome':
				case 'context':
					$block['TEXT'] = generate_text_for_display($settings[$name]['text'], $settings[$name]['uid'], $settings[$name]['bitfield'], $settings[$name]['flags']);
					$block['TEXT'] = $this->replace_sitename($block['TEXT']);

					if ($block['TEXT'] === '' && $name === 'context')
					{
						continue 2;
					}
				break;

				case 'links':
					if (!$settings['links']['items'])
					{
						continue 2;
					}
				break;

				case 'news':
					$news = $this->news($settings['news']);
				break;

				case 'activity':
					$this->activity->assign();
				break;
			}

			$this->template->assign_block_vars('bryxfr_homepage_blocks', $block);

			if ($name === 'links')
			{
				foreach ($settings['links']['items'] as $item)
				{
					$this->template->assign_block_vars('bryxfr_homepage_blocks.links', array(
						'LABEL'	=> $item['label'],
						'URL'	=> $item['url'],
					));
				}
			}
			else if ($name === 'news')
			{
				foreach ($news as $row)
				{
					$this->template->assign_block_vars('bryxfr_homepage_blocks.news', array(
						'TITLE'		=> censor_text($row['topic_title']),
						'AUTHOR'	=> get_username_string('full', $row['poster_id'], $row['poster_name'], $row['poster_colour']),
						'TIME'		=> $this->user->format_date((int) $row['time']),
						'FORUM'		=> $row['forum_name'],
						'U_FORUM'	=> append_sid($this->root_path . 'viewforum.' . $this->php_ext, 'f=' . (int) $row['forum_id']),
						'U_TOPIC'	=> append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 't=' . (int) $row['topic_id'] . ($row['post_id'] ? '&amp;p=' . (int) $row['post_id'] : '')) . ($row['post_id'] ? '#p' . (int) $row['post_id'] : ''),
					));
				}
			}
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_HOMEPAGE'			=> true,
			'BRYXFR_HOMEPAGE_LAYOUT'	=> $settings['layout'],
		));
	}

	/**
	 * Assigns the activity block under the statistics of the board index, when it is placed there.
	 *
	 * @return void
	 */
	public function assign_statistics()
	{
		if (!$this->activity_shown_in('statistics'))
		{
			return;
		}

		$this->activity->assign();
		$this->template->assign_vars(array(
			'S_BRYXFR_HOMEPAGE_STATISTICS'		=> true,
			'BRYXFR_HOMEPAGE_STATISTICS_TITLE'	=> $this->title('activity'),
		));
	}

	/**
	 * Whether the current user sees the activity block at a place of the board index.
	 *
	 * @param string $place Place of the block, from settings::ACTIVITY_PLACES
	 * @return bool
	 */
	protected function activity_shown_in($place)
	{
		return $this->activity !== null && $this->activity->shown_in($place);
	}

	/**
	 * Title of a block: the chosen one, or the default one.
	 *
	 * @param string $name Block name
	 * @return string
	 */
	protected function title($name)
	{
		$title = $this->settings->get()[$name]['title'];

		if ($title === '')
		{
			$title = ($name === 'activity') ? $this->activity->default_title() : $this->language->lang('BRYXFR_HOMEPAGE_' . strtoupper($name));
		}

		return $this->replace_sitename($title);
	}

	/**
	 * Puts the board name in place of {SITENAME}.
	 *
	 * @param string $text
	 * @return string
	 */
	protected function replace_sitename($text)
	{
		return str_replace('{SITENAME}', (string) $this->config['sitename'], $text);
	}

	/**
	 * Forums the news block may list for the current user: forums they can read, with the same exclusions as the
	 * board feeds (no category or link, no forum protected by a password, no forum excluded from the feeds), limited
	 * to the chosen forums when there are some.
	 *
	 * @param array $chosen Chosen forum ids, empty for all
	 * @return array Forum names by id
	 */
	public function readable_forums(array $chosen = array())
	{
		$sql = 'SELECT forum_id, forum_name, forum_options
			FROM ' . FORUMS_TABLE . '
			WHERE forum_type = ' . FORUM_POST . "
				AND forum_password = ''";
		$result = $this->db->sql_query($sql, self::NEWS_TTL);
		$forums = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$forum_id = (int) $row['forum_id'];

			if ((!$chosen || in_array($forum_id, $chosen, true)) && $this->auth->acl_get('f_read', $forum_id)
				&& !phpbb_optionget(FORUM_OPTION_FEED_EXCLUDE, (int) $row['forum_options']))
			{
				$forums[$forum_id] = $row['forum_name'];
			}
		}
		$this->db->sql_freeresult($result);

		return $forums;
	}

	/**
	 * Items of the news block, from the chosen source:
	 * - topics: newest topics, by creation date, with their author;
	 * - active: topics with the latest replies, by date of the last post, with its author;
	 * - posts: latest posts, one per topic, linked to the post itself.
	 *
	 * Only approved content is listed. The list is kept a few minutes in the cache for each set of readable forums.
	 *
	 * @param array $news Settings of the block
	 * @return array Rows: topic_id, post_id (0 for a topic), forum_id, forum_name, topic_title, time, poster_*
	 */
	public function news(array $news)
	{
		$count = max(1, min(settings::MAX_NEWS, (int) $news['count']));
		$source = in_array($news['source'], settings::NEWS_SOURCES, true) ? $news['source'] : 'topics';
		$forums = $this->readable_forums(array_map('intval', (array) $news['forums']));

		if (!$forums)
		{
			return array();
		}

		$forum_ids = array_keys($forums);
		sort($forum_ids);
		$key = '_bryxfr_homepage_news_' . hash('sha256', implode(',', $forum_ids) . '|' . $source . '|' . $count);
		$rows = $this->cache->get($key);

		if ($rows === false)
		{
			$rows = ($source === 'posts') ? $this->latest_posts($forum_ids, $count) : $this->latest_topics($forum_ids, $count, $source === 'active');
			$this->cache->put($key, $rows, self::NEWS_TTL);
		}

		foreach ($rows as &$row)
		{
			$row['forum_name'] = isset($forums[(int) $row['forum_id']]) ? $forums[(int) $row['forum_id']] : '';
		}
		unset($row);

		return $rows;
	}

	/**
	 * Newest topics, or topics with the latest replies.
	 *
	 * @param array	$forum_ids
	 * @param int	$count
	 * @param bool	$active		Sorted by last post instead of creation
	 * @return array
	 */
	protected function latest_topics(array $forum_ids, $count, $active)
	{
		$prefix = $active ? 'topic_last_' : 'topic_first_';
		$sql = 'SELECT topic_id, forum_id, topic_title, ' . ($active ? 'topic_last_post_time' : 'topic_time') . ' AS time,
				' . ($active ? 'topic_last_poster_id' : 'topic_poster') . ' AS poster_id, ' . $prefix . 'poster_name AS poster_name,
				' . $prefix . 'poster_colour AS poster_colour' . ($active ? ', topic_last_post_id AS post_id' : '') . '
			FROM ' . TOPICS_TABLE . '
			WHERE ' . $this->db->sql_in_set('forum_id', $forum_ids) . '
				AND topic_visibility = ' . ITEM_APPROVED . '
				AND topic_status <> ' . ITEM_MOVED . '
			ORDER BY ' . ($active ? 'topic_last_post_time' : 'topic_time') . ' DESC, topic_id DESC';
		$result = $this->db->sql_query_limit($sql, $count);
		$rows = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$row['post_id'] = $active ? (int) $row['post_id'] : 0;
			$rows[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Latest posts, one per topic: the topics with the latest posts are read first, then their latest approved post.
	 *
	 * @param array	$forum_ids
	 * @param int	$count
	 * @return array
	 */
	protected function latest_posts(array $forum_ids, $count)
	{
		$sql = 'SELECT p.post_id, p.topic_id, p.forum_id, p.post_time AS time, p.poster_id, t.topic_title,
				u.username AS poster_name, u.user_colour AS poster_colour, p.post_username
			FROM ' . POSTS_TABLE . ' p
			JOIN ' . TOPICS_TABLE . ' t ON t.topic_id = p.topic_id
			JOIN ' . USERS_TABLE . ' u ON u.user_id = p.poster_id
			WHERE ' . $this->db->sql_in_set('p.forum_id', $forum_ids) . '
				AND p.post_visibility = ' . ITEM_APPROVED . '
				AND t.topic_visibility = ' . ITEM_APPROVED . '
			ORDER BY p.post_time DESC, p.post_id DESC';

		// Several posts of the same topic may come first: a few more rows are read than shown.
		$result = $this->db->sql_query_limit($sql, $count * 5);
		$rows = array();

		while (($row = $this->db->sql_fetchrow($result)) && count($rows) < $count)
		{
			if (isset($rows[(int) $row['topic_id']]))
			{
				continue;
			}

			// Guests keep the name they posted with.
			if ((int) $row['poster_id'] === ANONYMOUS && $row['post_username'] !== '')
			{
				$row['poster_name'] = $row['post_username'];
			}
			unset($row['post_username']);
			$rows[(int) $row['topic_id']] = $row;
		}
		$this->db->sql_freeresult($result);

		return array_values($rows);
	}
}
