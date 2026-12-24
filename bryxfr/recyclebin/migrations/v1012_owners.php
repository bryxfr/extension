<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\recyclebin\migrations;

/**
 * Recycle Bin 1.0.12: the attachments of private messages already kept get their author as owner, and lose their name and
 * their forum, like those kept since this version: only the founders see them, and they are erased with the account. An
 * item could then mix them with attachments of posts, under the forum of these.
 */
class v1012_owners extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return array('\bryxfr\recyclebin\migrations\v1011_menu');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'set_owners'))),
		);
	}

	/**
	 * Owner of each item, read in its kept rows. The items last three months at most: there are only a few of them.
	 *
	 * @return void
	 */
	public function set_owners()
	{
		$items_table = $this->table_prefix . 'bryxfr_recyclebin';

		$sql = 'SELECT i.item_id, r.row_data
			FROM ' . $items_table . ' i, ' . $this->table_prefix . "bryxfr_recyclebin_rows r
			WHERE i.item_type = 'attachment'
				AND r.item_id = i.item_id
				AND r.row_table = 'attachments'";
		$result = $this->db->sql_query($sql);
		$owners = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$attachment = json_decode($row['row_data'], true);

			if (!empty($attachment['in_message']) && !empty($attachment['poster_id']))
			{
				$owners[(int) $row['item_id']] = (int) $attachment['poster_id'];
			}
		}
		$this->db->sql_freeresult($result);

		foreach ($owners as $item_id => $owner)
		{
			$sql = 'UPDATE ' . $items_table . '
				SET ' . $this->db->sql_build_array('UPDATE', array('item_owner' => $owner, 'item_forum' => 0, 'item_label' => '')) . '
				WHERE item_id = ' . (int) $item_id;
			$this->db->sql_query($sql);
		}
	}
}
