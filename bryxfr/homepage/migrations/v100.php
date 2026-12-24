<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\migrations;

/**
 * Home Panel 1.0.0: settings with sample texts in the default language of the board, and the ACP module.
 *
 * The panel starts hidden on a board that uses the former Activity Overview extension: taking over its block does
 * not change the rest of the board index.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_homepage_enabled']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_homepage_enabled', $this->has_activity_overview() ? 0 : 1)),
			array('config_text.add', array('bryxfr_homepage_settings', '')),
			array('custom', array(array($this, 'add_samples'))),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_HOMEPAGE')),
			array('module.add', array('acp', 'ACP_BRYXFR_HOMEPAGE', array(
				'module_basename'	=> '\bryxfr\homepage\acp\main_module',
				'modes'				=> array('settings'),
			))),
		);
	}

	/**
	 * Whether the former Activity Overview extension is enabled.
	 *
	 * @return bool
	 */
	protected function has_activity_overview()
	{
		$sql = 'SELECT ext_active
			FROM ' . $this->table_prefix . "ext
			WHERE ext_name = 'bryxfr/activity24hours'";
		$result = $this->db->sql_query($sql);
		$active = (bool) $this->db->sql_fetchfield('ext_active');
		$this->db->sql_freeresult($result);

		return $active;
	}

	/**
	 * Welcome and context sample texts, in the default language of the board when the extension has it.
	 *
	 * @return void
	 */
	public function add_samples()
	{
		$path = $this->phpbb_root_path . 'ext/bryxfr/homepage/language/';
		$file = $path . basename($this->config['default_lang']) . '/samples.' . $this->php_ext;
		if (!file_exists($file))
		{
			$file = $path . 'en/samples.' . $this->php_ext;
		}

		$lang = array();
		include($file);

		$settings = array();
		foreach (array('welcome', 'context') as $block)
		{
			$text = $lang['BRYXFR_HOMEPAGE_SAMPLE_' . strtoupper($block)];
			$uid = $bitfield = '';
			$flags = 0;
			generate_text_for_storage($text, $uid, $bitfield, $flags, true, true, true, true, true, true, true, 'homepage');

			$settings[$block] = array(
				'title'		=> $lang['BRYXFR_HOMEPAGE_SAMPLE_' . strtoupper($block) . '_TITLE'],
				'text'		=> $text,
				'uid'		=> $uid,
				'bitfield'	=> $bitfield,
				'flags'		=> $flags,
			);
		}

		$sql = 'UPDATE ' . $this->table_prefix . "config_text
			SET config_value = '" . $this->db->sql_escape(json_encode($settings)) . "'
			WHERE config_name = 'bryxfr_homepage_settings'";
		$this->db->sql_query($sql);
	}
}
