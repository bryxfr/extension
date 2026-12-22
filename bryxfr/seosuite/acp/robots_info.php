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
 * ACP module info: robots.txt and crawlers
 */
class robots_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\seosuite\acp\robots_module',
			'title'		=> 'ACP_BRYXFR_SEOSUITE_ROBOTS',
			'modes'		=> array(
				'settings'	=> array(
					'title'	=> 'ACP_BRYXFR_SEOSUITE_ROBOTS_SETTINGS',
					'auth'	=> 'ext_bryxfr/seosuite && acl_a_bryxfr_seosuite_robots',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
