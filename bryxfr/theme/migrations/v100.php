<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\migrations;

/**
 * Theme Editor 1.0.0: themes table with the main theme, files folder, settings, permission and the ACP module.
 */
class v100 extends \phpbb\db\migration\migration
{
	/** @var string Folder of the files, from the board root */
	const DIR = 'files/bryxfr_theme';

	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_theme');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_theme'	=> array(
					'COLUMNS'		=> array(
						'theme_id'			=> array('UINT', null, 'auto_increment'),
						'theme_name'		=> array('VCHAR_UNI:100', ''),
						'theme_main'		=> array('BOOL', 0),
						'theme_settings'	=> array('MTEXT_UNI', ''),
						'theme_draft'		=> array('MTEXT_UNI', ''),
						'draft_user_id'		=> array('UINT', 0),
						'preview_user_id'	=> array('UINT', 0),
						'theme_time'		=> array('TIMESTAMP', 0),
					),
					'PRIMARY_KEY'	=> 'theme_id',
					'KEYS'			=> array(
						'preview_user_id'	=> array('INDEX', 'preview_user_id'),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_theme',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_theme_active', 0)),
			array('config.add', array('bryxfr_theme_css', '')),
			array('config.add', array('bryxfr_theme_js', '')),
			array('config.add', array('bryxfr_theme_icon', '')),

			array('permission.add', array('a_bryxfr_theme')),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_FULL')),
				array('permission.permission_set', array('ROLE_ADMIN_FULL', 'a_bryxfr_theme')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_STANDARD')),
				array('permission.permission_set', array('ROLE_ADMIN_STANDARD', 'a_bryxfr_theme')),
			)),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_THEME')),
			array('module.add', array('acp', 'ACP_BRYXFR_THEME', array(
				'module_basename'	=> '\bryxfr\theme\acp\main_module',
				'modes'				=> array('manage'),
			))),

			array('custom', array(array($this, 'create_folder'))),
			array('custom', array(array($this, 'add_main_theme'))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'remove_folder'))),
		);
	}

	/**
	 * The main theme, prosilver as it is, in use. It cannot be deleted.
	 *
	 * @return void
	 */
	public function add_main_theme()
	{
		$sql = 'INSERT INTO ' . $this->table_prefix . 'bryxfr_theme ' . $this->db->sql_build_array('INSERT', array(
			'theme_name'		=> 'prosilver',
			'theme_main'		=> 1,
			'theme_settings'	=> json_encode(array()),
			'theme_draft'		=> '',
			'draft_user_id'		=> 0,
			'preview_user_id'	=> 0,
			'theme_time'		=> time(),
		));
		$this->db->sql_query($sql);

		$this->config->set('bryxfr_theme_active', (int) $this->db->sql_nextid());
	}

	/**
	 * Folder of the files, closed to direct access like the rest of files/.
	 *
	 * @return void
	 */
	public function create_folder()
	{
		$folder = $this->phpbb_root_path . self::DIR;

		if (!is_dir($folder))
		{
			@mkdir($folder, 0755, true);
		}
		@file_put_contents($folder . '/index.htm', '');
	}

	/**
	 * Deletes the folder and every image, style sheet and script in it.
	 *
	 * @return void
	 */
	public function remove_folder()
	{
		$folder = $this->phpbb_root_path . self::DIR;
		if (!is_dir($folder))
		{
			return;
		}

		foreach (new \FilesystemIterator($folder) as $file)
		{
			@unlink($file->getPathname());
		}
		@rmdir($folder);
	}
}
