<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\theme\acp\main_module',
			'title'		=> 'ACP_BRYXFR_THEME',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_THEME_MANAGE',
					'auth'	=> 'ext_bryxfr/theme && acl_a_bryxfr_theme',
					'cat'	=> array('ACP_BRYXFR_THEME'),
				),
			),
		);
	}
}
