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
 * SEO Suite 1.0.6: favicon. Its file goes in the folder of the share image, which v105_images deletes with its content.
 */
class v106_favicon extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_seosuite_favicon']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\seosuite\migrations\v105_pages');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_seosuite_favicon', '')),
		);
	}
}
