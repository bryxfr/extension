<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\nightmode;

/**
 * Appearance chosen by the user: stored in the user row for members, in a cookie for guests, the board default
 * otherwise.
 */
class preference
{
	/** No choice made: the board default applies. */
	public const DEFAULT = 0;

	/** Light appearance. */
	public const LIGHT = 1;

	/** Dark appearance. */
	public const DARK = 2;

	/** Appearance of the device (prefers-color-scheme). */
	public const AUTO = 3;

	/** Names of the appearances, as used in routes and templates. */
	public const NAMES = array(
		self::LIGHT	=> 'light',
		self::DARK	=> 'dark',
		self::AUTO	=> 'auto',
	);

	/** Name of the guest cookie, after the cookie prefix of the board. */
	public const COOKIE = 'bryxfr_nightmode';

	/** Lifetime of the guest cookie, in seconds (one year). */
	public const COOKIE_TTL = 31536000;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\user						$user
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\request\request_interface $request, \phpbb\user $user)
	{
		$this->config = $config;
		$this->db = $db;
		$this->request = $request;
		$this->user = $user;
	}

	/**
	 * Whether the current user keeps the choice in the user row.
	 *
	 * @return bool
	 */
	public function is_member()
	{
		return $this->user->data['user_id'] != ANONYMOUS && empty($this->user->data['is_bot']);
	}

	/**
	 * Whether the current user may choose an appearance (bots may not).
	 *
	 * @return bool
	 */
	public function can_choose()
	{
		return empty($this->user->data['is_bot']);
	}

	/**
	 * Appearance chosen by the current user, without the board default.
	 *
	 * @return int One of the constants, DEFAULT when no choice was made
	 */
	public function chosen()
	{
		if ($this->is_member())
		{
			$mode = (int) $this->user->data['user_bryxfr_nightmode'];
		}
		else
		{
			$mode = $this->request->variable($this->config['cookie_name'] . '_' . self::COOKIE, 0, false, \phpbb\request\request_interface::COOKIE);
		}

		return isset(self::NAMES[$mode]) ? $mode : self::DEFAULT;
	}

	/**
	 * Appearance of the board for the current user.
	 *
	 * @return int LIGHT, DARK or AUTO
	 */
	public function current()
	{
		$mode = $this->chosen();

		return $mode !== self::DEFAULT ? $mode : $this->board_default();
	}

	/**
	 * Default appearance of the board.
	 *
	 * @return int LIGHT, DARK or AUTO
	 */
	public function board_default()
	{
		$mode = (int) $this->config['bryxfr_nightmode_default'];

		return isset(self::NAMES[$mode]) ? $mode : self::LIGHT;
	}

	/**
	 * Keeps the appearance chosen by the current user.
	 *
	 * @param int $mode LIGHT, DARK or AUTO
	 * @return void
	 */
	public function save($mode)
	{
		if (!isset(self::NAMES[$mode]) || !$this->can_choose())
		{
			return;
		}

		if ($this->is_member())
		{
			$sql = 'UPDATE ' . USERS_TABLE . '
				SET user_bryxfr_nightmode = ' . (int) $mode . '
				WHERE user_id = ' . (int) $this->user->data['user_id'];
			$this->db->sql_query($sql);

			$this->user->data['user_bryxfr_nightmode'] = $mode;
			return;
		}

		$this->user->set_cookie(self::COOKIE, (string) $mode, time() + self::COOKIE_TTL);
	}
}
