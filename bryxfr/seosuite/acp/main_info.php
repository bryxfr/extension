<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\acp;

/**
 * ACP module info: one page for the whole extension, open to the administrators who may open one of its tabs
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\seosuite\acp\main_module',
			'title'		=> 'ACP_BRYXFR_SEOSUITE',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_SEOSUITE',
					'auth'	=> 'ext_bryxfr/seosuite && (acl_a_board || acl_a_server || acl_a_bryxfr_seosuite_robots)',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
