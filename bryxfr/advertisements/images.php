<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements;

/**
 * Images of the advertisements, sent by administrators and kept under random names in files/bryxfr_advertisements/, outside the folder of
 * the extension, so that updating it never touches them.
 */
class images
{
	/** @var string Folder of the files, from the board root */
	const FOLDER = 'files/bryxfr_advertisements/';

	/** @var int Largest file, in bytes */
	const MAX_BYTES = 2097152;

	/** @var int Largest side of an image, in pixels */
	const MAX_SIDE = 4000;

	/** @var array Content type of each accepted extension */
	const TYPES = array(
		'png'	=> 'image/png',
		'jpg'	=> 'image/jpeg',
		'jpeg'	=> 'image/jpeg',
		'gif'	=> 'image/gif',
		'webp'	=> 'image/webp',
	);

	/** @var string Names of the files */
	const PATTERN = '#^img-[a-f0-9]{32}\.(?:png|jpe?g|gif|webp)\z#';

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
	 * Public address of a saved value: a file sent to the board, or an address set before files could be sent, which
	 * is given back as it is. It always goes through app.php, so that it works whatever the URL rewriting setting.
	 *
	 * @param string $value
	 * @return string
	 */
	public static function url($value)
	{
		return preg_match(self::PATTERN, $value) ? generate_board_url() . '/app.php/bryxfr/visual/' . $value : $value;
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
	 * @param string	$field
	 * @param array		$errors	Messages, in the language of the user
	 * @return string Name of the file, empty on failure
	 */
	public function store($field, array &$errors)
	{
		// Messages of the upload classes
		$this->language->add_lang('posting');

		if (!$this->ensure_folder())
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_IMAGE_FOLDER', self::FOLDER);

			return '';
		}

		$this->upload->reset_vars();
		$this->upload->set_allowed_extensions(array_keys(self::TYPES))
			->set_max_filesize(self::MAX_BYTES)
			->set_allowed_dimensions(1, 1, self::MAX_SIDE, self::MAX_SIDE)
			->set_disallowed_content(array_filter(explode('|', (string) $this->config['mime_triggers'])));

		$file = $this->upload->handle_upload('files.types.form', $field);
		$file->clean_filename('unique_ext', 'img-');
		$moved = $file->move_file(rtrim(self::FOLDER, '/'));
		$is_image = $moved && $file->is_image() && $file->get('width');

		if ($is_image && !$file->error)
		{
			return $file->get('realname');
		}

		if ($moved)
		{
			$file->remove();
		}

		// A moved file without dimensions is no image: one message is enough
		$messages = ($moved && !$is_image) ? array() : array_filter($file->error);
		$errors = array_merge($errors, $messages ?: array($this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_IMAGE_UNREADABLE')));

		return '';
	}

	/**
	 * Deletes the files that are not used any more.
	 *
	 * @param array $used Names of the files to keep
	 * @return void
	 */
	public function clean(array $used)
	{
		$folder = $this->root_path . self::FOLDER;

		if (!is_dir($folder))
		{
			return;
		}

		foreach (array_diff(preg_grep(self::PATTERN, scandir($folder)), $used) as $name)
		{
			@unlink($folder . $name);
		}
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
