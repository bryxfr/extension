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
 * AI Assistant 1.0.0: account of the assistant. Deleting the data of the extension deletes the account; its messages stay.
 */
class v100_account extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return !empty($this->config['bryxfr_aiassistant_user_id']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\aiassistant\migrations\v100');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'create_account'))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'delete_account'))),
		);
	}

	/**
	 * Create the account.
	 *
	 * @return void
	 */
	public function create_account()
	{
		$this->factory()->create();
	}

	/**
	 * Delete the account.
	 *
	 * @return void
	 */
	public function delete_account()
	{
		$this->factory()->delete();
	}

	/**
	 * Class that creates and deletes the account.
	 *
	 * @return \bryxfr\aiassistant\account_factory
	 */
	protected function factory()
	{
		return new \bryxfr\aiassistant\account_factory($this->config, $this->db, $this->phpbb_root_path, $this->php_ext);
	}
}
