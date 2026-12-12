<?php

namespace bryxfr\autopolls\acp;

class main_info
{
	public function module()
	{
		return array(
			'filename' => '\\bryxfr\\autopolls\\acp\\main_module',
			'title' => 'ACP_AUTOPOLLS_TITLE',
			'modes' => array(
				'manage' => array(
					'title' => 'ACP_AUTOPOLLS_MANAGE',
					'auth' => 'ext_bryxfr/autopolls && acl_a_board',
					'cat' => array('ACP_AUTOPOLLS_TITLE'),
				),
			),
		);
	}
}
