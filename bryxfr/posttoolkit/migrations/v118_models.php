<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\migrations;

/**
 * Post Toolkit 1.1.8: post templates. Table with two samples, setting and permissions.
 */
class v118_models extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_posttoolkit_models');
	}

	public static function depends_on()
	{
		return array('\bryxfr\posttoolkit\migrations\v118_images');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_posttoolkit_models'	=> array(
					'COLUMNS'		=> array(
						'model_id'		=> array('UINT', null, 'auto_increment'),
						'model_title'	=> array('VCHAR_UNI:100', ''),
						'model_content'	=> array('MTEXT_UNI', ''),
						'model_level'	=> array('TINT:1', 0),
						'model_pm'		=> array('BOOL', 0),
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
				$this->table_prefix . 'bryxfr_posttoolkit_models',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_posttoolkit_models_enabled', 1)),

			array('permission.add', array('f_bryxfr_posttoolkit_models', false)),
			array('permission.add', array('u_bryxfr_posttoolkit_models_pm')),
			array('permission.add', array('a_bryxfr_posttoolkit_models')),

			array('if', array(
				array('permission.role_exists', array('ROLE_FORUM_STANDARD')),
				array('permission.permission_set', array('ROLE_FORUM_STANDARD', 'f_bryxfr_posttoolkit_models')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_FORUM_POLLS')),
				array('permission.permission_set', array('ROLE_FORUM_POLLS', 'f_bryxfr_posttoolkit_models')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_FORUM_FULL')),
				array('permission.permission_set', array('ROLE_FORUM_FULL', 'f_bryxfr_posttoolkit_models')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_STANDARD')),
				array('permission.permission_set', array('ROLE_USER_STANDARD', 'u_bryxfr_posttoolkit_models_pm')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_FULL')),
				array('permission.permission_set', array('ROLE_USER_FULL', 'u_bryxfr_posttoolkit_models_pm')),
			)),
			array('permission.permission_set', array('REGISTERED', 'u_bryxfr_posttoolkit_models_pm', 'group')),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_STANDARD')),
				array('permission.permission_set', array('ROLE_ADMIN_STANDARD', 'a_bryxfr_posttoolkit_models')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_FULL')),
				array('permission.permission_set', array('ROLE_ADMIN_FULL', 'a_bryxfr_posttoolkit_models')),
			)),

			array('custom', array(array($this, 'add_samples'))),
		);
	}

	/**
	 * Two sample templates, in the default language of the board.
	 *
	 * @return void
	 */
	public function add_samples()
	{
		$path = $this->phpbb_root_path . 'ext/bryxfr/posttoolkit/language/';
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
				'model_title'	=> utf8_htmlspecialchars($lang['BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_' . $sample . '_TITLE']),
				'model_content'	=> utf8_htmlspecialchars($lang['BRYXFR_POSTTOOLKIT_MODELS_SAMPLE_' . $sample]),
				'model_level'	=> 0,
				'model_pm'		=> 1,
				'model_order'	=> $order + 1,
			);
		}

		$this->db->sql_multi_insert($this->table_prefix . 'bryxfr_posttoolkit_models', $rows);
	}
}
