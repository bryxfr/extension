<?php
/**
 *
 * Automatic Polls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\autopolls\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\\bryxfr\\autopolls\\acp\\main_module',
			'title'		=> 'ACP_BRYXFR_AUTOPOLLS_TITLE',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_AUTOPOLLS_MANAGE',
					'auth'	=> 'ext_bryxfr/autopolls && acl_a_board',
					'cat'	=> array('ACP_BRYXFR_AUTOPOLLS_TITLE'),
				),
			),
		);
	}
}
