<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\images;

/**
 * The hosted images: their files under files/bryxfr_posttoolkit/ and their rows in the images table.
 */
class library
{
	/** @var string Folder of the files, from the board root */
	const DIR = 'files/bryxfr_posttoolkit/';

	/** @var array Content type of each kept format */
	const TYPES = array(
		'jpg'	=> 'image/jpeg',
		'png'	=> 'image/png',
		'gif'	=> 'image/gif',
		'webp'	=> 'image/webp',
	);

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $table;

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param string							$root_path
	 * @param string							$table_prefix
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db, $root_path, $table_prefix)
	{
		$this->db = $db;
		$this->root_path = $root_path;
		$this->table = $table_prefix . 'bryxfr_posttoolkit_images';
	}

	/**
	 * File of an image. Files are spread in folders named after the first two characters of their key.
	 *
	 * @param string $key
	 * @param string $ext
	 * @return string
	 */
	public function path($key, $ext)
	{
		return $this->root_path . self::DIR . substr($key, 0, 2) . '/' . $key . '.' . $ext;
	}

	/**
	 * Public address of an image. It always goes through app.php, so that it keeps working whatever the URL
	 * rewriting setting of the board.
	 *
	 * @param array $row
	 * @return string
	 */
	public static function url(array $row)
	{
		return generate_board_url() . '/app.php/imagehost/' . $row['image_key'] . '.' . $row['image_ext'];
	}

	/**
	 * Writes a new image and records it.
	 *
	 * @param array	$image		data, ext, width, height
	 * @param int	$user_id
	 * @return array|null The new row, or null when the file could not be written
	 */
	public function store(array $image, $user_id)
	{
		$key = bin2hex(random_bytes(16));
		$file = $this->path($key, $image['ext']);
		$folder = dirname($file);

		if (!is_dir($folder))
		{
			if (!@mkdir($folder, 0755, true))
			{
				return null;
			}
			@file_put_contents($folder . '/index.htm', '');
		}

		if (@file_put_contents($file, $image['data'], LOCK_EX) !== strlen($image['data']))
		{
			@unlink($file);
			return null;
		}

		$row = array(
			'user_id'		=> (int) $user_id,
			'image_key'		=> $key,
			'image_ext'		=> $image['ext'],
			'image_width'	=> (int) $image['width'],
			'image_height'	=> (int) $image['height'],
			'image_size'	=> strlen($image['data']),
			'image_time'	=> time(),
		);

		$this->db->sql_query('INSERT INTO ' . $this->table . ' ' . $this->db->sql_build_array('INSERT', $row));
		$row['image_id'] = (int) $this->db->sql_nextid();

		return $row;
	}

	/**
	 * Images of a member, newest first.
	 *
	 * @param int $user_id
	 * @param int $start
	 * @param int $limit
	 * @return array
	 */
	public function of_user($user_id, $start, $limit)
	{
		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE user_id = ' . (int) $user_id . '
			ORDER BY image_id DESC';
		$result = $this->db->sql_query_limit($sql, $limit, $start);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Latest images of all members, or of one member, with the name of their author.
	 *
	 * @param int $start
	 * @param int $limit
	 * @param int $user_id	0 for every member
	 * @return array
	 */
	public function latest($start, $limit, $user_id = 0)
	{
		$sql = 'SELECT i.*, u.username, u.user_colour
			FROM ' . $this->table . ' i
			LEFT JOIN ' . USERS_TABLE . ' u
				ON u.user_id = i.user_id
			' . ($user_id ? 'WHERE i.user_id = ' . (int) $user_id : '') . '
			ORDER BY i.image_id DESC';
		$result = $this->db->sql_query_limit($sql, $limit, $start);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Number of images and bytes used, by one member or by the whole board.
	 *
	 * @param int $user_id 0 for the whole board
	 * @return array count, bytes
	 */
	public function usage($user_id = 0)
	{
		$sql = 'SELECT COUNT(image_id) AS images, SUM(image_size) AS bytes
			FROM ' . $this->table .
			($user_id ? ' WHERE user_id = ' . (int) $user_id : '');
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return array(
			'count'	=> (int) $row['images'],
			'bytes'	=> (int) $row['bytes'],
		);
	}

	/**
	 * Images sent by a member since a time, to limit the sending per day.
	 *
	 * @param int $user_id
	 * @param int $time
	 * @return int
	 */
	public function sent_since($user_id, $time)
	{
		$sql = 'SELECT COUNT(image_id) AS images
			FROM ' . $this->table . '
			WHERE user_id = ' . (int) $user_id . '
				AND image_time > ' . (int) $time;
		$result = $this->db->sql_query($sql);
		$count = (int) $this->db->sql_fetchfield('images');
		$this->db->sql_freeresult($result);

		return $count;
	}

	/**
	 * Image found from its public address.
	 *
	 * @param string $address Address or path of the image, ending with {key}.{ext}
	 * @return array|null
	 */
	public function from_address($address)
	{
		if (!preg_match('#/imagehost/([a-f0-9]{32})\.(jpg|png|gif|webp)(?:[?\#].*)?\z#', trim($address), $match))
		{
			return null;
		}

		$sql = 'SELECT *
			FROM ' . $this->table . "
			WHERE image_key = '" . $this->db->sql_escape($match[1]) . "'
				AND image_ext = '" . $this->db->sql_escape($match[2]) . "'";
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: null;
	}

	/**
	 * Images by ID, kept to those of one member when a member is given.
	 *
	 * @param array	$image_ids
	 * @param int	$user_id	0 for any member
	 * @return array
	 */
	public function get(array $image_ids, $user_id = 0)
	{
		if (!$image_ids)
		{
			return array();
		}

		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('image_id', array_map('intval', $image_ids)) .
			($user_id ? ' AND user_id = ' . (int) $user_id : '');
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/**
	 * Deletes images, files and rows.
	 *
	 * @param array $rows
	 * @return int Images deleted
	 */
	public function delete(array $rows)
	{
		$ids = array();
		foreach ($rows as $row)
		{
			@unlink($this->path($row['image_key'], $row['image_ext']));
			$ids[] = (int) $row['image_id'];
		}

		if ($ids)
		{
			$this->db->sql_query('DELETE FROM ' . $this->table . ' WHERE ' . $this->db->sql_in_set('image_id', $ids));
		}

		return count($ids);
	}

	/**
	 * Deleted members: their images go with their posts, or stay as guest images when the posts are kept.
	 *
	 * @param array	$user_ids
	 * @param bool	$remove	Whether the posts of the members were deleted too
	 * @return void
	 */
	public function forget_users(array $user_ids, $remove)
	{
		$user_ids = array_map('intval', $user_ids);
		if (!$user_ids)
		{
			return;
		}

		if (!$remove)
		{
			$sql = 'UPDATE ' . $this->table . '
				SET user_id = ' . ANONYMOUS . '
				WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
			$this->db->sql_query($sql);
			return;
		}

		$sql = 'SELECT *
			FROM ' . $this->table . '
			WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		$this->delete($rows);
	}
}
