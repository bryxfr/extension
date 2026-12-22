<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\migrations;

/**
 * SEO Suite 1.0.8: one ACP page for the whole extension, instead of one for the addresses and one for the robots.
 */
class v108_page extends v105_pages
{
	public static function depends_on()
	{
		return array('\bryxfr\seosuite\migrations\v106_favicon');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'remove_former_pages'))),
			array('custom', array(array($this, 'add_page'))),
			array('custom', array(array($this, 'sort_modules'))),
		);
	}

	public function revert_data()
	{
		return array();
	}

	/**
	 * Add the page, which a new installation already has.
	 *
	 * @return void
	 */
	public function add_page()
	{
		$module_tool = $this->container->get('migrator.tool.module');

		if (!$module_tool->exists('acp', self::SHARED_CATEGORY, 'ACP_BRYXFR_SEOSUITE'))
		{
			$module_tool->add('acp', self::SHARED_CATEGORY, array(
				'module_basename'	=> self::MODULE,
				'modes'				=> array('manage'),
			));
		}
	}
}
