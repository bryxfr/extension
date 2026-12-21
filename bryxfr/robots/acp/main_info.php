<?php
/**
 *
 * Robots. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\robots\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\robots\acp\main_module',
			'title'		=> 'ACP_BRYXFR_ROBOTS',
			'modes'		=> array(
				'settings'	=> array(
					'title'	=> 'ACP_BRYXFR_ROBOTS_SETTINGS',
					'auth'	=> 'ext_bryxfr/robots && acl_a_bryxfr_robots',
					'cat'	=> array('ACP_BRYXFR_ROBOTS'),
				),
			),
		);
	}
}
