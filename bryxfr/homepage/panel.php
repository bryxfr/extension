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

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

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

	/**
	 * Constructor
	 *
	 * @param settings								$settings
	 * @param \phpbb\auth\auth						$auth
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\language\language				$language
	 * @param \phpbb\template\template				$template
	 * @param \phpbb\user							$user
	 * @param string								$root_path
	 * @param string								$php_ext
	 */
	public function __construct(settings $settings, \phpbb\auth\auth $auth, \phpbb\cache\driver\driver_interface $cache, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->settings = $settings;
		$this->auth = $auth;
		$this->cache = $cache;
		$this->db = $db;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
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
			$block = array(
				'NAME'	=> $name,
				'TITLE'	=> ($settings[$name]['title'] !== '') ? $settings[$name]['title'] : $this->language->lang('BRYXFR_HOMEPAGE_' . strtoupper($name)),
			);

			switch ($name)
			{
				case 'welcome':
				case 'context':
					$block['TEXT'] = generate_text_for_display($settings[$name]['text'], $settings[$name]['uid'], $settings[$name]['bitfield'], $settings[$name]['flags']);
					if ($block['TEXT'] === '')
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
					$news = $this->news($settings['news']['count']);
					if (!$news)
					{
						continue 2;
					}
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
						'AUTHOR'	=> get_username_string('full', $row['topic_poster'], $row['topic_first_poster_name'], $row['topic_first_poster_colour']),
						'TIME'		=> $this->user->format_date((int) $row['topic_time']),
						'FORUM'		=> $row['forum_name'],
						'U_TOPIC'	=> append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 't=' . (int) $row['topic_id']),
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
	 * Latest topics of the forums the user can read, with the same exclusions as the board feeds: no category or
	 * link, no forum protected by a password and no forum excluded from the feeds. Kept a few minutes in the cache
	 * for each set of readable forums.
	 *
	 * @param int $count
	 * @return array
	 */
	public function news($count)
	{
		$count = max(1, min(settings::MAX_NEWS, (int) $count));

		$sql = 'SELECT forum_id, forum_name, forum_options
			FROM ' . FORUMS_TABLE . '
			WHERE forum_type = ' . FORUM_POST . "
				AND forum_password = ''";
		$result = $this->db->sql_query($sql, self::NEWS_TTL);
		$forums = array();
		while ($row = $this->db->sql_fetchrow($result))
		{
			if ($this->auth->acl_get('f_read', (int) $row['forum_id']) && !phpbb_optionget(FORUM_OPTION_FEED_EXCLUDE, (int) $row['forum_options']))
			{
				$forums[(int) $row['forum_id']] = $row['forum_name'];
			}
		}
		$this->db->sql_freeresult($result);

		if (!$forums)
		{
			return array();
		}

		$forum_ids = array_keys($forums);
		sort($forum_ids);
		$key = '_bryxfr_homepage_news_' . hash('sha256', implode(',', $forum_ids) . '|' . $count);

		$topics = $this->cache->get($key);
		if ($topics === false)
		{
			$sql = 'SELECT topic_id, forum_id, topic_title, topic_time, topic_poster, topic_first_poster_name, topic_first_poster_colour
				FROM ' . TOPICS_TABLE . '
				WHERE ' . $this->db->sql_in_set('forum_id', $forum_ids) . '
					AND topic_visibility = ' . ITEM_APPROVED . '
					AND topic_status <> ' . ITEM_MOVED . '
				ORDER BY topic_time DESC, topic_id DESC';
			$result = $this->db->sql_query_limit($sql, $count);
			$topics = $this->db->sql_fetchrowset($result);
			$this->db->sql_freeresult($result);

			$this->cache->put($key, $topics, self::NEWS_TTL);
		}

		foreach ($topics as &$topic)
		{
			$topic['forum_name'] = isset($forums[(int) $topic['forum_id']]) ? $forums[(int) $topic['forum_id']] : '';
		}
		unset($topic);

		return $topics;
	}
}
