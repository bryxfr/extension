<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\admin;

use bryxfr\theme\builder;
use bryxfr\theme\files;
use bryxfr\theme\prosilver;
use bryxfr\theme\schedule;
use bryxfr\theme\store;
use bryxfr\theme\versions;

/**
 * What the pages of the editor share: the edited theme, the tabs, the form key, the checks of a
 * change, its log entry and the preview of the drafts on real pages of the board.
 */
abstract class base
{
	/** @var string Key of the forms of the editor */
	const FORM_KEY = 'bryxfr_theme';

	/** @var array Tabs of the editor and their Font Awesome icon: the list of the themes, and "colours", the workshop */
	const TABS = array(
		'themes'	=> 'fa-th-large',
		'colours'	=> 'fa-paint-brush',
	);

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var builder */
	protected $builder;

	/** @var files */
	protected $files;

	/** @var prosilver */
	protected $prosilver;

	/** @var store */
	protected $store;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var schedule|null Periods of the themes; null until the cache is purged after an update from 1.0.20 */
	protected $schedule;

	/** @var versions|null Published versions of the themes; null until the cache is purged after an update from 1.0.24 */
	protected $versions;

	/** @var string Address of the page, with the edited theme */
	protected $u_action;

	/** @var array Edited theme */
	protected $theme;

	/** @var object ACP module */
	protected $module;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\log\log_interface			$log
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param builder							$builder
	 * @param files								$files
	 * @param prosilver							$prosilver
	 * @param store								$store
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\log\log_interface $log, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, builder $builder, files $files, prosilver $prosilver, store $store, $root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->language = $language;
		$this->log = $log;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->builder = $builder;
		$this->files = $files;
		$this->prosilver = $prosilver;
		$this->store = $store;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Sets the periods of the themes.
	 *
	 * @param schedule $schedule
	 * @return void
	 */
	public function set_schedule(schedule $schedule)
	{
		$this->schedule = $schedule;
	}

	/**
	 * Sets the published versions of the themes.
	 *
	 * @param versions $versions
	 * @return void
	 */
	public function set_versions(versions $versions)
	{
		$this->versions = $versions;
	}

	/**
	 * Shows a page about all the themes, or handles its form.
	 *
	 * @param object	$module
	 * @param string	$template
	 * @return void
	 */
	protected function run_for_all($module, $template)
	{
		$this->module = $module;
		$this->language->add_lang('acp_theme', 'bryxfr/theme');
		$module->tpl_name = $template;
		$module->page_title = 'ACP_BRYXFR_THEME_THEMES';

		$this->settle();
		$this->assign_tabs($this->builder->in_use()['theme']);
		$this->handle();
	}

	/**
	 * Shows the page of the tab, or handles its form.
	 *
	 * @param object $module
	 * @return void
	 */
	public function run($module)
	{
		$this->module = $module;
		$this->language->add_lang('acp_theme', 'bryxfr/theme');
		$this->settle();

		$theme_id = $this->request->variable('theme_id', $this->builder->in_use()['theme']);
		$this->theme = $this->store->theme($theme_id);

		if ($this->theme === null)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_THEME_NOT_FOUND') . adm_back_link($this->mode_url('themes')), E_USER_WARNING);
		}

		$this->u_action = $module->u_action . '&amp;theme_id=' . $this->theme['id'];
		$this->assign_tabs($this->theme['id']);
		$this->assign_theme();
		$this->handle();
	}

	/**
	 * Makes the publications whose date has come, before the pages show or change the themes.
	 *
	 * @return void
	 */
	protected function settle()
	{
		$this->builder->published();
	}

	/**
	 * Page of the tab.
	 *
	 * @return void
	 */
	abstract protected function handle();

	/**
	 * Tab of this page.
	 *
	 * @return string
	 */
	abstract protected function tab();

	/**
	 * Whether the user is a founder, who alone may change code.
	 *
	 * @return bool
	 */
	protected function is_founder()
	{
		return (int) $this->user->data['user_type'] === USER_FOUNDER;
	}

	/**
	 * Address of a page of the editor.
	 *
	 * @param string	$mode
	 * @param int		$theme_id	0 for none
	 * @return string
	 */
	protected function mode_url($mode, $theme_id = 0)
	{
		global $phpbb_admin_path;

		return append_sid($phpbb_admin_path . 'index.' . $this->php_ext, 'i=-bryxfr-theme-acp-main_module&amp;mode=' . $mode . ($theme_id ? '&amp;theme_id=' . (int) $theme_id : ''));
	}

	/**
	 * Tabs of the editor.
	 *
	 * @param int $theme_id Theme opened by the tabs
	 * @return void
	 */
	protected function assign_tabs($theme_id)
	{
		foreach (self::TABS as $tab => $icon)
		{
			$this->template->assign_block_vars('bryxfr_tabs', array(
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_TAB_' . strtoupper($tab)),
				'ICON'		=> $icon,
				'U_TAB'		=> $this->mode_url($tab, $tab === 'themes' ? 0 : $theme_id),
				'S_ACTIVE'	=> $tab === $this->tab(),
			));
		}
	}

	/**
	 * Edited theme and what its pages share.
	 *
	 * @return void
	 */
	protected function assign_theme()
	{
		$this->template->assign_vars(array(
			'BRYXFR_THEME_NAME'		=> $this->theme['name'],
			'S_BRYXFR_THEME_IN_USE'	=> $this->theme['id'] === $this->builder->in_use()['theme'],
			'S_BRYXFR_THEME_USUAL'	=> $this->theme['id'] === (int) $this->config['bryxfr_theme_active'],
			'S_BRYXFR_THEME_FOUNDER'	=> $this->is_founder(),
			'U_ACTION'				=> $this->u_action,
		));
	}

	/**
	 * Checks the form key of a change; a confirmation page has its own check.
	 *
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function check_form()
	{
		if (!check_form_key(self::FORM_KEY))
		{
			throw new \InvalidArgumentException('FORM_INVALID');
		}
	}

	/**
	 * After a change: the new version of the theme, the build of the theme in use when it is this theme, the
	 * time of its last publication, and the log entry.
	 *
	 * @param string	$operation
	 * @param string	$subject	What was changed
	 * @return void
	 */
	protected function changed($operation, $subject)
	{
		if ($operation === 'publish' || $operation === 'revert')
		{
			$this->record($this->theme['id']);
			$this->store->touch($this->theme['id']);

			if ($this->theme['id'] === $this->builder->in_use()['theme'])
			{
				$this->builder->refresh();
			}
		}

		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_THEME_CHANGED', false, array(
			$this->theme['name'],
			$this->language->lang('ACP_BRYXFR_THEME_TAB_' . strtoupper($this->tab())) . ($subject !== '' ? ' / ' . $subject : ''),
			$this->language->lang('ACP_BRYXFR_THEME_OPERATION_' . strtoupper($operation)),
		));
	}

	/**
	 * Whether the versions can be used: not until the extension is enabled again after an update from 1.0.24.
	 *
	 * @return bool
	 */
	protected function has_versions()
	{
		return $this->versions && $this->versions->available();
	}

	/**
	 * Keeps what a theme shows now among its versions.
	 *
	 * @param int $theme_id
	 * @return void
	 */
	protected function record($theme_id)
	{
		if ($this->versions)
		{
			$this->versions->record($theme_id, $this->user->data['user_id']);
		}
	}

	/**
	 * Image files that must stay.
	 *
	 * @return array
	 */
	protected function used_images()
	{
		return $this->versions ? $this->versions->used_image_files() : $this->store->used_image_files();
	}

	/**
	 * Date in the time of the board and the format of the user.
	 *
	 * @param int $timestamp
	 * @return string
	 */
	protected function date($timestamp)
	{
		return $this->user->create_datetime('@' . $timestamp)->setTimezone($this->schedule->timezone())->format('', true);
	}

	/**
	 * Message of an error, from its language key.
	 *
	 * @param \Exception $e
	 * @return string
	 */
	protected function error_message(\Exception $e)
	{
		return $this->language->lang($e->getMessage());
	}

	/**
	 * Name of an image for the user, or the one of its file when it has none.
	 *
	 * @param string $name
	 * @return string
	 */
	protected function image_name($name)
	{
		$names = $this->language->lang_raw('ACP_BRYXFR_THEME_IMAGE_NAMES');

		return isset($names[$name]) ? $names[$name] : $name;
	}

	/**
	 * Real pages of the board shown by the preview of the drafts: index, first readable forum
	 * and last topic.
	 *
	 * @return void
	 */
	protected function assign_preview()
	{
		$query = \bryxfr\theme\event\listener::PREVIEW . '=' . $this->theme['id'];
		$board = generate_board_url() . '/';
		$pages = array('index' => $board . 'index.' . $this->php_ext . '?' . $query);

		$forums = array_keys($this->auth->acl_getf('f_read', true));
		if ($forums)
		{
			// A forum with a password would only show the form that asks for it
			$sql = 'SELECT forum_id
				FROM ' . FORUMS_TABLE . '
				WHERE forum_type = ' . FORUM_POST . "
					AND forum_password = ''
					AND " . $this->db->sql_in_set('forum_id', $forums) . '
				ORDER BY left_id';
			$result = $this->db->sql_query($sql);
			$forums = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'forum_id'));
			$this->db->sql_freeresult($result);
		}

		if ($forums)
		{
			$pages['forum'] = $board . 'viewforum.' . $this->php_ext . '?f=' . $forums[0] . '&' . $query;

			// The link that a moved topic leaves behind has no page
			$sql = 'SELECT topic_id
				FROM ' . TOPICS_TABLE . '
				WHERE topic_visibility = ' . ITEM_APPROVED . '
					AND topic_moved_id = 0
					AND ' . $this->db->sql_in_set('forum_id', $forums) . '
				ORDER BY topic_last_post_time DESC';
			$result = $this->db->sql_query_limit($sql, 1);
			$topic_id = (int) $this->db->sql_fetchfield('topic_id');
			$this->db->sql_freeresult($result);

			if ($topic_id)
			{
				$pages['topic'] = $board . 'viewtopic.' . $this->php_ext . '?t=' . $topic_id . '&' . $query;
			}
		}

		foreach ($pages as $key => $url)
		{
			$this->template->assign_block_vars('bryxfr_theme_preview', array(
				'KEY'	=> $key,
				'LABEL'	=> $this->language->lang('ACP_BRYXFR_THEME_PREVIEW_' . strtoupper($key)),
				'URL'	=> $url,
			));
		}

		$this->template->assign_var('S_BRYXFR_THEME_LIVE', true);
	}

	/**
	 * Sends a file to download and stops.
	 *
	 * @param string $name
	 * @param string $content
	 * @return void
	 */
	protected function download($name, $content)
	{
		$response = new \Symfony\Component\HttpFoundation\Response($content, 200, array(
			'Content-Type'				=> 'text/plain; charset=UTF-8',
			'X-Content-Type-Options'	=> 'nosniff',
			'Cache-Control'				=> 'private, no-store',
		));
		$file = basename($name);
		$fallback = preg_match('#^[\x20-\x7e]+$#', $file) && strpos($file, '%') === false ? $file : 'download.' . (pathinfo($file, PATHINFO_EXTENSION) === 'json' ? 'json' : 'txt');
		$response->headers->set('Content-Disposition', $response->headers->makeDisposition('attachment', $file, $fallback));
		$response->send();

		garbage_collection();
		exit_handler();
	}
}
