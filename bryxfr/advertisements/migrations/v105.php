<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\migrations;

/**
 * Advertisements 1.0.5: folder of the images sent by administrators. Addresses set before stay as they are.
 */
class v105 extends \phpbb\db\migration\container_aware_migration
{
	const FOLDER = 'files/bryxfr_advertisements/';

	public function effectively_installed()
	{
		return is_file($this->phpbb_root_path . self::FOLDER . 'index.htm');
	}

	public static function depends_on()
	{
		return array('\bryxfr\advertisements\migrations\v103');
	}

	public function update_data()
	{
		return array(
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
	 * Create the folder, closed to direct access like the rest of files/. When it cannot be created now, it is tried
	 * again at the first image sent.
	 *
	 * @return void
	 */
	public function create_folder()
	{
		$filesystem = $this->container->get('filesystem');

		try
		{
			$filesystem->mkdir($this->phpbb_root_path . self::FOLDER, 0755);
			$filesystem->touch($this->phpbb_root_path . self::FOLDER . 'index.htm');
		}
		catch (\phpbb\filesystem\exception\filesystem_exception $e)
		{
			return;
		}
	}

	/**
	 * Delete the folder and its images.
	 *
	 * @return void
	 */
	public function remove_folder()
	{
		try
		{
			$this->container->get('filesystem')->remove($this->phpbb_root_path . self::FOLDER);
		}
		catch (\phpbb\filesystem\exception\filesystem_exception $e)
		{
			return;
		}
	}
}
