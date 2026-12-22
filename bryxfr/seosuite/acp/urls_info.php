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

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP module info: readable addresses
 */
class urls_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\seosuite\acp\urls_module',
			'title'		=> 'ACP_BRYXFR_SEOSUITE_URLS',
			'modes'		=> array(
				'htaccess'	=> array(
					'title'	=> 'ACP_BRYXFR_SEOSUITE_URLS_HTACCESS',
					'auth'	=> 'ext_bryxfr/seosuite && acl_a_server',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
