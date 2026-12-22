<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\acp;

/**
 * ACP page made of settings only, read, checked and shown with the functions phpBB uses for its own settings.
 *
 * The same file in the bryxfr extensions that use it, except for their name; checked by tools/check.php.
 */
abstract class settings_page
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_membertoolkit_settings';

	/** @var string Language key of the introduction */
	const INTRO = '';

	/** @var bool Whether the form sends files */
	const SENDS_FILES = false;

	/** @var string */
	public $page_title = 'ACP_BRYXFR_MEMBERTOOLKIT';

	/** @var string */
	public $tpl_name = '@bryxfr_membertoolkit/bryxfr_settings';

	/** @var string */
	public $u_action;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var array Error messages */
	protected $errors = array();

	/**
	 * Settings of the page: 'legend…' => language key of a section, then the settings of this section by name, with
	 * the keys lang, validate and type of the settings pages of phpBB.
	 *
	 * @return array
	 */
	abstract protected function settings();

	/**
	 * Shows the page and handles its form
	 *
	 * @return void
	 */
	public function main()
	{
		$this->load();
		add_form_key(static::FORM_KEY);

		$settings = $this->settings();
		$values = array();

		foreach (array_keys($settings) as $name)
		{
			// Left out while the migration that adds the setting has not run
			if (isset($this->config[$name]))
			{
				$values[$name] = $this->config[$name];
			}
		}

		if ($this->request->is_set_post('submit'))
		{
			$sent = $this->request->variable('config', array('' => ''), true);
			$values = array_merge($values, array_intersect_key($sent, $values));

			if (!check_form_key(static::FORM_KEY))
			{
				$this->errors[] = $this->language->lang('FORM_INVALID');
			}
			else
			{
				validate_config_vars($settings, $values, $this->errors);
			}

			if (!$this->errors)
			{
				$this->receive($values);
			}

			if (!$this->errors)
			{
				$this->save($values);
				trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		$this->display($settings, $values);
	}

	/**
	 * Services and texts of the page.
	 *
	 * @return void
	 */
	protected function load()
	{
		global $phpbb_container;

		$this->config = $phpbb_container->get('config');
		$this->language = $phpbb_container->get('language');
		$this->request = $phpbb_container->get('request');

		$this->language->add_lang('acp_membertoolkit', 'bryxfr/membertoolkit');
	}

	/**
	 * What the page does with the checked values before they are saved. It may add errors, nothing is saved then.
	 *
	 * @param array $values Values by name of setting
	 * @return void
	 */
	protected function receive(array &$values)
	{
	}

	/**
	 * Saves the settings and logs the change.
	 *
	 * @param array $values Values by name of setting
	 * @return void
	 */
	protected function save(array $values)
	{
		global $phpbb_container;

		foreach ($values as $name => $value)
		{
			$this->config->set($name, $value);
		}

		$user = $phpbb_container->get('user');
		$phpbb_container->get('log')->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_MEMBERTOOLKIT_SETTINGS');
	}

	/**
	 * Fills the form.
	 *
	 * @param array $settings
	 * @param array $values
	 * @return void
	 */
	protected function display(array $settings, array $values)
	{
		global $phpbb_container;

		$template = $phpbb_container->get('template');

		foreach ($settings as $name => $setting)
		{
			if (strpos($name, 'legend') === 0)
			{
				$template->assign_block_vars('bryxfr_sections', array(
					'TITLE'	=> $this->language->lang($setting),
				));
			}
			else if (isset($values[$name]))
			{
				$template->assign_block_vars('bryxfr_sections.settings', array(
					'KEY'		=> $name,
					'TITLE'		=> $this->language->lang($setting['lang']),
					'EXPLAIN'	=> isset($setting['explain']) ? $setting['explain'] : $this->language->lang($setting['lang'] . '_EXPLAIN'),
					'CONTENT'	=> build_cfg_template(explode(':', $setting['type']), $name, $values, $name, $setting),
				));
			}
		}

		$template->assign_vars(array(
			'BRYXFR_EXTENSION'	=> 'membertoolkit',
			'BRYXFR_TITLE'		=> $this->language->lang('ACP_BRYXFR_MEMBERTOOLKIT'),
			'BRYXFR_INTRO'		=> static::INTRO ? $this->language->lang(static::INTRO) : '',
			'BRYXFR_ERROR'		=> implode('<br />', $this->errors),
			'S_FORM_ENCTYPE'	=> static::SENDS_FILES ? ' enctype="multipart/form-data"' : '',
			'U_ACTION'			=> $this->u_action,
		));
	}

	/**
	 * Yes or no setting.
	 *
	 * @param string $lang Language key of the name; the explanation has the same one followed by _EXPLAIN
	 * @return array
	 */
	protected function yes_no($lang)
	{
		return array('lang' => $lang, 'validate' => 'bool', 'type' => 'radio:yes_no');
	}

	/**
	 * Whole number setting.
	 *
	 * @param string	$lang	Language key of the name; the explanation has the same one followed by _EXPLAIN
	 * @param int		$min	Smallest value
	 * @param int		$max	Largest value
	 * @param string	$append	HTML shown after the field
	 * @return array
	 */
	protected function number($lang, $min, $max, $append = '')
	{
		$bounds = ':' . (int) $min . ':' . (int) $max;

		return array('lang' => $lang, 'validate' => 'int' . $bounds, 'type' => 'number' . $bounds, 'append' => $append);
	}
}
