<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\acp;

/**
 * ACP module: the advertisements and the message about ad blockers, each in its tab.
 */
class main_module extends tabs
{
	const TABS = array(
		'settings'	=> array(
			'page'		=> places_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_ADVERTISEMENTS_DISPLAY',
			'icon'		=> 'fa-bullhorn',
			'switches'	=> array('bryxfr_advertisements_enabled'),
		),
		'blockers'	=> array(
			'page'		=> blockers_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_ADVERTISEMENTS_BLOCKERS',
			'icon'		=> 'fa-ban',
			'switches'	=> array('bryxfr_advertisements_adblock'),
		),
	);
}
