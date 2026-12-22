<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\nightmode\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\nightmode\acp\main_module',
			'title'		=> 'ACP_BRYXFR_NIGHTMODE',
			'modes'		=> array(
				'settings'	=> array(
					'title'	=> 'ACP_BRYXFR_NIGHTMODE',
					'auth'	=> 'ext_bryxfr/nightmode && acl_a_board',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
