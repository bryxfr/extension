<?php

/**
 * Corbeille : module de l'onglet Outils de l'ACP.
 */
namespace bryxfr\recyclebin\acp;

if (!defined('IN_PHPBB'))
{
	exit;
}

class main_info
{
	public function module()
	{
		return array(
			'filename' => '\\bryxfr\\recyclebin\\acp\\main_module',
			'title'		=> 'ACP_BRYXFR_RECYCLEBIN',
			'modes'		=> array(
				'manage'	=> array('title' => 'ACP_BRYXFR_RECYCLEBIN', 'auth' => 'ext_bryxfr/recyclebin && acl_a_board', 'cat' => array('ACP_BRYXFR_RECYCLEBIN')),
			),
		);
	}
}
