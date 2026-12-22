<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\bbcodebox\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\bbcodebox\acp\main_module',
			'title'		=> 'ACP_BRYXFR_BBCB',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_BBCB_MANAGE',
					'auth'	=> 'ext_bryxfr/bbcodebox && acl_a_bbcode',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
				'images'	=> array(
					'title'	=> 'ACP_BRYXFR_IMAGEHOST_MANAGE',
					'auth'	=> 'ext_bryxfr/bbcodebox && acl_a_board',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
				'models'	=> array(
					'title'	=> 'ACP_BRYXFR_POSTMODELS_MANAGE',
					'auth'	=> 'ext_bryxfr/bbcodebox && acl_a_bryxfr_postmodels',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
