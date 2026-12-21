<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\contactadmin\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\contactadmin\acp\main_module',
			'title'		=> 'ACP_BRYXFR_CONTACTADMIN',
			'modes'		=> array(
				'settings'	=> array(
					'title'	=> 'ACP_BRYXFR_CONTACTADMIN_SETTINGS',
					'auth'	=> 'ext_bryxfr/contactadmin && acl_a_board',
					'cat'	=> array('ACP_BRYXFR_CONTACTADMIN'),
				),
				'requests'	=> array(
					'title'	=> 'ACP_BRYXFR_CONTACTADMIN_REQUESTS',
					'auth'	=> 'ext_bryxfr/contactadmin && acl_a_board',
					'cat'	=> array('ACP_BRYXFR_CONTACTADMIN'),
				),
			),
		);
	}
}
