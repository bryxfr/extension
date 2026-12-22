<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\acp;

/**
 * ACP module info
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\aiassistant\acp\main_module',
			'title'		=> 'ACP_BRYXFR_AIASSISTANT',
			'modes'		=> array(
				'manage'	=> array(
					'title'	=> 'ACP_BRYXFR_AIASSISTANT',
					'auth'	=> 'ext_bryxfr/aiassistant && acl_a_bryxfr_aiassistant',
					'cat'	=> array('ACP_CAT_BRYXFR'),
				),
			),
		);
	}
}
