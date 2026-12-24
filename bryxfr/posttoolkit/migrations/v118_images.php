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
 * Post Toolkit 1.1.8: hosted images. Table, settings, permission and folder.
 */
class v118_images extends \phpbb\db\migration\migration
{
	/** @var string Folder of the images, from the board root */
	const DIR = 'files/bryxfr_posttoolkit';

	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_posttoolkit_images');
	}

	public static function depends_on()
	{
		return array('\bryxfr\posttoolkit\migrations\v118_settings');
	}

	/**
	 * phpBB drops the name of a long table from the names of its indexes on SQLite, where they are shared by the whole
	 * database: each of them has a name of its own.
	 */
	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_posttoolkit_images'	=> array(
					'COLUMNS'		=> array(
						'image_id'		=> array('UINT', null, 'auto_increment'),
						'user_id'		=> array('UINT', 0),
						'image_key'		=> array('CHAR:32', ''),
						'image_ext'		=> array('VCHAR:4', ''),
						'image_width'	=> array('USINT', 0),
						'image_height'	=> array('USINT', 0),
						'image_size'	=> array('UINT:10', 0),
						'image_time'	=> array('TIMESTAMP', 0),
					),
					'PRIMARY_KEY'	=> 'image_id',
					'KEYS'			=> array(
						'image_key'		=> array('UNIQUE', 'image_key'),
						'image_user'	=> array('INDEX', 'user_id'),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_posttoolkit_images',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_posttoolkit_images_enabled', 1)),
			array('config.add', array('bryxfr_posttoolkit_images_file_limit', 2)),
			array('config.add', array('bryxfr_posttoolkit_images_user_limit', 50)),
			array('config.add', array('bryxfr_posttoolkit_images_board_limit', 1024)),
			array('config.add', array('bryxfr_posttoolkit_images_max_side', 2048)),
			array('config.add', array('bryxfr_posttoolkit_images_webp', 1)),
			array('config.add', array('bryxfr_posttoolkit_images_daily_limit', 100)),

			array('permission.add', array('u_bryxfr_posttoolkit_images')),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_STANDARD')),
				array('permission.permission_set', array('ROLE_USER_STANDARD', 'u_bryxfr_posttoolkit_images')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_USER_FULL')),
				array('permission.permission_set', array('ROLE_USER_FULL', 'u_bryxfr_posttoolkit_images')),
			)),
			array('permission.permission_set', array('REGISTERED', 'u_bryxfr_posttoolkit_images', 'group')),

			array('custom', array(array($this, 'create_folder'))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'remove_folder'))),
		);
	}

	/**
	 * Folder of the images, closed to direct access like the rest of files/.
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
	 * Deletes the folder of the images and every image in it.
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

		$files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
		foreach ($files as $file)
		{
			$file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
		}
		@rmdir($folder);
	}
}
