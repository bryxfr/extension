<?php
/**
 *
 * SEO Urls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls\acp;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\\bryxfr\\seourls\\acp\\main_module',
			'title'		=> 'ACP_BRYXFR_SEOURLS',
			'modes'		=> array(
				'htaccess'	=> array(
					'title'	=> 'ACP_BRYXFR_SEOURLS_HTACCESS',
					'auth'	=> 'ext_bryxfr/seourls && acl_a_server',
					'cat'	=> array('ACP_BRYXFR_SEOURLS'),
				),
			),
		);
	}
}
