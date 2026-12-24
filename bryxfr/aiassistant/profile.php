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
 * What the members see of the account of the assistant: name, colour, rank, avatar and signature.
 */
class profile
{
	/** Longest title of the rank, in characters */
	const MAX_RANK = 100;

	/** Characters that the column of this title holds */
	const RANK_COLUMN = 255;

	/** @var account */
	protected $account;

	/** @var pictures */
	protected $pictures;

	/** @var \phpbb\avatar\manager */
	protected $avatars;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param account								$account
	 * @param pictures								$pictures
	 * @param \phpbb\avatar\manager					$avatars
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\user							$user
	 * @param string								$root_path
	 * @param string								$php_ext
	 */
	public function __construct(account $account, pictures $pictures, \phpbb\avatar\manager $avatars, \phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->account = $account;
		$this->pictures = $pictures;
		$this->avatars = $avatars;
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
		$this->user = $user;

		if (!function_exists('user_update_name'))
		{
			include($root_path . 'includes/functions_user.' . $php_ext);
		}
	}

	/**
	 * Why phpBB refuses a name, with the rules of the board for the names of the members.
	 *
	 * @param string $name Escaped
	 * @return string Language key of the ucp file, empty when the name is accepted
	 */
	public function name_problem($name)
	{
		if ($name === $this->account->name())
		{
			return '';
		}

		$problem = validate_string($name, false, (int) $this->config['min_name_chars'], (int) $this->config['max_name_chars']);

		if (!$problem)
		{
			$problem = validate_username($name, $this->account->name(), true);
		}

		return $problem ? $problem . '_USERNAME' : '';
	}

	/**
	 * Renames the account, also in its former messages.
	 *
	 * @param string $name Escaped
	 * @return void
	 */
	public function rename($name)
	{
		$former_name = $this->account->name();

		if ($name !== $former_name)
		{
			$this->update(array(
				'username'			=> $name,
				'username_clean'	=> utf8_clean_string($name),
			));
			user_update_name($former_name, $name);
		}
	}

	/**
	 * Colour of the default group of the account.
	 *
	 * @return string Six hexadecimal digits, empty when the group has none
	 */
	public function group_colour()
	{
		$sql = 'SELECT group_colour
			FROM ' . GROUPS_TABLE . '
			WHERE group_id = ' . (int) $this->account->row()['group_id'];
		$result = $this->db->sql_query($sql);
		$colour = (string) $this->db->sql_fetchfield('group_colour');
		$this->db->sql_freeresult($result);

		return $colour;
	}

	/**
	 * Changes the colour of the name, also in the lists of forums and topics.
	 *
	 * @param string $colour Six hexadecimal digits, empty for none
	 * @return void
	 */
	public function set_colour($colour)
	{
		$row = $this->account->row();

		if ($colour !== $row['user_colour'])
		{
			group_set_user_default((int) $row['group_id'], array((int) $row['user_id']), array('group_colour' => $colour));
		}
	}

	/**
	 * Special rank of the account.
	 *
	 * @return array rank_title (escaped) and rank_image, empty without rank
	 */
	public function rank()
	{
		$rank = $this->special_rank((int) $this->account->row()['user_rank']);

		return $rank ? $rank : array('rank_title' => '', 'rank_image' => '');
	}

	/**
	 * Changes the rank of the assistant. The other ranks of the board stay as they are, even when the account had one of them.
	 *
	 * @param string $title Escaped
	 * @param string $image Name of its file
	 * @return void
	 */
	public function set_rank($title, $image)
	{
		$current = $this->rank();
		$title = utf8_encode_ucr($title);

		if ($title === $current['rank_title'] && $image === $current['rank_image'])
		{
			return;
		}

		$rank_id = 0;

		if ($title !== '' || $image !== '')
		{
			$rank_id = $this->save_rank(array(
				'rank_title'	=> $title,
				'rank_min'		=> 0,
				'rank_special'	=> 1,
				'rank_image'	=> $image,
			));
		}

		$this->update(array('user_rank' => $rank_id));

		if ($image !== $current['rank_image'] && $this->pictures->delete_rank($current['rank_image']))
		{
			// No rank keeps an image that no longer exists.
			$sql = 'UPDATE ' . RANKS_TABLE . "
				SET rank_image = ''
				WHERE rank_image = '" . $this->db->sql_escape($current['rank_image']) . "'";
			$this->db->sql_query($sql);
		}

		$this->cache->destroy('_ranks');
	}

	/**
	 * Signature as it is written, with its BBCodes.
	 *
	 * @return string Escaped
	 */
	public function signature()
	{
		$row = $this->account->row();

		return generate_text_for_edit($row['user_sig'], $row['user_sig_bbcode_uid'], OPTION_FLAG_BBCODE | OPTION_FLAG_SMILIES | OPTION_FLAG_LINKS)['text'];
	}

	/**
	 * Checks a signature with the rules of the board for those of the members.
	 *
	 * @param string	$text	Escaped
	 * @param string[]	$errors	Messages, in the language of the user
	 * @return array Its columns in the table of the members
	 */
	public function parse_signature($text, array &$errors)
	{
		$uid = $bitfield = $flags = '';
		$problems = $text === '' ? array() : generate_text_for_storage(
			$text,
			$uid,
			$bitfield,
			$flags,
			(bool) $this->config['allow_sig_bbcode'],
			(bool) $this->config['allow_sig_links'],
			(bool) $this->config['allow_sig_smilies'],
			(bool) $this->config['allow_sig_img'],
			false,
			true,
			(bool) $this->config['allow_sig_links'],
			'sig'
		);
		$errors = array_merge($errors, array_map(array($this->user, 'lang'), $problems));

		return array(
			'user_sig'					=> $text,
			'user_sig_bbcode_uid'		=> $uid,
			'user_sig_bbcode_bitfield'	=> $bitfield,
		);
	}

	/**
	 * Whether the board shows the avatars that are sent as files.
	 *
	 * @return bool
	 */
	public function shows_avatars()
	{
		return $this->config['allow_avatar'] && $this->avatars->get_driver('avatar.driver.upload') !== null;
	}

	/**
	 * Replaces the avatar.
	 *
	 * @param array $columns Its columns in the table of the members
	 * @return void
	 */
	public function set_avatar(array $columns)
	{
		$row = $this->account->row();
		$extension = pathinfo($row['user_avatar'], PATHINFO_EXTENSION);

		// phpBB names the file after the member: only a new extension leaves the former one behind.
		if ($extension !== '' && $extension !== pathinfo($columns['user_avatar'], PATHINFO_EXTENSION))
		{
			$this->delete_avatar();
		}

		$this->update($columns);
	}

	/**
	 * Deletes the avatar.
	 *
	 * @return void
	 */
	public function delete_avatar()
	{
		$row = $this->account->row();

		if ($row['user_avatar'] !== '')
		{
			$this->avatars->handle_avatar_delete($this->db, $this->user, \phpbb\avatar\manager::clean_row($row, 'user'), USERS_TABLE, 'user_');
		}
	}

	/**
	 * Changes columns of the account.
	 *
	 * @param array $columns
	 * @return void
	 */
	public function update(array $columns)
	{
		$sql = 'UPDATE ' . USERS_TABLE . '
			SET ' . $this->db->sql_build_array('UPDATE', $columns) . '
			WHERE user_id = ' . (int) $this->account->id();
		$this->db->sql_query($sql);
	}

	/**
	 * Saves the rank of the extension, created again when an administrator has deleted it.
	 *
	 * @param array $rank
	 * @return int Its id
	 */
	protected function save_rank(array $rank)
	{
		$rank_id = (int) $this->config[settings::PREFIX . 'rank_id'];

		if ($this->special_rank($rank_id))
		{
			$sql = 'UPDATE ' . RANKS_TABLE . '
				SET ' . $this->db->sql_build_array('UPDATE', $rank) . '
				WHERE rank_id = ' . (int) $rank_id;
			$this->db->sql_query($sql);

			return $rank_id;
		}

		$sql = 'INSERT INTO ' . RANKS_TABLE . ' ' . $this->db->sql_build_array('INSERT', $rank);
		$this->db->sql_query($sql);
		$rank_id = (int) $this->db->sql_nextid();
		$this->config->set(settings::PREFIX . 'rank_id', $rank_id);

		return $rank_id;
	}

	/**
	 * Row of a special rank.
	 *
	 * @param int $rank_id
	 * @return array|null
	 */
	protected function special_rank($rank_id)
	{
		$sql = 'SELECT rank_title, rank_image
			FROM ' . RANKS_TABLE . '
			WHERE rank_id = ' . (int) $rank_id . '
				AND rank_special = 1';
		$result = $this->db->sql_query($sql);
		$rank = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $rank ? $rank : null;
	}
}
