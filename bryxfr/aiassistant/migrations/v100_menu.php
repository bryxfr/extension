<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\migrations;

/**
 * AI Assistant 1.0.0: pages of the Bryxfr ACP category in the order of acp/menu_order.php.
 *
 * Every bryxfr extension puts the whole category in order when installed, so the order does not depend on the order of
 * installation.
 */
class v100_menu extends \phpbb\db\migration\container_aware_migration
{
	public static function depends_on()
	{
		return array('\bryxfr\aiassistant\migrations\v100_page');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'sort_menu'))),
		);
	}

	/**
	 * Put the pages of every bryxfr extension in order.
	 *
	 * @return void
	 */
	public function sort_menu()
	{
		$menu_order = new \bryxfr\aiassistant\acp\menu_order(
			$this->db,
			$this->container->get('module.manager'),
			$this->table_prefix . 'modules'
		);
		$menu_order->apply();
	}
}
