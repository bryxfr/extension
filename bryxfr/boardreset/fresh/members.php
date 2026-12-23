<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset\fresh;

use bryxfr\boardreset\exception\step_failed;
use bryxfr\boardreset\tables;

/**
 * Copies the accounts of the members, and the dates of the board, into the tables of a new board.
 *
 * Only the accounts are kept: every member comes back without any post, group or permission, as if they had just
 * registered at their former date. Nobody gets back an access that they had lost: inactive accounts stay inactive, and
 * the bans still running are kept.
 *
 * An account gets its former id plus a fixed number, so that it never takes the id of a bot of the new board.
 */
class members
{
	/** Real accounts: USER_NORMAL, USER_INACTIVE and USER_FOUNDER, neither the guest nor the bots (USER_IGNORE). */
	const ACCOUNTS = 'user_type IN (0, 1, 3) AND user_id <> 1';

	/** Setting of AI Assistant holding the id of its account, which this extension creates again once enabled. */
	const ASSISTANT = 'bryxfr_aiassistant_user_id';

	/** USER_NORMAL, USER_INACTIVE and INACTIVE_MANUAL of phpBB, whose constants are not loaded here. */
	const NORMAL = 0;
	const INACTIVE = 1;
	const INACTIVE_MANUAL = 3;

	/** Accounts copied by a query. */
	const BATCH = 500;

	/** Columns kept for the founder too: dates, and what a member agreed to. */
	const COLUMNS = array(
		'user_regdate', 'user_passchg', 'user_allow_massemail', 'user_allow_pm', 'user_allow_viewemail',
		'user_allow_viewonline',
	);

	/** Columns kept for the other members only. */
	const MEMBER_COLUMNS = array('user_id', 'user_type', 'user_inactive_reason', 'user_inactive_time');

	/** Notifications to which phpBB subscribes a new member, by e-mail. */
	const NOTIFICATIONS = array('notification.type.post', 'notification.type.topic');

	/** @var tables */
	protected $tables;

	/** @var string */
	protected $prefix;

	/** @var string */
	protected $fresh;

	/** @var int */
	protected $founder;

	/**
	 * @param tables $tables
	 * @param int	 $founder	Id, on the former board, of the founder who resets it
	 */
	public function __construct(tables $tables, $founder)
	{
		$this->tables = $tables;
		$this->prefix = $tables->get_prefix();
		$this->fresh = $this->prefix . tables::FRESH;
		$this->founder = (int) $founder;
	}

	/**
	 * Number of accounts to copy, without the one of the founder.
	 *
	 * @return int
	 */
	public function count()
	{
		return $this->count_accounts($this->prefix, $this->get_left_out());
	}

	/**
	 * Make room for the accounts in the new board.
	 *
	 * @return int		Number added to the former ids
	 */
	public function prepare()
	{
		// A bot of phpBB may have the name of a member, when the former board did not have this bot.
		$this->tables->query("DELETE u, g, n, b
			FROM {$this->fresh}users u
			LEFT JOIN {$this->fresh}user_group g ON g.user_id = u.user_id
			LEFT JOIN {$this->fresh}user_notifications n ON n.user_id = u.user_id
			LEFT JOIN {$this->fresh}bots b ON b.user_id = u.user_id
			WHERE u.user_type = 2
				AND u.user_id <> 1
				AND u.username_clean IN (
					SELECT username_clean
					FROM {$this->prefix}users
					WHERE " . self::ACCOUNTS . '
				)');

		$row = $this->tables->fetch_row("SELECT MAX(user_id) AS last_id
			FROM {$this->fresh}users");

		return (int) $row['last_id'];
	}

	/**
	 * Copy the next accounts. Doing it again after an interruption gives the same result.
	 *
	 * @param int $last		Former id of the last account copied
	 * @param int $offset	Number added to the former ids
	 * @return array		Former id of the last account, number of accounts copied: 0 once all of them are
	 */
	public function copy($last, $offset)
	{
		$last = (int) $last;
		$offset = (int) $offset;

		foreach (array('users', 'user_group', 'user_notifications') as $table)
		{
			$this->tables->query("DELETE FROM {$this->fresh}$table
				WHERE user_id > " . ($last + $offset));
		}

		$accounts = $this->tables->fetch_rows('SELECT ' . implode(', ', array_merge(builder::ACCOUNT, self::COLUMNS, self::MEMBER_COLUMNS)) . "
			FROM {$this->prefix}users
			WHERE " . self::ACCOUNTS . "
				AND user_id NOT IN ({$this->get_left_out()})
				AND user_id > $last
			ORDER BY user_id
			LIMIT " . self::BATCH);

		if (!$accounts)
		{
			return array($last, 0);
		}

		$end = (int) $accounts[count($accounts) - 1]['user_id'];
		$special = $this->get_special_members($last, $end);
		$groups = $this->get_groups($this->fresh);
		$defaults = $this->get_defaults();
		$users = $memberships = $notifications = array();

		foreach ($accounts as $account)
		{
			$former_id = (int) $account['user_id'];
			$user_id = $former_id + $offset;
			$is_new = isset($special['NEWLY_REGISTERED'][$former_id]);
			$group_id = $groups[isset($special['REGISTERED_COPPA'][$former_id]) ? 'REGISTERED_COPPA' : 'REGISTERED'];

			$users[] = array_merge($defaults, $account, $this->get_status($account), array(
				'user_id'			=> $user_id,
				'group_id'			=> $group_id,
				'user_new'			=> (int) $is_new,
				'user_form_salt'	=> bin2hex(random_bytes(8)),
			));
			$memberships[] = array('group_id' => $group_id, 'user_id' => $user_id, 'group_leader' => 0, 'user_pending' => 0);

			if ($is_new)
			{
				$memberships[] = array('group_id' => $groups['NEWLY_REGISTERED'], 'user_id' => $user_id, 'group_leader' => 0, 'user_pending' => 0);
			}

			foreach (self::NOTIFICATIONS as $type)
			{
				$notifications[] = array('item_type' => $type, 'item_id' => 0, 'user_id' => $user_id, 'method' => 'notification.method.email', 'notify' => 1);
			}
		}

		$this->tables->insert($this->fresh . 'users', $users);
		$this->tables->insert($this->fresh . 'user_group', $memberships);
		$this->tables->insert($this->fresh . 'user_notifications', $notifications);

		return array($end, count($accounts));
	}

	/**
	 * Keep the bans and the dates, count the members, then make sure that no account is missing.
	 *
	 * @param int $offset	Number added to the former ids
	 * @return void
	 * @throws step_failed
	 */
	public function finish($offset)
	{
		$this->keep_bans((int) $offset);

		$founder = $this->tables->fetch_row('SELECT ' . implode(', ', self::COLUMNS) . "
			FROM {$this->prefix}users
			WHERE user_id = {$this->founder}");
		$this->tables->update($this->fresh . 'users', $founder, 'user_id = ' . builder::FOUNDER_ID);

		$start = $this->tables->fetch_row("SELECT config_value
			FROM {$this->prefix}config
			WHERE config_name = 'board_startdate'");
		$total = $this->tables->fetch_row("SELECT COUNT(*) AS total
			FROM {$this->fresh}users
			WHERE user_type IN (" . self::NORMAL . ', ' . builder::FOUNDER_TYPE . ')');
		$newest = $this->tables->fetch_row("SELECT user_id, username, user_colour
			FROM {$this->fresh}users
			WHERE user_type IN (" . self::NORMAL . ', ' . builder::FOUNDER_TYPE . ')
			ORDER BY user_id DESC
			LIMIT 1');

		$settings = array(
			'board_startdate'		=> $start['config_value'],
			'num_users'				=> $total['total'],
			'newest_user_id'		=> $newest['user_id'],
			'newest_username'		=> $newest['username'],
			'newest_user_colour'	=> $newest['user_colour'],
		);

		foreach ($settings as $name => $value)
		{
			$this->tables->update($this->fresh . 'config', array('config_value' => $value), "config_name = '$name'");
		}

		if ($this->count_accounts($this->fresh, builder::FOUNDER_ID) !== $this->count())
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_BUILD', 'users');
		}
	}

	/**
	 * Bans still running: those of the accounts copied, of e-mail addresses and of IP addresses.
	 *
	 * @param int $offset
	 * @return void
	 */
	protected function keep_bans($offset)
	{
		$columns = 'ban_ip, ban_email, ban_start, ban_end, ban_exclude, ban_reason, ban_give_reason';

		$this->tables->query("DELETE FROM {$this->fresh}banlist");
		$this->tables->query("INSERT INTO {$this->fresh}banlist (ban_userid, $columns)
			SELECT IF(b.ban_userid = 0, 0, b.ban_userid + $offset), $columns
			FROM {$this->prefix}banlist b
			LEFT JOIN {$this->fresh}users u ON u.user_id = b.ban_userid + $offset
			WHERE (b.ban_end = 0 OR b.ban_end > " . time() . ')
				AND (b.ban_userid = 0 OR u.user_id IS NOT NULL)
			ORDER BY b.ban_id');
	}

	/**
	 * Type of a copied account: a member, active or not. The former founders are members like the others.
	 *
	 * @param array $account
	 * @return array
	 */
	protected function get_status(array $account)
	{
		if ((int) $account['user_type'] !== self::INACTIVE)
		{
			return array('user_type' => self::NORMAL, 'user_inactive_reason' => 0, 'user_inactive_time' => 0);
		}

		// Without a key, anyone could activate the account. With a new one, its owner can ask for another e-mail.
		return array('user_actkey' => (int) $account['user_inactive_reason'] === self::INACTIVE_MANUAL ? '' : bin2hex(random_bytes(16)));
	}

	/**
	 * Values given by phpBB to a new account.
	 *
	 * @return array
	 */
	protected function get_defaults()
	{
		$config = array();
		$rows = $this->tables->fetch_rows("SELECT config_name, config_value
			FROM {$this->fresh}config
			WHERE config_name IN ('board_timezone', 'default_dateformat', 'default_lang', 'default_style')");

		foreach ($rows as $row)
		{
			$config[$row['config_name']] = $row['config_value'];
		}

		return array(
			'user_permissions'	=> '',
			'user_sig'			=> '',
			'user_actkey'		=> '',
			'user_timezone'		=> $config['board_timezone'],
			'user_dateformat'	=> $config['default_dateformat'],
			'user_lang'			=> $config['default_lang'],
			'user_style'		=> (int) $config['default_style'],
			'user_lastmark'		=> time(),
		);
	}

	/**
	 * Members of the groups of phpBB that restrict an account: children (COPPA) and newly registered members.
	 *
	 * @param int $after	Former id
	 * @param int $end		Former id
	 * @return array		Name of the group => array(former id => true)
	 */
	protected function get_special_members($after, $end)
	{
		$groups = $this->get_groups($this->prefix);
		$members = array();

		foreach (array('NEWLY_REGISTERED', 'REGISTERED_COPPA') as $name)
		{
			$rows = !isset($groups[$name]) ? array() : $this->tables->fetch_rows("SELECT user_id
				FROM {$this->prefix}user_group
				WHERE group_id = {$groups[$name]}
					AND user_id > $after
					AND user_id <= $end");
			$members[$name] = array_fill_keys(array_map('intval', array_column($rows, 'user_id')), true);
		}

		return $members;
	}

	/**
	 * Groups of phpBB (GROUP_SPECIAL).
	 *
	 * @param string $prefix	Prefix of the tables
	 * @return array			Name => id
	 */
	protected function get_groups($prefix)
	{
		$rows = $this->tables->fetch_rows("SELECT group_id, group_name
			FROM {$prefix}groups
			WHERE group_type = 3");

		return array_map('intval', array_column($rows, 'group_id', 'group_name'));
	}

	/**
	 * Ids of the former accounts that are not copied: the founder, kept apart, and the assistant.
	 *
	 * @return string	List for a query
	 */
	protected function get_left_out()
	{
		$row = $this->tables->fetch_row("SELECT config_value
			FROM {$this->prefix}config
			WHERE config_name = '" . self::ASSISTANT . "'");

		return $this->founder . ', ' . ($row ? (int) $row['config_value'] : 0);
	}

	/**
	 * Number of real accounts, some of them left out.
	 *
	 * @param string $prefix	Prefix of the tables
	 * @param string $left_out	Ids of the accounts left out
	 * @return int
	 */
	protected function count_accounts($prefix, $left_out)
	{
		$row = $this->tables->fetch_row("SELECT COUNT(*) AS total
			FROM {$prefix}users
			WHERE " . self::ACCOUNTS . '
				AND user_id NOT IN (' . $left_out . ')');

		return (int) $row['total'];
	}
}
