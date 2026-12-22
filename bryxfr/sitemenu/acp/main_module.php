<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu\acp;

/**
 * ACP module: the links of the menu and its look, each in its tab.
 */
class main_module extends tabs
{
	const TABS = array(
		'links'	=> array(
			'page'	=> links_page::class,
			'auth'	=> 'a_bryxfr_sitemenu',
			'label'	=> 'ACP_BRYXFR_SITEMENU_LINKS',
			'icon'	=> 'fa-list-ul',
		),
		'look'	=> array(
			'page'	=> look_page::class,
			'auth'	=> 'a_bryxfr_sitemenu',
			'label'	=> 'ACP_BRYXFR_SITEMENU_LOOK',
			'icon'	=> 'fa-paint-brush',
		),
	);
}
