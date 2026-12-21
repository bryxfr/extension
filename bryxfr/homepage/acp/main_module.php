<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\acp;

use bryxfr\homepage\settings;

/**
 * ACP module: panel settings, blocks and their order, texts, links, and a preview at two widths.
 */
class main_module
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_homepage';

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/**
	 * Main ACP module
	 *
	 * @param int		$id
	 * @param string	$mode
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		$this->language = $phpbb_container->get('language');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');

		/** @var \phpbb\config\config $config */
		$config = $phpbb_container->get('config');

		/** @var settings $store */
		$store = $phpbb_container->get('bryxfr.homepage.settings');

		$this->language->add_lang(array('common', 'acp_homepage'), 'bryxfr/homepage');
		$this->tpl_name = 'acp_bryxfr_homepage';
		$this->page_title = 'ACP_BRYXFR_HOMEPAGE_SETTINGS';
		add_form_key(self::FORM_KEY);

		$settings = $store->get();
		$enabled = (bool) $config[settings::ENABLED];
		$errors = array();

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$enabled = $this->request->variable('enabled', 0) === 1;
			$settings = $this->read($settings, $errors);

			if (!$errors)
			{
				$config->set(settings::ENABLED, (int) $enabled);
				$store->set($settings);

				$phpbb_container->get('log')->add('admin', $phpbb_container->get('user')->data['user_id'], $phpbb_container->get('user')->ip, 'LOG_BRYXFR_HOMEPAGE_SETTINGS');
				trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		$this->assign($settings, $enabled, $errors, $phpbb_container->get('controller.helper'));
	}

	/**
	 * Reads the posted settings.
	 *
	 * @param array $settings Current settings, for the parts that are not posted
	 * @param array $errors
	 * @return array
	 */
	protected function read(array $settings, array &$errors)
	{
		$layout = $this->request->variable('layout', 'grid');
		$settings['layout'] = in_array($layout, settings::LAYOUTS, true) ? $layout : 'grid';

		foreach (settings::BLOCKS as $name)
		{
			$settings['blocks'][$name] = array(
				'enabled'	=> $this->request->variable($name . '_enabled', 0) === 1,
				'order'		=> max(1, min(99, $this->request->variable($name . '_order', 1))),
			);
			$settings[$name]['title'] = utf8_substr(trim($this->request->variable($name . '_title', '', true)), 0, 100);
		}

		foreach (array('welcome', 'context') as $name)
		{
			$text = trim($this->request->variable($name . '_text', '', true));
			$uid = $bitfield = '';
			$flags = 0;
			generate_text_for_storage($text, $uid, $bitfield, $flags, true, true, true);

			$settings[$name] = array_merge($settings[$name], array(
				'text'		=> $text,
				'uid'		=> $uid,
				'bitfield'	=> $bitfield,
				'flags'		=> $flags,
			));
		}

		$count = $this->request->variable('news_count', 5);
		if ($count < 1 || $count > settings::MAX_NEWS)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_HOMEPAGE_NEWS_COUNT_INVALID', settings::MAX_NEWS);
		}
		$settings['news']['count'] = max(1, min(settings::MAX_NEWS, $count));

		$source = $this->request->variable('news_source', 'topics');
		$settings['news']['source'] = in_array($source, settings::NEWS_SOURCES, true) ? $source : 'topics';

		// Only forums that can hold posts are kept.
		$forums = array_map('intval', $this->request->variable('news_forums', array(0)));
		$settings['news']['forums'] = array_values(array_intersect($forums, array_keys($this->post_forums())));

		$settings['links']['items'] = array();
		$lines = preg_split('/\R/', $this->request->variable('links', '', true));
		foreach ($lines as $number => $line)
		{
			if (trim($line) === '')
			{
				continue;
			}

			$parts = array_map('trim', explode('|', $line, 2));
			if (count($parts) !== 2 || $parts[0] === '' || !preg_match('#^(https?://[^\s]+|/[^\s]*|\./[^\s]*)$#i', $parts[1]))
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_HOMEPAGE_LINK_INVALID', $number + 1);
				continue;
			}

			$settings['links']['items'][] = array('label' => utf8_substr($parts[0], 0, 100), 'url' => $parts[1]);
		}

		if (count($settings['links']['items']) > settings::MAX_LINKS)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_HOMEPAGE_LINKS_TOO_MANY', settings::MAX_LINKS);
		}

		return $settings;
	}

	/**
	 * Forums that can hold posts, in the order of the board, with their depth.
	 *
	 * @return array Forums by id: name, depth
	 */
	protected function post_forums()
	{
		global $phpbb_container;

		/** @var \phpbb\db\driver\driver_interface $db */
		$db = $phpbb_container->get('dbal.conn');

		$sql = 'SELECT forum_id, forum_name, forum_type, left_id, right_id
			FROM ' . FORUMS_TABLE . '
			ORDER BY left_id ASC';
		$result = $db->sql_query($sql);
		$forums = $parents = array();

		while ($row = $db->sql_fetchrow($result))
		{
			// Parents still open around this forum give its depth.
			while ($parents && end($parents) < (int) $row['left_id'])
			{
				array_pop($parents);
			}

			if ((int) $row['forum_type'] === FORUM_POST)
			{
				$forums[(int) $row['forum_id']] = array('name' => $row['forum_name'], 'depth' => count($parents));
			}
			$parents[] = (int) $row['right_id'];
		}
		$db->sql_freeresult($result);

		return $forums;
	}

	/**
	 * Fills the form.
	 *
	 * @param array						$settings
	 * @param bool						$enabled
	 * @param array						$errors
	 * @param \phpbb\controller\helper	$helper
	 * @return void
	 */
	protected function assign(array $settings, $enabled, array $errors, \phpbb\controller\helper $helper)
	{
		foreach (settings::BLOCKS as $name)
		{
			$this->template->assign_block_vars('bryxfr_homepage_blocks', array(
				'NAME'		=> $name,
				'LABEL'		=> $this->language->lang('BRYXFR_HOMEPAGE_' . strtoupper($name)),
				'S_ENABLED'	=> $settings['blocks'][$name]['enabled'],
				'ORDER'		=> $settings['blocks'][$name]['order'],
				'TITLE'		=> $settings[$name]['title'],
			));
		}

		foreach (settings::LAYOUTS as $layout)
		{
			$this->template->assign_block_vars('bryxfr_homepage_layouts', array(
				'VALUE'		=> $layout,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_HOMEPAGE_LAYOUT_' . strtoupper($layout)),
				'SELECTED'	=> $settings['layout'] === $layout,
			));
		}

		foreach (settings::NEWS_SOURCES as $source)
		{
			$this->template->assign_block_vars('bryxfr_homepage_sources', array(
				'VALUE'		=> $source,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_HOMEPAGE_NEWS_SOURCE_' . strtoupper($source)),
				'SELECTED'	=> $settings['news']['source'] === $source,
			));
		}

		foreach ($this->post_forums() as $forum_id => $forum)
		{
			$this->template->assign_block_vars('bryxfr_homepage_forums', array(
				'VALUE'		=> $forum_id,
				'LABEL'		=> str_repeat('&nbsp; ', $forum['depth']) . $forum['name'],
				'SELECTED'	=> in_array($forum_id, $settings['news']['forums'], true),
			));
		}

		$links = array();
		foreach ($settings['links']['items'] as $item)
		{
			$links[] = $item['label'] . ' | ' . $item['url'];
		}

		$welcome = generate_text_for_edit($settings['welcome']['text'], $settings['welcome']['uid'], $settings['welcome']['flags']);
		$context = generate_text_for_edit($settings['context']['text'], $settings['context']['uid'], $settings['context']['flags']);

		$this->template->assign_vars(array(
			'BRYXFR_HOMEPAGE_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_HOMEPAGE_ENABLED'		=> $enabled,
			'BRYXFR_HOMEPAGE_WELCOME_TEXT'	=> $welcome['text'],
			'BRYXFR_HOMEPAGE_CONTEXT_TEXT'	=> $context['text'],
			'BRYXFR_HOMEPAGE_LINKS'			=> implode("\n", $links),
			'BRYXFR_HOMEPAGE_NEWS_COUNT'	=> $settings['news']['count'],
			'BRYXFR_HOMEPAGE_MAX_NEWS'		=> settings::MAX_NEWS,
			'U_BRYXFR_HOMEPAGE_PREVIEW'		=> $helper->route('bryxfr_homepage_preview'),
			'U_ACTION'						=> $this->u_action,
		));
	}
}
