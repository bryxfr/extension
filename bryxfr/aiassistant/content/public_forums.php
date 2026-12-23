<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\content;

/**
 * Forums that everybody can read without a password.
 */
class public_forums
{
	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var int[]|null Found once per request */
	protected $ids;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface $db
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db)
	{
		$this->db = $db;
	}

	/**
	 * Ids of the forums.
	 *
	 * @return int[]
	 */
	public function ids()
	{
		if ($this->ids === null)
		{
			$sql = 'SELECT *
				FROM ' . USERS_TABLE . '
				WHERE user_id = ' . ANONYMOUS;
			$result = $this->db->sql_query($sql);
			$guest = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			$auth = new \phpbb\auth\auth();
			$auth->acl($guest);
			$readable = array_keys($auth->acl_getf('f_read', true));

			$this->ids = array();

			if ($readable)
			{
				$sql = 'SELECT forum_id
					FROM ' . FORUMS_TABLE . '
					WHERE ' . $this->db->sql_in_set('forum_id', $readable) . "
						AND forum_type = " . FORUM_POST . "
						AND forum_password = ''";
				$result = $this->db->sql_query($sql);
				$this->ids = array_map('intval', array_column($this->db->sql_fetchrowset($result), 'forum_id'));
				$this->db->sql_freeresult($result);
			}
		}

		return $this->ids;
	}
}
