<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\sitemenu\acp\main_module',
			'title'		=> 'ACP_BRYXFR_SITEMENU',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_SITEMENU_MANAGE',
					'auth'	=> 'ext_bryxfr/sitemenu && acl_a_bryxfr_sitemenu',
					'cat'	=> array('ACP_BRYXFR_SITEMENU'),
				),
			),
		);
	}
}
