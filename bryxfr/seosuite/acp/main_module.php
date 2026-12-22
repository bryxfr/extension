<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\acp;

use bryxfr\seosuite\sitemap\generator;
use bryxfr\seosuite\urls\switcher;

/**
 * ACP module: every feature of the extension on one page, each in its tab.
 */
class main_module extends tabs
{
	const TABS = array(
		'tags'		=> array(
			'page'		=> tags_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_SEOSUITE_TAGS',
			'icon'		=> 'fa-tags',
			'switches'	=> array('bryxfr_seosuite_opengraph', 'bryxfr_seosuite_jsonld', 'bryxfr_seosuite_favicon'),
		),
		'urls'		=> array(
			'page'		=> urls_page::class,
			'auth'		=> 'a_server',
			'label'		=> 'ACP_BRYXFR_SEOSUITE_URLS',
			'icon'		=> 'fa-link',
			'switches'	=> array(switcher::ENABLED),
		),
		'sitemap'	=> array(
			'page'		=> sitemap_page::class,
			'auth'		=> 'a_board',
			'label'		=> 'ACP_BRYXFR_SEOSUITE_SITEMAP',
			'icon'		=> 'fa-sitemap',
			'switches'	=> array(generator::ENABLED),
		),
		'robots'	=> array(
			'page'		=> robots_page::class,
			'auth'		=> 'a_bryxfr_seosuite_robots',
			'label'		=> 'ACP_BRYXFR_SEOSUITE_ROBOTS',
			'icon'		=> 'fa-shield',
			'switches'	=> array('bryxfr_seosuite_robots_enabled', 'bryxfr_seosuite_robots_deny'),
		),
	);
}
