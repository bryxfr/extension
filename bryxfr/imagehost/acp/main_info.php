<?php
/**
 *
 * Image Hosting. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\imagehost\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\imagehost\acp\main_module',
			'title'		=> 'ACP_BRYXFR_IMAGEHOST',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_IMAGEHOST_MANAGE',
					'auth'	=> 'ext_bryxfr/imagehost && acl_a_board',
					'cat'	=> array('ACP_BRYXFR_IMAGEHOST'),
				),
			),
		);
	}
}
