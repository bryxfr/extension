<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\acp;

use bryxfr\membertoolkit\features;

/**
 * ACP module: every feature of the extension on one page, each in its tab.
 */
class main_module extends tabs
{
	const TABS = array(
		'avatars'	=> array(
			'page'		=> avatars_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_MTK_AVATARS',
			'icon'		=> 'fa-user-circle-o',
			'switches'	=> array(features::RESIZE, features::THUMBNAILS),
		),
		'badges'	=> array(
			'page'		=> badges_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_MTK_BADGES',
			'icon'		=> 'fa-trophy',
			'switches'	=> array(features::BADGES),
		),
		'reactions'	=> array(
			'page'		=> reactions_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_MTK_REACTIONS',
			'icon'		=> 'fa-smile-o',
			'switches'	=> array(features::REACTIONS),
		),
	);
}
