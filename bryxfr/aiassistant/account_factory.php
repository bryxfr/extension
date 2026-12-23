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
 * Creates and deletes the account of the assistant, with its rank. Also used by the migrations, which run before phpBB
 * knows the services of the extension.
 */
class account_factory
{
	/** Names tried when the first one is taken */
	const MAX_NAMES = 50;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, $root_path, $php_ext)
	{
		$this->config = $config;
		$this->db = $db;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;

		if (!function_exists('user_add'))
		{
			include($root_path . 'includes/functions_user.' . $php_ext);
		}
	}

	/**
	 * Creates the account: no password and no e-mail address, so that nobody can log in to it or ask for a new password.
	 *
	 * @return int Id of the account, 0 when phpBB refused it
	 */
	public function create()
	{
		$lang = $this->texts();
		$name = $this->free_name($lang['BRYXFR_AIASSISTANT_ACCOUNT_NAME']);

		// phpBB shows the latest member on the index: the assistant is not one.
		$newest = array();
		foreach (array('newest_user_id', 'newest_username', 'newest_user_colour') as $setting)
		{
			$newest[$setting] = $this->config[$setting];
		}

		$user_id = (int) user_add(array(
			'username'				=> $name,
			'user_password'			=> '',
			'user_email'			=> '',
			'group_id'				=> $this->group_id('REGISTERED'),
			'user_type'				=> USER_NORMAL,
			'user_rank'				=> $this->create_rank($lang['BRYXFR_AIASSISTANT_ACCOUNT_RANK']),
			'user_allow_pm'			=> 0,
			'user_allow_viewemail'	=> 0,
			'user_allow_massemail'	=> 0,
			'user_notify_pm'		=> 0,
		), false, array());

		foreach ($newest as $setting => $value)
		{
			$this->config->set($setting, $value, false);
		}

		$this->config->set(settings::PREFIX . 'user_id', $user_id);

		return $user_id;
	}

	/**
	 * Deletes the account and its rank. Its messages stay, under its name.
	 *
	 * @return void
	 */
	public function delete()
	{
		$user_id = (int) $this->config[settings::PREFIX . 'user_id'];
		$rank_id = (int) $this->config[settings::PREFIX . 'rank_id'];

		if ($user_id)
		{
			user_delete('retain', array($user_id));
			$this->config->set(settings::PREFIX . 'user_id', 0);
		}

		if ($rank_id)
		{
			// An administrator may have given the rank to a member.
			$sql = 'UPDATE ' . USERS_TABLE . '
				SET user_rank = 0
				WHERE user_rank = ' . (int) $rank_id;
			$this->db->sql_query($sql);

			$this->delete_rank_image($rank_id);

			$sql = 'DELETE FROM ' . RANKS_TABLE . '
				WHERE rank_id = ' . (int) $rank_id;
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Deletes the image sent for the rank, if there is one.
	 *
	 * @param int $rank_id
	 * @return void
	 */
	protected function delete_rank_image($rank_id)
	{
		$sql = 'SELECT rank_image
			FROM ' . RANKS_TABLE . '
			WHERE rank_id = ' . (int) $rank_id;
		$result = $this->db->sql_query($sql);
		$image = (string) $this->db->sql_fetchfield('rank_image');
		$this->db->sql_freeresult($result);

		$path = $this->root_path . trim($this->config['ranks_path'], '/') . '/' . $image;

		if (preg_match(pictures::RANK_PATTERN, $image) && is_file($path))
		{
			@unlink($path);
		}
	}

	/**
	 * Special rank that says what the account is. The one of a former account is used again.
	 *
	 * @param string $title
	 * @return int
	 */
	protected function create_rank($title)
	{
		$rank_id = (int) $this->config[settings::PREFIX . 'rank_id'];

		$sql = 'SELECT rank_id
			FROM ' . RANKS_TABLE . '
			WHERE rank_id = ' . (int) $rank_id;
		$result = $this->db->sql_query($sql);
		$exists = (bool) $this->db->sql_fetchfield('rank_id');
		$this->db->sql_freeresult($result);

		if (!$exists)
		{
			$sql = 'INSERT INTO ' . RANKS_TABLE . ' ' . $this->db->sql_build_array('INSERT', array(
				'rank_title'	=> $title,
				'rank_min'		=> 0,
				'rank_special'	=> 1,
				'rank_image'	=> '',
			));
			$this->db->sql_query($sql);
			$rank_id = (int) $this->db->sql_nextid();
			$this->config->set(settings::PREFIX . 'rank_id', $rank_id);
		}

		return $rank_id;
	}

	/**
	 * First name nobody uses.
	 *
	 * @param string $name
	 * @return string
	 */
	protected function free_name($name)
	{
		for ($number = 1; $number <= self::MAX_NAMES; $number++)
		{
			$candidate = $number === 1 ? $name : $name . ' ' . $number;

			$sql = 'SELECT user_id
				FROM ' . USERS_TABLE . "
				WHERE username_clean = '" . $this->db->sql_escape(utf8_clean_string($candidate)) . "'";
			$result = $this->db->sql_query($sql);
			$taken = (bool) $this->db->sql_fetchfield('user_id');
			$this->db->sql_freeresult($result);

			if (!$taken)
			{
				break;
			}
		}

		return $candidate;
	}

	/**
	 * Id of a group of phpBB.
	 *
	 * @param string $name
	 * @return int
	 */
	protected function group_id($name)
	{
		$sql = 'SELECT group_id
			FROM ' . GROUPS_TABLE . "
			WHERE group_name = '" . $this->db->sql_escape($name) . "'
				AND group_type = " . GROUP_SPECIAL;
		$result = $this->db->sql_query($sql);
		$group_id = (int) $this->db->sql_fetchfield('group_id');
		$this->db->sql_freeresult($result);

		return $group_id;
	}

	/**
	 * Name and rank of the account, in the default language of the board when the extension has it.
	 *
	 * @return array
	 */
	protected function texts()
	{
		$path = $this->root_path . 'ext/bryxfr/aiassistant/language/';
		$file = $path . basename($this->config['default_lang']) . '/account.' . $this->php_ext;

		if (!file_exists($file))
		{
			$file = $path . 'en/account.' . $this->php_ext;
		}

		$lang = array();
		include($file);

		return $lang;
	}
}
