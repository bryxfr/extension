<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme;

/**
 * Files of the extension in files/bryxfr_theme/: images sent by administrators, compiled style
 * sheets and scripts, named after their content, folders of replaced templates, and imported
 * themes waiting for their confirmation.
 */
class files
{
	/** @var string Folder, from the board root */
	const FOLDER = 'files/bryxfr_theme/';

	/** @var int Largest image, in bytes */
	const IMAGE_MAX_BYTES = 2097152;

	/** @var int Largest side of an image, in pixels */
	const IMAGE_MAX_SIDE = 4000;

	/** @var int Largest side of the icon of the browser tab, in pixels */
	const ICON_MAX_SIDE = 512;

	/** @var int Largest file of an exported theme, in bytes */
	const THEME_MAX_BYTES = 20971520;

	/** @var int How long an image that no theme uses any more is kept, for the workshop to undo, in seconds */
	const IMAGE_LIFETIME = 86400;

	/** @var int How long the compiled files of a preview are kept, in seconds */
	const PREVIEW_LIFETIME = 3600;

	/** @var int How long an imported theme waits for its confirmation, in seconds */
	const IMPORT_LIFETIME = 3600;

	/** @var array Accepted image types and the extension they are saved with */
	const IMAGE_TYPES = array(
		IMAGETYPE_PNG	=> 'png',
		IMAGETYPE_JPEG	=> 'jpg',
		IMAGETYPE_GIF	=> 'gif',
		IMAGETYPE_WEBP	=> 'webp',
	);

	/** @var array Content type of each served extension */
	const CONTENT_TYPES = array(
		'css'	=> 'text/css; charset=UTF-8',
		'js'	=> 'application/javascript; charset=UTF-8',
		'png'	=> 'image/png',
		'jpg'	=> 'image/jpeg',
		'gif'	=> 'image/gif',
		'webp'	=> 'image/webp',
	);

	/** @var string Names of the images */
	const IMAGE_PATTERN = '#^(?:img|logo|background|icon)-[a-f0-9]+\.(?:png|jpg|gif|webp)$#';

	/** @var string Names of the compiled files */
	const BUILD_PATTERN = '#^(?:build|look|css|js)-[a-f0-9]+\.(?:css|js)$#';

	/** @var string Names of the imported themes waiting for their confirmation */
	const IMPORT_PATTERN = '#^import-[a-f0-9]{32}\.json$#';

	/** @var string Names of the folders of templates */
	const TEMPLATES_PATTERN = '#^(?:templates|tmp)-[a-f0-9]+$#';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\filesystem\filesystem_interface */
	protected $filesystem;

	/** @var string */
	protected $root_path;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config						$config
	 * @param \phpbb\filesystem\filesystem_interface	$filesystem
	 * @param string									$root_path
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\filesystem\filesystem_interface $filesystem, $root_path)
	{
		$this->config = $config;
		$this->filesystem = $filesystem;
		$this->root_path = $root_path;
	}

	/**
	 * Path of a served file, or null for a name that is not one.
	 *
	 * @param string $name
	 * @return string|null
	 */
	public function path($name)
	{
		return preg_match('#^[a-z0-9-]+\.(?:css|js|png|jpg|gif|webp)$#D', $name) ? $this->root_path . self::FOLDER . $name : null;
	}

	/**
	 * Address of a served file, from the root of the site.
	 *
	 * @param string $name
	 * @return string
	 */
	public function url($name)
	{
		$script_path = trim($this->config['script_path'], '/');
		$prefix = '/' . ($script_path !== '' ? $script_path . '/' : '') . ($this->config['enable_mod_rewrite'] ? '' : 'app.php/');

		return $prefix . 'theme/file/' . $name;
	}

	/**
	 * Content of an uploaded file.
	 *
	 * @param array		$upload		Entry of $_FILES
	 * @param int		$max_bytes
	 * @param string	$message	Start of the language keys of the errors: _TOO_BIG and _FAILED
	 * @return string
	 * @throws \InvalidArgumentException
	 */
	public function read_upload(array $upload, $max_bytes, $message)
	{
		$error = isset($upload['error']) ? (int) $upload['error'] : UPLOAD_ERR_NO_FILE;
		$size = isset($upload['size']) ? (int) $upload['size'] : 0;

		if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $size > $max_bytes)
		{
			throw new \InvalidArgumentException($message . '_TOO_BIG');
		}

		if ($error !== UPLOAD_ERR_OK || empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name']))
		{
			throw new \InvalidArgumentException($message . '_FAILED');
		}

		return (string) file_get_contents($upload['tmp_name']);
	}

	/**
	 * Saves an uploaded image under a random name.
	 *
	 * @param array	$upload		Entry of $_FILES
	 * @param int	$max_side
	 * @return array File, width and height
	 * @throws \InvalidArgumentException
	 */
	public function store_upload(array $upload, $max_side = self::IMAGE_MAX_SIDE)
	{
		return $this->store_bytes($this->read_upload($upload, self::IMAGE_MAX_BYTES, 'ACP_BRYXFR_THEME_IMAGE'), $max_side);
	}

	/**
	 * Saves an image made by the image editor of the browser, sent as a data address.
	 *
	 * @param string	$data		data:image/png;base64,...
	 * @param int		$max_side
	 * @return array File, width and height
	 * @throws \InvalidArgumentException
	 */
	public function store_data($data, $max_side = self::IMAGE_MAX_SIDE)
	{
		if (strlen($data) > self::IMAGE_MAX_BYTES * 4 / 3 + 64 || !preg_match('#^data:image/(?:png|webp|jpeg);base64,([A-Za-z0-9+/=]+)$#', $data, $match))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_TYPE');
		}

		$bytes = base64_decode($match[1], true);
		if ($bytes === false)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_TYPE');
		}

		return $this->store_bytes($bytes, $max_side);
	}

	/**
	 * Checks the weight, the type and the size of an image.
	 *
	 * @param string	$bytes
	 * @param int		$max_side
	 * @return array Width, height and type, as getimagesize() gives them
	 * @throws \InvalidArgumentException
	 */
	public static function check_image($bytes, $max_side = self::IMAGE_MAX_SIDE)
	{
		if (strlen($bytes) > self::IMAGE_MAX_BYTES)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_TOO_BIG');
		}

		$info = @getimagesizefromstring($bytes);
		if (!$info || !isset(self::IMAGE_TYPES[$info[2]]))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_TYPE');
		}

		if ($info[0] < 1 || $info[1] < 1 || $info[0] > $max_side || $info[1] > $max_side)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_SIDE');
		}

		return $info;
	}

	/**
	 * Checks image bytes and saves them as they are, under a random name.
	 *
	 * @param string	$bytes
	 * @param int		$max_side
	 * @return array File, width and height
	 * @throws \InvalidArgumentException
	 */
	public function store_bytes($bytes, $max_side = self::IMAGE_MAX_SIDE)
	{
		$info = self::check_image($bytes, $max_side);
		$name = 'img-' . bin2hex(random_bytes(10)) . '.' . self::IMAGE_TYPES[$info[2]];
		if (!$this->write($name, $bytes))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_FAILED');
		}

		return array('file' => $name, 'width' => (int) $info[0], 'height' => (int) $info[1]);
	}

	/**
	 * Content of a saved image, or null when it is not there.
	 *
	 * @param string $name
	 * @return string|null
	 */
	public function read_image($name)
	{
		$bytes = preg_match(self::IMAGE_PATTERN, $name) ? @file_get_contents($this->root_path . self::FOLDER . $name) : false;

		return $bytes === false ? null : $bytes;
	}

	/**
	 * Keeps an imported theme until the administrator confirms it, and deletes those nobody confirmed.
	 *
	 * @param string $content
	 * @return string Key of the import
	 * @throws \InvalidArgumentException
	 */
	public function keep_import($content)
	{
		foreach ($this->names(self::IMPORT_PATTERN) as $name)
		{
			if (@filemtime($this->root_path . self::FOLDER . $name) < time() - self::IMPORT_LIFETIME)
			{
				@unlink($this->root_path . self::FOLDER . $name);
			}
		}

		$key = bin2hex(random_bytes(16));
		if (!$this->write('import-' . $key . '.json', $content))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_FAILED');
		}

		return $key;
	}

	/**
	 * Takes back an imported theme, which is deleted.
	 *
	 * @param string $key
	 * @return string|null
	 */
	public function take_import($key)
	{
		$name = 'import-' . $key . '.json';
		if (!preg_match(self::IMPORT_PATTERN, $name))
		{
			return null;
		}

		$content = @file_get_contents($this->root_path . self::FOLDER . $name);
		@unlink($this->root_path . self::FOLDER . $name);

		return $content === false ? null : $content;
	}

	/**
	 * A saved image as a theme records it, or null when it is not there.
	 *
	 * @param string $name
	 * @return array|null File, width and height
	 */
	public function image($name)
	{
		$size = preg_match(self::IMAGE_PATTERN, $name) ? @getimagesize($this->root_path . self::FOLDER . $name) : false;

		return $size ? array('file' => $name, 'width' => (int) $size[0], 'height' => (int) $size[1]) : null;
	}

	/**
	 * Marks the images that a theme has just stopped using: clean_images() keeps them one more day.
	 *
	 * @param array $names
	 * @return void
	 */
	public function release_images(array $names)
	{
		foreach (preg_grep(self::IMAGE_PATTERN, $names) as $name)
		{
			if (is_file($this->root_path . self::FOLDER . $name))
			{
				@touch($this->root_path . self::FOLDER . $name);
			}
		}
	}

	/**
	 * Deletes the images no theme has used for a day.
	 *
	 * @param array $used
	 * @return void
	 */
	public function clean_images(array $used)
	{
		foreach ($this->names(self::IMAGE_PATTERN) as $name)
		{
			if (!in_array($name, $used, true) && @filemtime($this->root_path . self::FOLDER . $name) < time() - self::IMAGE_LIFETIME)
			{
				@unlink($this->root_path . self::FOLDER . $name);
			}
		}
	}

	/**
	 * Writes a compiled style sheet or script, named after its content, once.
	 *
	 * @param string $prefix	look, css or js
	 * @param string $content
	 * @param string $extension	css or js
	 * @return string Name, or an empty string on failure
	 */
	public function write_build($prefix, $content, $extension)
	{
		$name = $prefix . '-' . substr(hash('sha256', $content), 0, 16) . '.' . $extension;

		return (is_file($this->root_path . self::FOLDER . $name) || $this->write($name, $content)) ? $name : '';
	}

	/**
	 * Deletes the compiled files that are not kept.
	 *
	 * @param array $keep
	 * @return void
	 */
	public function clean_builds(array $keep)
	{
		foreach ($this->names(self::BUILD_PATTERN) as $name)
		{
			if (!in_array($name, $keep, true))
			{
				@unlink($this->root_path . self::FOLDER . $name);
			}
		}
	}

	/**
	 * Deletes the compiled files that the previews left, an hour after they were written.
	 *
	 * @param array $keep Files and folder of the theme in use
	 * @return void
	 */
	public function clean_previews(array $keep)
	{
		$recent = array_filter(array_merge($this->names(self::BUILD_PATTERN), $this->names(self::TEMPLATES_PATTERN)), function ($name)
		{
			return @filemtime($this->root_path . self::FOLDER . $name) > time() - self::PREVIEW_LIFETIME;
		});

		$this->clean_builds(array_merge($keep, $recent));
		$this->clean_templates(array_merge($keep, $recent));
	}

	/**
	 * Writes a folder of templates, named after their content, once.
	 *
	 * @param array $templates Name => code
	 * @return string Name of the folder, or an empty string
	 */
	public function write_templates(array $templates)
	{
		if (!$templates)
		{
			return '';
		}

		ksort($templates, SORT_STRING);
		$name = 'templates-' . substr(hash('sha256', json_encode($templates)), 0, 16);

		if (is_dir($this->root_path . self::FOLDER . $name))
		{
			return $name;
		}

		if (!$this->ensure_folder())
		{
			return '';
		}

		// Written aside, then moved in place: a page never sees half a folder
		$temporary = $this->root_path . self::FOLDER . 'tmp-' . bin2hex(random_bytes(6));
		try
		{
			foreach ($templates as $template => $code)
			{
				$this->filesystem->dump_file($temporary . '/' . $template, $code);
			}
			$this->filesystem->rename($temporary, $this->root_path . self::FOLDER . $name);
		}
		catch (\phpbb\filesystem\exception\filesystem_exception $e)
		{
			$this->remove_folder($temporary);

			return is_dir($this->root_path . self::FOLDER . $name) ? $name : '';
		}

		return $name;
	}

	/**
	 * Path of a folder of templates, or null.
	 *
	 * @param string $name
	 * @return string|null
	 */
	public function templates_path($name)
	{
		$path = $this->root_path . self::FOLDER . $name;

		return preg_match('#^templates-[a-f0-9]{16}$#', $name) && is_dir($path) ? $path . '/' : null;
	}

	/**
	 * Deletes the folders of templates that are not kept.
	 *
	 * @param array $keep
	 * @return void
	 */
	public function clean_templates(array $keep)
	{
		foreach ($this->names(self::TEMPLATES_PATTERN) as $name)
		{
			if (!in_array($name, $keep, true) && is_dir($this->root_path . self::FOLDER . $name))
			{
				$this->remove_folder($this->root_path . self::FOLDER . $name);
			}
		}
	}

	/**
	 * Creates the folder, closed to direct access like the rest of files/.
	 *
	 * @return bool Whether it can be written
	 */
	public function ensure_folder()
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

		return is_dir($folder) && is_writable($folder);
	}

	/**
	 * Writes a file of the folder through a temporary name.
	 *
	 * @param string $name
	 * @param string $content
	 * @return bool
	 */
	protected function write($name, $content)
	{
		if (!$this->ensure_folder())
		{
			return false;
		}

		$temporary = $this->root_path . self::FOLDER . 'tmp-' . bin2hex(random_bytes(6));
		if (@file_put_contents($temporary, $content) !== strlen($content) || !@rename($temporary, $this->root_path . self::FOLDER . $name))
		{
			@unlink($temporary);

			return false;
		}

		$this->filesystem->phpbb_chmod($this->root_path . self::FOLDER . $name, \phpbb\filesystem\filesystem_interface::CHMOD_READ | \phpbb\filesystem\filesystem_interface::CHMOD_WRITE);

		return true;
	}

	/**
	 * Names of the folder matching a pattern.
	 *
	 * @param string $pattern
	 * @return array
	 */
	protected function names($pattern)
	{
		$folder = $this->root_path . self::FOLDER;

		return is_dir($folder) ? array_values(preg_grep($pattern, scandir($folder))) : array();
	}

	/**
	 * Deletes a folder and its content.
	 *
	 * @param string $folder
	 * @return void
	 */
	protected function remove_folder($folder)
	{
		try
		{
			$this->filesystem->remove($folder);
		}
		catch (\phpbb\filesystem\exception\filesystem_exception $e)
		{
			// Left for the next cleaning
		}
	}
}
