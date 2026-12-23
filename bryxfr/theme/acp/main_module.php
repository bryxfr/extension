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
 * ACP module: each mode is a page of the editor, handled by its service. The mode "colours" opens the workshop,
 * which took the place of the pages of the colours, the images and the code.
 */
class main_module
{
	/** @var string */
	public $u_action;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $page_title;

	/**
	 * Main ACP module
	 *
	 * @param int		$id
	 * @param string	$mode
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		$pages = array_fill_keys(array('colours', 'images', 'stylesheets', 'scripts', 'templates'), 'workshop') + array_fill_keys(array('themes', 'manage'), 'themes');
		if (!isset($pages[$mode]))
		{
			trigger_error('NO_MODE', E_USER_ERROR);
		}

		$phpbb_container->get('bryxfr.theme.admin.' . $pages[$mode])->run($this);
	}
}
