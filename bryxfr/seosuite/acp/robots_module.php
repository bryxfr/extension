<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\acp;

use bryxfr\seosuite\robots\generator;

/**
 * ACP module: settings of robots.txt and of refused crawlers, with a preview of the file.
 */
class robots_module
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_seosuite_robots';

	/** @var array Yes/no settings, by field name */
	const SWITCHES = array(
		'enabled'		=> 'bryxfr_seosuite_robots_enabled',
		'phpbb_rules'	=> 'bryxfr_seosuite_robots_phpbb_rules',
		'ai_disallow'	=> 'bryxfr_seosuite_robots_ai_disallow',
		'deny'			=> 'bryxfr_seosuite_robots_deny',
		'sitemap_ext'	=> 'bryxfr_seosuite_robots_sitemap_ext',
	);

	/** @var array Text settings, by field name */
	const TEXTS = array(
		'blocked'	=> 'bryxfr_seosuite_robots_blocked',
		'custom'	=> 'bryxfr_seosuite_robots_custom',
		'sitemaps'	=> 'bryxfr_seosuite_robots_sitemaps',
	);

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var generator */
	protected $generator;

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

		$this->config = $phpbb_container->get('config');
		$this->config_text = $phpbb_container->get('config_text');
		$this->generator = $phpbb_container->get('bryxfr.seosuite.robots.generator');
		$this->language = $phpbb_container->get('language');
		$this->log = $phpbb_container->get('log');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');

		$this->language->add_lang('acp_robots', 'bryxfr/seosuite');
		$this->tpl_name = 'acp_bryxfr_seosuite_robots';
		$this->page_title = 'ACP_BRYXFR_SEOSUITE_ROBOTS_SETTINGS';
		add_form_key(self::FORM_KEY);

		$switches = array();
		foreach (self::SWITCHES as $field => $name)
		{
			$switches[$field] = (bool) $this->config[$name];
		}
		$texts = $this->config_text->get_array(array_values(self::TEXTS));
		$texts = array_combine(array_keys(self::TEXTS), array_map(function ($name) use ($texts) {
			return isset($texts[$name]) ? (string) $texts[$name] : '';
		}, self::TEXTS));
		$errors = array();

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			foreach (self::SWITCHES as $field => $name)
			{
				$switches[$field] = (bool) $this->request->variable($field, 0);
			}

			foreach (self::TEXTS as $field => $name)
			{
				$texts[$field] = $this->clean_text($this->request->variable($field, '', true));
			}

			$errors = $this->errors($texts);

			if (!$errors)
			{
				$this->save($switches, $texts);

				trigger_error($this->language->lang('ACP_BRYXFR_SEOSUITE_ROBOTS_SAVED') . adm_back_link($this->u_action));
			}
		}

		$this->display($switches, $texts, $errors);
	}

	/**
	 * Settings form, warnings and preview of the file as saved.
	 *
	 * @param array $switches
	 * @param array $texts
	 * @param array $errors
	 * @return void
	 */
	protected function display(array $switches, array $texts, array $errors)
	{
		$board_path = $this->generator->board_path();
		$ai_group = $this->generator->ai_group_id() > 0;
		$robots_url = $this->generator->file_url('robots.txt');

		foreach (self::SWITCHES as $field => $name)
		{
			$this->template->assign_var('S_BRYXFR_SEOSUITE_ROBOTS_' . strtoupper($field), $switches[$field]);
		}

		foreach (self::TEXTS as $field => $name)
		{
			$this->template->assign_var('BRYXFR_SEOSUITE_ROBOTS_' . strtoupper($field), utf8_htmlspecialchars($texts[$field]));
		}

		$this->template->assign_vars(array(
			'BRYXFR_SEOSUITE_ROBOTS_ERRORS'			=> implode('<br />', $errors),
			'BRYXFR_SEOSUITE_ROBOTS_PREVIEW'		=> utf8_htmlspecialchars($this->generator->build()),
			'BRYXFR_SEOSUITE_ROBOTS_MAX_BLOCKED'	=> generator::MAX_BLOCKED,
			'BRYXFR_SEOSUITE_ROBOTS_MAX_SITEMAPS'	=> generator::MAX_SITEMAPS,
			'BRYXFR_SEOSUITE_ROBOTS_AI_COUNT'		=> count($this->generator->ai_tokens()),
			'BRYXFR_SEOSUITE_ROBOTS_SITEMAP_URL'	=> $this->generator->sitemap_url(),
			'BRYXFR_SEOSUITE_ROBOTS_BOARD_PATH'		=> $board_path,
			'S_BRYXFR_SEOSUITE_ROBOTS_SUBFOLDER'	=> $board_path !== '/',
			'S_BRYXFR_SEOSUITE_ROBOTS_NO_REWRITE'	=> !$this->config['enable_mod_rewrite'],
			'S_BRYXFR_SEOSUITE_ROBOTS_AI_GROUP'		=> $ai_group,
			'U_BRYXFR_SEOSUITE_ROBOTS_FILE'			=> $robots_url,
			'U_ACTION'								=> $this->u_action,
		));
	}

	/**
	 * Problems with the texts about to be saved.
	 *
	 * @param array $texts
	 * @return array
	 */
	protected function errors(array $texts)
	{
		$errors = array();

		$blocked = generator::lines($texts['blocked']);
		$invalid = array_diff($blocked, generator::tokens($texts['blocked']));

		if ($invalid)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_INVALID', $this->quote($invalid));
		}

		if (count($blocked) > generator::MAX_BLOCKED)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_ROBOTS_BLOCKED_TOO_MANY', generator::MAX_BLOCKED);
		}

		if (utf8_strlen($texts['custom']) > generator::MAX_CUSTOM)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_TOO_LONG', generator::MAX_CUSTOM);
		}

		$invalid = array_filter(generator::lines($texts['custom']), function ($line) {
			return !generator::valid_rule($line);
		});

		if ($invalid)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_ROBOTS_CUSTOM_INVALID', $this->quote($invalid));
		}

		$sitemaps = generator::lines($texts['sitemaps']);
		$invalid = array_filter($sitemaps, function ($url) {
			return !generator::valid_url($url);
		});

		if ($invalid)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_INVALID', $this->quote($invalid));
		}

		if (count($sitemaps) > generator::MAX_SITEMAPS)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_ROBOTS_SITEMAPS_TOO_MANY', generator::MAX_SITEMAPS);
		}

		return $errors;
	}

	/**
	 * Saves the settings, drops the cached file and logs the change.
	 *
	 * @param array $switches
	 * @param array $texts
	 * @return void
	 */
	protected function save(array $switches, array $texts)
	{
		foreach (self::SWITCHES as $field => $name)
		{
			$this->config->set($name, (int) $switches[$field]);
		}

		$values = array();
		foreach (self::TEXTS as $field => $name)
		{
			// Lines trimmed and without blank lines at both ends, as the file shows them
			$values[$name] = trim(implode("\n", array_map('trim', preg_split('#\R#', $texts[$field]))));
		}
		$this->config_text->set_array($values);

		$this->generator->clear();
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_SEOSUITE_ROBOTS_SAVED');
	}

	/**
	 * Text of a textarea as typed, without control characters other than line breaks and tabs.
	 *
	 * @param string $text
	 * @return string
	 */
	protected function clean_text($text)
	{
		$text = htmlspecialchars_decode($text, ENT_COMPAT);

		return preg_replace('#[^\P{C}\n\t]#u', '', str_replace(array("\r\n", "\r"), "\n", $text));
	}

	/**
	 * Wrong lines, quoted for an error message.
	 *
	 * @param array $lines
	 * @return string
	 */
	protected function quote(array $lines)
	{
		$lines = array_slice(array_values($lines), 0, 5);

		return implode(', ', array_map(function ($line) {
			return '"' . utf8_htmlspecialchars(truncate_string($line, 60, 255, false, '…')) . '"';
		}, $lines));
	}
}
