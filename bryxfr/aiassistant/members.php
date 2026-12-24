<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant;

/**
 * Members and the conditions of the assistant.
 *
 * The board does not check the age of its members. So the assistant only talks with, and only reads the messages of,
 * members who said that they are adults and accept that their messages are sent to Anthropic. A member whose profile or
 * group says otherwise cannot accept.
 */
class members
{
	/** Youngest age allowed */
	const ADULT_AGE = 18;

	/** Permission to write to the assistant */
	const PERMISSION = 'u_bryxfr_aiassistant';

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param string							$table
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\db\driver\driver_interface $db, $table)
	{
		$this->auth = $auth;
		$this->db = $db;
		$this->table = $table;
	}

	/**
	 * Whether a user is a registered member, not a guest or a bot.
	 *
	 * @param \phpbb\user $user
	 * @return bool
	 */
	public static function is_member(\phpbb\user $user)
	{
		return !empty($user->data['is_registered']) && empty($user->data['is_bot']);
	}

	/**
	 * Members who accepted the conditions, among some members.
	 *
	 * @param int[] $user_ids
	 * @return int[]
	 */
	public function accepted(array $user_ids)
	{
		if (!$user_ids)
		{
			return array();
		}

		$sql = 'SELECT m.user_id, u.user_birthday
			FROM ' . $this->table . ' m, ' . USERS_TABLE . ' u
			WHERE u.user_id = m.user_id
				AND ' . $this->db->sql_in_set('m.user_id', array_map('intval', array_unique($user_ids)));
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		$accepted = array();

		foreach ($rows as $row)
		{
			// A birth date added to the profile later counts too.
			if (!self::is_under_age($row['user_birthday']))
			{
				$accepted[] = (int) $row['user_id'];
			}
		}

		return $accepted;
	}

	/**
	 * Whether a member accepted the conditions.
	 *
	 * @param int $user_id
	 * @return bool
	 */
	public function has_accepted($user_id)
	{
		return (bool) $this->accepted(array((int) $user_id));
	}

	/**
	 * Whether a member may write to the assistant.
	 *
	 * @param int $user_id
	 * @return bool
	 */
	public function may_use($user_id)
	{
		$user_id = (int) $user_id;

		if ($user_id === ANONYMOUS || !$user_id)
		{
			return false;
		}

		$list = $this->auth->acl_get_list($user_id, self::PERMISSION);

		return !empty($list[0][self::PERMISSION]);
	}

	/**
	 * Whether the board knows that a member is not an adult: birth date of the profile, or group of the children
	 * registered with the consent of their parents (COPPA).
	 *
	 * @param int $user_id
	 * @return bool
	 */
	public function is_minor($user_id)
	{
		$sql = 'SELECT user_birthday
			FROM ' . USERS_TABLE . '
			WHERE user_id = ' . (int) $user_id;
		$result = $this->db->sql_query($sql);
		$birthday = $this->db->sql_fetchfield('user_birthday');
		$this->db->sql_freeresult($result);

		if (self::is_under_age($birthday))
		{
			return true;
		}

		$sql = 'SELECT ug.user_id
			FROM ' . USER_GROUP_TABLE . ' ug, ' . GROUPS_TABLE . " g
			WHERE g.group_name = 'REGISTERED_COPPA'
				AND ug.group_id = g.group_id
				AND ug.user_pending = 0
				AND ug.user_id = " . (int) $user_id;
		$result = $this->db->sql_query($sql);
		$is_child = (bool) $this->db->sql_fetchfield('user_id');
		$this->db->sql_freeresult($result);

		return $is_child;
	}

	/**
	 * Records that a member accepts the conditions.
	 *
	 * @param int $user_id
	 * @return void
	 */
	public function accept($user_id)
	{
		$this->withdraw(array($user_id));

		$sql = 'INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', array(
			'user_id'		=> (int) $user_id,
			'accepted_time'	=> time(),
		));

		// The form sent twice by a double click: the second insert fails on the key without disturbing the page
		$this->db->sql_return_on_error(true);
		$this->db->sql_query($sql);
		$this->db->sql_return_on_error(false);
	}

	/**
	 * Forgets that members accepted the conditions: their messages are no longer sent.
	 *
	 * @param int[] $user_ids
	 * @return void
	 */
	public function withdraw(array $user_ids)
	{
		$sql = 'DELETE FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('user_id', array_map('intval', $user_ids));
		$this->db->sql_query($sql);
	}

	/**
	 * Members who accepted the conditions.
	 *
	 * @return int
	 */
	public function count()
	{
		$sql = 'SELECT COUNT(user_id) AS members
			FROM ' . $this->table;
		$result = $this->db->sql_query($sql);
		$members = (int) $this->db->sql_fetchfield('members');
		$this->db->sql_freeresult($result);

		return $members;
	}

	/**
	 * Whether a birth date is the one of a minor. A member who gives no year is not known to be one.
	 *
	 * @param string $birthday Day, month and year of the profile, such as " 1- 2-1990"
	 * @return bool
	 */
	public static function is_under_age($birthday)
	{
		$parts = array_map('intval', explode('-', (string) $birthday));

		if (count($parts) !== 3 || !$parts[2])
		{
			return false;
		}

		list($day, $month, $year) = $parts;
		$adult_on = gmmktime(0, 0, 0, max(1, $month), max(1, $day), $year + self::ADULT_AGE);

		return $adult_on > time();
	}
}
