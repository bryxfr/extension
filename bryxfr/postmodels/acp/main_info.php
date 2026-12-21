<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\postmodels\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\postmodels\acp\main_module',
			'title'		=> 'ACP_BRYXFR_POSTMODELS',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_POSTMODELS_MANAGE',
					'auth'	=> 'ext_bryxfr/postmodels && acl_a_bryxfr_postmodels',
					'cat'	=> array('ACP_BRYXFR_POSTMODELS'),
				),
			),
		);
	}
}
