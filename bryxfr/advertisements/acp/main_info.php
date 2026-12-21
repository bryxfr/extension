<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\advertisements\acp\main_module',
			'title'		=> 'ACP_BRYXFR_ADVERTISEMENTS',
			'modes'		=> array(
				'settings'	=> array(
					'title'	=> 'ACP_BRYXFR_ADVERTISEMENTS_SETTINGS',
					'auth'	=> 'ext_bryxfr/advertisements && acl_a_board',
					'cat'	=> array('ACP_BRYXFR_ADVERTISEMENTS'),
				),
			),
		);
	}
}
