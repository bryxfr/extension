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
 * ACP module: each mode is a page of the editor, handled by its service. The list of the themes has
 * a second page, their periods. The mode "colours" opens the workshop, which took the place of its page.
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

		$pages = array('manage' => 'themes', 'colours' => 'workshop', 'images' => 'workshop');
		$page = isset($pages[$mode]) ? $pages[$mode] : $mode;
		if ($page === 'themes' && $phpbb_container->get('request')->variable('tab', '') === 'schedule')
		{
			$page = 'schedule';
		}

		$service = 'bryxfr.theme.admin.' . $page;
		if (!$phpbb_container->has($service))
		{
			trigger_error('NO_MODE', E_USER_ERROR);
		}

		$phpbb_container->get($service)->run($this);
	}
}
