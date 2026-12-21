<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\postmodels\migrations;

/**
 * Post Templates 1.0.0: templates table with two samples, setting, permissions and the ACP module.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_postmodels');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_postmodels'	=> array(
					'COLUMNS'		=> array(
						'model_id'		=> array('UINT', null, 'auto_increment'),
						'model_title'	=> array('VCHAR_UNI:100', ''),
						'model_content'	=> array('MTEXT_UNI', ''),
						'model_level'	=> array('TINT:1', 0),
						'model_pm'		=> array('BOOL', 0),
						'model_forums'	=> array('TEXT_UNI', ''),
						'model_order'	=> array('UINT', 0),
					),
					'PRIMARY_KEY'	=> 'model_id',
					'KEYS'			=> array(
						'model_order'	=> array('INDEX', 'model_order'),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_postmodels',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_postmodels_enabled', 1)),

			array('permission.add', array('f_bryxfr_postmodels', false)),
			array('permission.add', array('u_bryxfr_postmodels_pm')),
			array('permission.add', array('a_bryxfr_postmodels')),

			array('if', array(
				array('permission.role_exists', array('ROLE_FORUM_STANDARD')),
				array('permission.permission_set', array('ROLE_FORUM_STANDARD', 'f_bryxfr_postmodels')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_FORUM_POLLS')),
				array('permission.permission_set', array('ROLE_FORUM_POLLS', 'f_bryxfr_postmodels')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_FORUM_FULL')),
				array('permission.permission_set', array('ROLE_FORUM_FULL', 'f_bryxfr_postmodels')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_STANDARD')),
				array('permission.permission_set', array('ROLE_USER_STANDARD', 'u_bryxfr_postmodels_pm')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_FULL')),
				array('permission.permission_set', array('ROLE_USER_FULL', 'u_bryxfr_postmodels_pm')),
			)),
			array('permission.permission_set', array('REGISTERED', 'u_bryxfr_postmodels_pm', 'group')),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_STANDARD')),
				array('permission.permission_set', array('ROLE_ADMIN_STANDARD', 'a_bryxfr_postmodels')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_FULL')),
				array('permission.permission_set', array('ROLE_ADMIN_FULL', 'a_bryxfr_postmodels')),
			)),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_POSTMODELS')),
			array('module.add', array('acp', 'ACP_BRYXFR_POSTMODELS', array(
				'module_basename'	=> '\bryxfr\postmodels\acp\main_module',
				'modes'				=> array('manage'),
			))),

			array('custom', array(array($this, 'add_samples'))),
		);
	}

	/**
	 * Two sample templates, in the default language of the board, for all forums and private messages.
	 *
	 * @return void
	 */
	public function add_samples()
	{
		$path = $this->phpbb_root_path . 'ext/bryxfr/postmodels/language/';
		$file = $path . basename($this->config['default_lang']) . '/samples.' . $this->php_ext;
		if (!file_exists($file))
		{
			$file = $path . 'en/samples.' . $this->php_ext;
		}

		$lang = array();
		include($file);

		$rows = array();
		foreach (array('INTRODUCTION', 'ISSUE') as $order => $sample)
		{
			$rows[] = array(
				'model_title'	=> utf8_htmlspecialchars($lang['BRYXFR_POSTMODELS_SAMPLE_' . $sample . '_TITLE']),
				'model_content'	=> utf8_htmlspecialchars($lang['BRYXFR_POSTMODELS_SAMPLE_' . $sample]),
				'model_level'	=> 0,
				'model_pm'		=> 1,
				'model_forums'	=> '',
				'model_order'	=> $order + 1,
			);
		}

		$this->db->sql_multi_insert($this->table_prefix . 'bryxfr_postmodels', $rows);
	}
}
