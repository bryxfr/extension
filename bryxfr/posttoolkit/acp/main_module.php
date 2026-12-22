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
 * ACP module: every feature of the extension on one page, each in its tab.
 */
class main_module extends tabs
{
	const TABS = array(
		'codes'		=> array(
			'page'		=> codes_page::class,
			'auth'		=> 'a_bbcode',
			'label'		=> 'ACP_BRYXFR_POSTTOOLKIT_CODES',
			'icon'		=> 'fa-code',
		),
		'images'	=> array(
			'page'		=> images_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_POSTTOOLKIT_IMAGES',
			'icon'		=> 'fa-picture-o',
			'switches'	=> array('bryxfr_posttoolkit_images_enabled'),
		),
		'mentions'	=> array(
			'page'		=> mentions_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_POSTTOOLKIT_MENTIONS',
			'icon'		=> 'fa-at',
			'switches'	=> array('bryxfr_posttoolkit_mentions_enabled'),
		),
		'models'	=> array(
			'page'		=> models_page::class,
			'auth'		=> 'a_bryxfr_posttoolkit_models',
			'label'		=> 'ACP_BRYXFR_POSTTOOLKIT_MODELS',
			'icon'		=> 'fa-file-text-o',
			'switches'	=> array('bryxfr_posttoolkit_models_enabled'),
		),
		'history'	=> array(
			'page'		=> history_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_POSTTOOLKIT_HISTORY',
			'icon'		=> 'fa-history',
			'switches'	=> array('bryxfr_posttoolkit_history_enabled'),
		),
	);
}
