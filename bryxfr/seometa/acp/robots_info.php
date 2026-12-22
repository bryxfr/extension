<?php
/**
 *
 * SEO Meta. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seometa\acp;

/**
 * ACP module info: robots.txt and crawlers
 */
class robots_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\seometa\acp\robots_module',
			'title'		=> 'ACP_BRYXFR_ROBOTS',
			'modes'		=> array(
				'settings'	=> array(
					'title'	=> 'ACP_BRYXFR_ROBOTS_SETTINGS',
					'auth'	=> 'ext_bryxfr/seometa && acl_a_bryxfr_robots',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
