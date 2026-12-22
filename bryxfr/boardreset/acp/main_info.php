<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset\acp;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\\bryxfr\\boardreset\\acp\\main_module',
			'title'		=> 'ACP_BRYXFR_BOARDRESET',
			'modes'		=> array(
				'reset'	=> array(
					'title'	=> 'ACP_BRYXFR_BOARDRESET',
					'auth'	=> 'ext_bryxfr/boardreset && acl_a_board && acl_a_backup',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
