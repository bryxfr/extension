<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\avatarresize\migrations;

/**
 * Avatar Resize 1.0.2: one switch for each feature, and the thumbnails of the former Member Avatar extension.
 *
 * Member Avatar has no data. It is taken off phpBB's list, and the thumbnails are on afterwards only when it was
 * enabled: the member list never changes by itself.
 */
class v102 extends \phpbb\db\migration\migration
{
	/** Former extension. */
	public const FORMER = 'bryxfr/memberavatar';

	public static function depends_on()
	{
		return array('\bryxfr\avatarresize\migrations\v100');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'take_over'))),

			// A setting already there is left as it is
			array('config.add', array('bryxfr_avatarresize_enabled', 1)),
			array('config.add', array('bryxfr_avatarresize_thumbnails', 0)),
		);
	}

	/**
	 * Turn the thumbnails on when Member Avatar is enabled, then take it off phpBB's list.
	 *
	 * @return void
	 */
	public function take_over()
	{
		$sql = 'SELECT ext_active
			FROM ' . $this->table_prefix . "ext
			WHERE ext_name = '" . $this->db->sql_escape(self::FORMER) . "'";
		$result = $this->db->sql_query($sql);
		$active = (bool) $this->db->sql_fetchfield('ext_active');
		$this->db->sql_freeresult($result);

		if ($active)
		{
			$this->config->set('bryxfr_avatarresize_thumbnails', 1);
		}

		$sql = 'DELETE FROM ' . $this->table_prefix . "ext
			WHERE ext_name = '" . $this->db->sql_escape(self::FORMER) . "'";
		$this->db->sql_query($sql);
	}
}
