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
			'filename'	=> '\bryxfr\seometa\acp\urls_module',
			'title'		=> 'ACP_BRYXFR_SEOURLS',
			'modes'		=> array(
				'htaccess'	=> array(
					'title'	=> 'ACP_BRYXFR_SEOURLS_HTACCESS',
					'auth'	=> 'ext_bryxfr/seometa && acl_a_server',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
