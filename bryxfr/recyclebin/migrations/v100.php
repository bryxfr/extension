<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Recycle Bin 1.0.0: deleted items and their kept rows, settings, ACP module and protection of the kept files folder.
 *
 * Reverting (delete data) also erases every kept file and the <upload_path>/recyclebin folder.
 */
class v100 extends \phpbb\db\migration\migration
{
	/** Content of the .htaccess that denies any HTTP access to the kept files. */
	const HTACCESS = "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder Allow,Deny\n\tDeny from All\n</IfModule>\n";

	/** File name of a kept attachment (phpBB physical_filename, thumbnail thumb_<name>). */
	const FILE_PATTERN = '/\A[A-Za-z0-9_][A-Za-z0-9_.-]{0,254}\z/D';

	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_recyclebin');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v33x\v3319');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_recyclebin'	=> array(
					'COLUMNS'		=> array(
						'item_id'		=> array('UINT', null, 'auto_increment'),
						'item_type'		=> array('VCHAR:16', ''),
						'item_state'	=> array('TINT:1', 0),
						'item_label'	=> array('STEXT_UNI', ''),
						'item_forum'	=> array('UINT', 0),
						'item_count'	=> array('UINT', 0),
						'item_owner'	=> array('UINT', 0),
						'item_user'		=> array('UINT', 0),
						'item_username'	=> array('VCHAR_UNI', ''),
						'item_time'		=> array('TIMESTAMP', 0),
						'item_lock'		=> array('TIMESTAMP', 0),
					),
					'PRIMARY_KEY'	=> 'item_id',
					'KEYS'			=> array(
						'item_time'		=> array('INDEX', array('item_state', 'item_time')),
					),
				),
				$this->table_prefix . 'bryxfr_recyclebin_rows'	=> array(
					'COLUMNS'		=> array(
						'row_id'		=> array('UINT', null, 'auto_increment'),
						'item_id'		=> array('UINT', 0),
						'row_table'		=> array('VCHAR:64', ''),
						'row_data'		=> array('MTEXT_UNI', ''),
					),
					'PRIMARY_KEY'	=> 'row_id',
					'KEYS'			=> array(
						'item_id'		=> array('INDEX', array('item_id', 'row_id')),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_recyclebin',
				$this->table_prefix . 'bryxfr_recyclebin_rows',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_recyclebin_days', 30)),
			array('config.add', array('bryxfr_recyclebin_purge_last', 0, true)),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_RECYCLEBIN')),
			array('module.add', array('acp', 'ACP_BRYXFR_RECYCLEBIN', array(
				'module_basename'	=> '\bryxfr\recyclebin\acp\main_module',
				'modes'				=> array('manage'),
			))),

			array('custom', array(array($this, 'protect_folder'))),
		);
	}

	public function revert_data()
	{
		// phpBB reverts the config.add and module.add steps of update_data() by itself, before this step.
		return array(
			array('custom', array(array($this, 'remove_folder'))),
		);
	}

	/**
	 * Adds the protection files to an existing <upload_path>/recyclebin folder (store::make_dir() also adds them when
	 * it creates the folder).
	 */
	public function protect_folder()
	{
		$root = $this->folder();

		if ($root === '' || !is_dir($root) || is_link($root))
		{
			return;
		}

		if (!is_file($root . '/.htaccess'))
		{
			@file_put_contents($root . '/.htaccess', self::HTACCESS);
		}

		if (!is_file($root . '/index.htm'))
		{
			@file_put_contents($root . '/index.htm', '');
		}
	}

	/**
	 * Erases the kept files of every item (<upload_path>/recyclebin/<item_id>/), the protection files, then the
	 * folder itself. Only numeric item folders and valid file names are touched; links are never followed.
	 */
	public function remove_folder()
	{
		$root = $this->folder();

		if ($root === '' || !is_dir($root) || is_link($root))
		{
			return;
		}

		foreach ((array) @scandir($root) as $item)
		{
			$directory = $root . '/' . $item;

			if (!is_string($item) || !preg_match('/\A[0-9]+\z/', $item) || !is_dir($directory) || is_link($directory))
			{
				continue;
			}

			foreach ((array) @scandir($directory) as $name)
			{
				if (is_string($name) && preg_match(self::FILE_PATTERN, $name) && is_file($directory . '/' . $name))
				{
					@unlink($directory . '/' . $name);
				}
			}

			@rmdir($directory);
		}

		foreach (array('.htaccess', 'index.htm') as $name)
		{
			if (is_file($root . '/' . $name))
			{
				@unlink($root . '/' . $name);
			}
		}

		@rmdir($root);
	}

	/**
	 * Folder of the kept files, <upload_path>/recyclebin, without trailing slash; empty when upload_path is not safe.
	 *
	 * @return string
	 */
	protected function folder()
	{
		$path = trim((string) (isset($this->config['upload_path']) ? $this->config['upload_path'] : ''));

		if ($path === '' || strpos($path, '..') !== false)
		{
			return '';
		}

		return rtrim((strpos($path, '/') === 0) ? $path : $this->phpbb_root_path . $path, '/') . '/recyclebin';
	}
}
