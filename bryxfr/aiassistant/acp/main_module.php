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

use bryxfr\aiassistant\settings;

/**
 * ACP module: every feature of the extension on one page, each in its tab.
 */
class main_module extends tabs
{
	const TABS = array(
		'settings'		=> array(
			'page'		=> general_page::class,
			'auth'		=> 'a_bryxfr_aiassistant',
			'label'		=> 'ACP_BRYXFR_AIASSISTANT_GENERAL',
			'icon'		=> 'fa-cog',
			'switches'	=> array(settings::PREFIX . 'enabled'),
		),
		'profile'		=> array(
			'page'		=> profile_page::class,
			'auth'		=> 'a_bryxfr_aiassistant',
			'label'		=> 'ACP_BRYXFR_AIASSISTANT_PROFILE',
			'icon'		=> 'fa-user-circle-o',
		),
		'forums'		=> array(
			'page'		=> forums_page::class,
			'auth'		=> 'a_bryxfr_aiassistant',
			'label'		=> 'ACP_BRYXFR_AIASSISTANT_FORUMS',
			'icon'		=> 'fa-comments-o',
		),
		'texts'			=> array(
			'page'		=> texts_page::class,
			'auth'		=> 'a_bryxfr_aiassistant',
			'label'		=> 'ACP_BRYXFR_AIASSISTANT_TEXTS',
			'icon'		=> 'fa-pencil',
		),
		'publications'	=> array(
			'page'		=> publications_page::class,
			'auth'		=> 'a_bryxfr_aiassistant',
			'label'		=> 'ACP_BRYXFR_AIASSISTANT_PUBLICATIONS',
			'icon'		=> 'fa-calendar',
		),
		'usage'			=> array(
			'page'		=> usage_page::class,
			'auth'		=> 'a_bryxfr_aiassistant',
			'label'		=> 'ACP_BRYXFR_AIASSISTANT_USAGE',
			'icon'		=> 'fa-bar-chart',
		),
	);
}
