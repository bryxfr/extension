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
 * ACP module: opens the page of the chosen mode.
 */
class main_module
{
	/** @var array Page of each mode */
	const PAGES = array(
		'manage'	=> codes_page::class,
		'images'	=> images_page::class,
		'models'	=> models_page::class,
	);

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/**
	 * Main ACP module
	 *
	 * @param int		$id
	 * @param string	$mode
	 * @return void
	 */
	public function main($id, $mode)
	{
		$class = self::PAGES[$mode];
		$page = new $class();
		$page->u_action = $this->u_action;
		$page->main();

		$this->page_title = $page->page_title;
		$this->tpl_name = $page->tpl_name;
	}
}
