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
 * ACP module whose features each have a tab: shows the tabs the administrator may open, and opens the chosen one.
 *
 * The same file in the bryxfr extensions that use it, except for their name; checked by tools/check.php.
 */
abstract class tabs
{
	/**
	 * Tabs by name, in the order shown:
	 *	- page		Class of the page
	 *	- auth		Permission needed to open it
	 *	- label		Language key of its name
	 *	- icon		Font Awesome icon
	 *	- switches	Settings that turn its features on, if any
	 *
	 * @var array
	 */
	const TABS = array();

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
	 * @param string	$mode	Tab opened when the address names none, if it is one
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		$auth = $phpbb_container->get('auth');
		$language = $phpbb_container->get('language');

		$language->add_lang('acp_advertisements', 'bryxfr/advertisements');

		$tabs = array_filter(static::TABS, function ($tab) use ($auth) {
			return $auth->acl_get($tab['auth']);
		});
		$active = $phpbb_container->get('request')->variable('tab', $mode);
		$active = isset($tabs[$active]) ? $active : (string) key($tabs);

		$this->show_tabs($tabs, $active);

		$page = new $tabs[$active]['page']();
		$page->u_action = $this->tab_url($active);
		$page->main();

		$this->page_title = $language->lang('ACP_BRYXFR_ADVERTISEMENTS') . $language->lang('COLON') . ' ' . $language->lang($tabs[$active]['label']);
		$this->tpl_name = $page->tpl_name;
	}

	/**
	 * Fills the tabs of the page header.
	 *
	 * @param array		$tabs
	 * @param string	$active
	 * @return void
	 */
	protected function show_tabs(array $tabs, $active)
	{
		global $phpbb_container;

		$config = $phpbb_container->get('config');

		foreach ($tabs as $name => $tab)
		{
			$switches = isset($tab['switches']) ? $tab['switches'] : array();
			$turned_on = array_filter($switches, function ($switch) use ($config) {
				return !empty($config[$switch]);
			});

			$phpbb_container->get('template')->assign_block_vars('bryxfr_tabs', array(
				'LABEL'		=> $phpbb_container->get('language')->lang($tab['label']),
				'ICON'		=> $tab['icon'],
				'S_ACTIVE'	=> $name === $active,
				'S_OFF'		=> $switches && !$turned_on,
				'U_TAB'		=> $this->tab_url($name),
			));
		}
	}

	/**
	 * Address of a tab.
	 *
	 * @param string $name
	 * @return string
	 */
	protected function tab_url($name)
	{
		return $this->u_action . '&amp;tab=' . $name;
	}
}
