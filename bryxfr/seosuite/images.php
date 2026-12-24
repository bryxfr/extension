<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite;

/**
 * Images of the board, the share image and the favicon, sent by administrators and kept under random names in
 * files/bryxfr_seosuite/, outside the folder of the extension, so that updating it never touches them.
 */
class images
{
	/** @var string Folder of the files, from the board root */
	const FOLDER = 'files/bryxfr_seosuite/';

	/** @var array Limits of each image, named after the end of its setting; the sides are in pixels */
	const KINDS = array(
		'image'		=> array(
			'prefix'		=> 'img-',
			'extensions'	=> array('png', 'jpg', 'jpeg', 'gif', 'webp'),
			'max_bytes'		=> 2097152,
			'min_side'		=> 1,
			'max_side'		=> 4000,
			'square'		=> false,
		),
		'favicon'	=> array(
			'prefix'		=> 'icon-',
			'extensions'	=> array('ico', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'),
			'max_bytes'		=> 524288,
			'min_side'		=> 16,
			'max_side'		=> 1024,
			'square'		=> true,
		),
	);

	/** @var array Content type of each extension */
	const TYPES = array(
		'ico'	=> 'image/x-icon',
		'png'	=> 'image/png',
		'jpg'	=> 'image/jpeg',
		'jpeg'	=> 'image/jpeg',
		'gif'	=> 'image/gif',
		'webp'	=> 'image/webp',
		'svg'	=> 'image/svg+xml',
	);

	/** @var string Names of the files */
	const PATTERN = '#^(?:img|icon)-[a-f0-9]{32}\.(?:ico|png|jpe?g|gif|webp|svg)\z#';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\filesystem\filesystem_interface */
	protected $filesystem;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\files\upload */
	protected $upload;

	/** @var string */
	protected $root_path;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config						$config
	 * @param \phpbb\filesystem\filesystem_interface	$filesystem
	 * @param \phpbb\language\language					$language
	 * @param \phpbb\request\request_interface			$request
	 * @param \phpbb\files\upload						$upload
	 * @param string									$root_path
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\filesystem\filesystem_interface $filesystem, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\files\upload $upload, $root_path)
	{
		$this->config = $config;
		$this->filesystem = $filesystem;
		$this->language = $language;
		$this->request = $request;
		$this->upload = $upload;
		$this->root_path = $root_path;
	}

	/**
	 * Public address of a file. It always goes through app.php, so that it works whatever the URL rewriting setting.
	 *
	 * @param string $name
	 * @return string Empty when it is not the name of a file sent
	 */
	public static function url($name)
	{
		return preg_match(self::PATTERN, $name) ? generate_board_url() . '/app.php/seosuite/image/' . $name : '';
	}

	/**
	 * Content type of a file.
	 *
	 * @param string $name
	 * @return string Empty when its extension is not accepted
	 */
	public static function type($name)
	{
		$extension = pathinfo($name, PATHINFO_EXTENSION);

		return isset(self::TYPES[$extension]) ? self::TYPES[$extension] : '';
	}

	/**
	 * Name of the file in use.
	 *
	 * @param string $kind Key of KINDS
	 * @return string Empty when no file was sent
	 */
	public function current($kind)
	{
		return (string) $this->config['bryxfr_seosuite_' . $kind];
	}

	/**
	 * Path of a file, or null when it is not one of the folder.
	 *
	 * @param string $name
	 * @return string|null
	 */
	public function path($name)
	{
		$path = $this->root_path . self::FOLDER . $name;

		return preg_match(self::PATTERN, $name) && is_file($path) ? $path : null;
	}

	/**
	 * Whether a file was chosen in a field of the form.
	 *
	 * @param string $field
	 * @return bool
	 */
	public function is_sent($field)
	{
		$file = $this->request->file($field);

		return !empty($file['name']);
	}

	/**
	 * Checks the file of a field with the upload classes of phpBB, then saves it.
	 *
	 * @param string	$kind	Key of KINDS
	 * @param string	$field
	 * @param array		$errors	Messages, in the language of the user
	 * @return string Name of the file, empty on failure
	 */
	public function store($kind, $field, array &$errors)
	{
		// Messages of the upload classes
		$this->language->add_lang('posting');

		if (!$this->ensure_folder())
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_FILE_FOLDER', self::FOLDER);

			return '';
		}

		$limits = self::KINDS[$kind];
		$sent = $this->request->file($field);

		// phpBB cannot measure these formats, and would refuse the title of a drawing as HTML
		$is_icon = icon_file::is_supported(strtolower(\phpbb\files\filespec::get_extension($sent['name'])));
		$min_side = $is_icon ? 0 : $limits['min_side'];
		$max_side = $is_icon ? 0 : $limits['max_side'];

		$this->upload->reset_vars();
		$this->upload->set_allowed_extensions($limits['extensions'])
			->set_max_filesize($limits['max_bytes'])
			->set_allowed_dimensions($min_side, $min_side, $max_side, $max_side)
			->set_disallowed_content($is_icon ? array() : array_filter(explode('|', (string) $this->config['mime_triggers'])));

		$file = $this->upload->handle_upload('files.types.form', $field);
		$file->clean_filename('unique_ext', $limits['prefix']);
		$moved = $file->move_file(rtrim(self::FOLDER, '/'), false, $is_icon);
		$size = $moved ? $this->size($file) : null;

		if ($size && $limits['square'] && $size[0] != $size[1])
		{
			$file->set_error($this->language->lang('ACP_BRYXFR_SEOSUITE_FILE_SQUARE', $size[0], $size[1]));
		}

		if ($size && !$file->error)
		{
			return $file->get('realname');
		}

		if ($moved)
		{
			$file->remove();
		}

		// A moved file without dimensions is no image: one message is enough
		$messages = ($moved && !$size) ? array() : array_filter($file->error);
		$unreadable = ($file->get('extension') === 'svg') ? 'ACP_BRYXFR_SEOSUITE_FILE_DRAWING' : 'ACP_BRYXFR_SEOSUITE_FILE_UNREADABLE';
		$errors = array_merge($errors, $messages ?: array($this->language->lang($unreadable)));

		return '';
	}

	/**
	 * Makes the other saves of the page wait: two at the same moment would delete the files of each other. The names of
	 * the files are read again, as the save that has just ended may have changed them.
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @return \phpbb\lock\flock To keep until everything is saved
	 */
	public function lock(\phpbb\cache\driver\driver_interface $cache, \phpbb\db\driver\driver_interface $db)
	{
		$lock = new \phpbb\lock\flock($cache->cache_dir . 'data_bryxfr_seosuite_images');

		// The dummy cache of phpBB has no folder
		if ($cache->cache_dir !== '')
		{
			$lock->acquire();
		}

		$names = array();

		foreach (array_keys(self::KINDS) as $kind)
		{
			$names[] = 'bryxfr_seosuite_' . $kind;
		}

		$sql = 'SELECT config_name, config_value
			FROM ' . CONFIG_TABLE . '
			WHERE ' . $db->sql_in_set('config_name', $names);
		$result = $db->sql_query($sql);

		while ($row = $db->sql_fetchrow($result))
		{
			$this->config[$row['config_name']] = $row['config_value'];
		}
		$db->sql_freeresult($result);

		return $lock;
	}

	/**
	 * Deletes the files that are not used any more.
	 *
	 * @return void
	 */
	public function clean()
	{
		$folder = $this->root_path . self::FOLDER;

		if (!is_dir($folder))
		{
			return;
		}

		$used = array_map(array($this, 'current'), array_keys(self::KINDS));

		foreach (array_diff(preg_grep(self::PATTERN, scandir($folder)), $used) as $name)
		{
			@unlink($folder . $name);
		}
	}

	/**
	 * Width and height of a file saved in the folder.
	 *
	 * @param \phpbb\files\filespec $file
	 * @return array|null Null when it is not a readable image
	 */
	protected function size(\phpbb\files\filespec $file)
	{
		if (icon_file::is_supported($file->get('extension')))
		{
			return icon_file::size($this->root_path . self::FOLDER . $file->get('realname'), $file->get('extension'));
		}

		return ($file->is_image() && $file->get('width')) ? array((int) $file->get('width'), (int) $file->get('height')) : null;
	}

	/**
	 * Creates the folder when it is missing, closed to direct access like the rest of files/.
	 *
	 * @return bool Whether it can be written
	 */
	protected function ensure_folder()
	{
		$folder = $this->root_path . self::FOLDER;

		if (!is_dir($folder))
		{
			try
			{
				$this->filesystem->mkdir($folder, 0755);
				$this->filesystem->touch($folder . 'index.htm');
			}
			catch (\phpbb\filesystem\exception\filesystem_exception $e)
			{
				return false;
			}
		}

		return $this->filesystem->is_writable($folder);
	}
}
