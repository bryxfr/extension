<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\acp;

/**
 * ACP module info: the list of the themes in the menu, the tabs of the editor out of it.
 */
class main_info
{
	public function module()
	{
		$modes = array();

		foreach (array('themes', 'colours', 'images', 'stylesheets', 'scripts', 'templates') as $mode)
		{
			$modes[$mode] = array(
				'title'		=> 'ACP_BRYXFR_THEME_' . ($mode === 'themes' ? 'THEMES' : 'TAB_' . strtoupper($mode)),
				'auth'		=> 'ext_bryxfr/theme && acl_a_bryxfr_theme',
				'display'	=> $mode === 'themes',
				'cat'		=> array('ACP_BRYXFR_THEME'),
			);
		}

		// Single mode of 1.0.1, kept so that its module can be removed
		$modes['manage'] = array(
			'title'		=> 'ACP_BRYXFR_THEME_MANAGE',
			'auth'		=> 'ext_bryxfr/theme && acl_a_bryxfr_theme',
			'display'	=> false,
			'cat'		=> array('ACP_BRYXFR_THEME'),
		);

		return array(
			'filename'	=> '\bryxfr\theme\acp\main_module',
			'title'		=> 'ACP_BRYXFR_THEME',
			'modes'		=> $modes,
		);
	}
}
