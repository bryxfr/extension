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
 * Theme Editor 1.0.1: templates of the theme in use. The extra CSS and JavaScript of 1.0.0 become
 * the files custom.css and custom.js when the settings are read.
 */
class v101 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_theme_templates']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\theme\migrations\v100');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_theme_templates', '')),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'remove_templates'))),
		);
	}

	/**
	 * Deletes the folders of templates, which the removal of the files folder by 1.0.0 leaves.
	 *
	 * @return void
	 */
	public function remove_templates()
	{
		$folder = $this->phpbb_root_path . v100::DIR;
		if (!is_dir($folder))
		{
			return;
		}

		foreach (new \FilesystemIterator($folder) as $item)
		{
			if ($item->isDir() && preg_match('#^(?:templates|tmp)-[a-f0-9]+$#', $item->getFilename()))
			{
				$this->remove_tree($item->getPathname());
			}
		}
	}

	/**
	 * Deletes a folder and everything in it.
	 *
	 * @param string $folder
	 * @return void
	 */
	protected function remove_tree($folder)
	{
		$items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
		foreach ($items as $item)
		{
			if ($item->isDir())
			{
				@rmdir($item->getPathname());
			}
			else
			{
				@unlink($item->getPathname());
			}
		}
		@rmdir($folder);
	}
}
