<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\posttoolkit\acp\main_module',
			'title'		=> 'ACP_BRYXFR_POSTTOOLKIT',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_POSTTOOLKIT_MANAGE',
					'auth'	=> 'ext_bryxfr/posttoolkit && acl_a_bbcode',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
				'images'	=> array(
					'title'	=> 'ACP_BRYXFR_POSTTOOLKIT_IMAGES_MANAGE',
					'auth'	=> 'ext_bryxfr/posttoolkit && acl_a_board',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
				'models'	=> array(
					'title'	=> 'ACP_BRYXFR_POSTTOOLKIT_MODELS_MANAGE',
					'auth'	=> 'ext_bryxfr/posttoolkit && acl_a_bryxfr_posttoolkit_models',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
