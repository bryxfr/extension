<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\membertoolkit\acp\main_module',
			'title'		=> 'ACP_BRYXFR_MEMBERTOOLKIT',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_MEMBERTOOLKIT',
					'auth'	=> 'ext_bryxfr/membertoolkit && acl_a_board',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
