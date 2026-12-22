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

use phpbb\request\request_interface;

/**
 * Appearance of the board for the current user: day, night, or the one of the device.
 *
 * Members keep their choice in their account. The device keeps it too, in a cookie written by the script of the
 * switch: it is the choice of the guests, and the one a member starts with.
 */
class preference
{
	/** No choice made */
	const NONE = 0;

	/** Day mode */
	const LIGHT = 1;

	/** Night mode */
	const DARK = 2;

	/** Light or dark setting of the device */
	const AUTO = 3;

	/** Names of the appearances, in the cookie, the script and the language keys */
	const NAMES = array(
		self::LIGHT	=> 'light',
		self::DARK	=> 'dark',
		self::AUTO	=> 'auto',
	);

	/** Setting of the default appearance of the board */
	const CONFIG_DEFAULT = 'bryxfr_nightmode_default';

	/** Name of the cookie, after the prefix of the cookies of the board */
	const COOKIE = '_bryxfr_nightmode';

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
	 * Options of a list of the appearances.
	 *
	 * @param \phpbb\language\language	$language
	 * @param int						$selected
	 * @return string
	 */
	public static function options(\phpbb\language\language $language, $selected)
	{
		$options = '';

		foreach (self::NAMES as $mode => $name)
		{
			$attribute = $mode === $selected ? ' selected="selected"' : '';
			$options .= '<option value="' . $mode . '"' . $attribute . '>' . $language->lang('BRYXFR_NIGHTMODE_' . strtoupper($name)) . '</option>';
		}

		return $options;
	}

	/**
	 * Whether the current user has an account to keep the choice in.
	 *
	 * @return bool
	 */
	public function is_member()
	{
		return $this->user->data['user_id'] != ANONYMOUS && empty($this->user->data['is_bot']);
	}

	/**
	 * Appearance shown to the current user: own choice, choice of the device, or default of the board.
	 *
	 * @return int LIGHT, DARK or AUTO
	 */
	public function current()
	{
		$default = (int) $this->config[self::CONFIG_DEFAULT];

		return $this->member_choice() ?: ($this->device_choice() ?: (isset(self::NAMES[$default]) ? $default : self::AUTO));
	}

	/**
	 * Appearance kept in the account of the member.
	 *
	 * @return int NONE for a guest or without a choice
	 */
	public function member_choice()
	{
		$mode = $this->is_member() ? (int) $this->user->data['user_bryxfr_nightmode'] : self::NONE;

		return isset(self::NAMES[$mode]) ? $mode : self::NONE;
	}

	/**
	 * Appearance kept by the device.
	 *
	 * @return int LIGHT, DARK or NONE
	 */
	public function device_choice()
	{
		$name = $this->request->variable($this->config['cookie_name'] . self::COOKIE, '', false, request_interface::COOKIE);

		return self::mode($name);
	}

	/**
	 * Appearance that a switch between day and night can choose.
	 *
	 * @param string $name
	 * @return int LIGHT, DARK or NONE
	 */
	public static function mode($name)
	{
		return (int) array_search($name, array(self::LIGHT => 'light', self::DARK => 'dark'), true);
	}

	/**
	 * Keeps the choice of the device in the account of a member who has not made one yet: it then follows them on
	 * their other devices.
	 *
	 * @return void
	 */
	public function adopt()
	{
		if ($this->is_member() && !$this->member_choice() && $this->device_choice())
		{
			$this->save($this->device_choice());
		}
	}

	/**
	 * Keeps the choice of the current member.
	 *
	 * @param int $mode LIGHT, DARK or AUTO
	 * @return void
	 */
	public function save($mode)
	{
		$sql = 'UPDATE ' . USERS_TABLE . '
			SET user_bryxfr_nightmode = ' . (int) $mode . '
			WHERE user_id = ' . (int) $this->user->data['user_id'];
		$this->db->sql_query($sql);

		$this->user->data['user_bryxfr_nightmode'] = (int) $mode;
	}

	/**
	 * Cookie of the device, with the cookie settings of the board, for the script of the switch.
	 *
	 * @return array
	 */
	public function cookie()
	{
		$domain = $this->config['cookie_domain'];

		return array(
			'name'		=> $this->config['cookie_name'] . self::COOKIE,
			'path'		=> $this->config['cookie_path'] ?: '/',
			// Browsers refuse a cookie with one of these domains
			'domain'	=> $domain === 'localhost' || filter_var($domain, FILTER_VALIDATE_IP) ? '' : $domain,
			'secure'	=> $this->request->is_secure(),
		);
	}
}
