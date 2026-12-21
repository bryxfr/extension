<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\homepage\acp\main_module',
			'title'		=> 'ACP_BRYXFR_HOMEPAGE',
			'modes'		=> array(
				'settings'	=> array(
					'title'	=> 'ACP_BRYXFR_HOMEPAGE_SETTINGS',
					'auth'	=> 'ext_bryxfr/homepage && acl_a_board',
					'cat'	=> array('ACP_BRYXFR_HOMEPAGE'),
				),
			),
		);
	}
}
