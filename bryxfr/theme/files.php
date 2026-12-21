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
 * Files of the themes under files/bryxfr_theme/: images sent from the ACP, compiled style sheets and scripts,
 * and folders of templates.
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

	/** @var array Image types accepted, as IMAGETYPE_* => extension */
	const IMAGE_TYPES = array(
		IMAGETYPE_PNG	=> 'png',
		IMAGETYPE_JPEG	=> 'jpg',
		IMAGETYPE_GIF	=> 'gif',
		IMAGETYPE_WEBP	=> 'webp',
	);

	/** @var array Content types of the files served, by extension */
	const CONTENT_TYPES = array(
		'css'	=> 'text/css; charset=UTF-8',
		'js'	=> 'application/javascript; charset=UTF-8',
		'png'	=> 'image/png',
		'jpg'	=> 'image/jpeg',
		'gif'	=> 'image/gif',
		'webp'	=> 'image/webp',
	);

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\filesystem\filesystem_interface */
	protected $filesystem;

	/** @var string */
	protected $root_path;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\filesystem\filesystem_interface	$filesystem
	 * @param string								$root_path
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\filesystem\filesystem_interface $filesystem, $root_path)
	{
		$this->config = $config;
		$this->filesystem = $filesystem;
		$this->root_path = $root_path;
	}

	/**
	 * Path of a file of the folder, or null when the name is not one of ours.
	 *
	 * @param string $name
	 * @return string|null
	 */
	public function path($name)
	{
		return preg_match('#^[a-z0-9-]+\.(?:css|js|png|jpg|gif|webp)$#', $name) ? $this->root_path . self::FOLDER . $name : null;
	}

	/**
	 * Address of a file of the folder, from the root of the site, served by the controller of the extension.
	 * It does not depend on the page that asks for it, so that it also works inside a style sheet.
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
	 * Checks and stores an image sent from the ACP.
	 *
	 * @param array		$upload	Entry of $_FILES, from request::file()
	 * @param string	$slot	logo, background or icon
	 * @return array	array('file', 'width', 'height'), or array('error' => language key)
	 */
	public function store_image(array $upload, $slot)
	{
		if ((int) $upload['error'] === UPLOAD_ERR_INI_SIZE || (int) $upload['error'] === UPLOAD_ERR_FORM_SIZE || (int) $upload['size'] > self::IMAGE_MAX_BYTES)
		{
			return array('error' => 'ACP_BRYXFR_THEME_IMAGE_TOO_BIG');
		}

		if ((int) $upload['error'] !== UPLOAD_ERR_OK || empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name']))
		{
			return array('error' => 'ACP_BRYXFR_THEME_IMAGE_FAILED');
		}

		$info = @getimagesize($upload['tmp_name']);
		if (!$info || !isset(self::IMAGE_TYPES[$info[2]]))
		{
			return array('error' => 'ACP_BRYXFR_THEME_IMAGE_TYPE');
		}

		$max_side = $slot === 'icon' ? self::ICON_MAX_SIDE : self::IMAGE_MAX_SIDE;
		if ($info[0] < 1 || $info[1] < 1 || $info[0] > $max_side || $info[1] > $max_side)
		{
			return array('error' => 'ACP_BRYXFR_THEME_IMAGE_SIDE');
		}

		$name = $slot . '-' . bin2hex(random_bytes(10)) . '.' . self::IMAGE_TYPES[$info[2]];
		if (!$this->ensure_folder() || !move_uploaded_file($upload['tmp_name'], $this->root_path . self::FOLDER . $name))
		{
			return array('error' => 'ACP_BRYXFR_THEME_IMAGE_FAILED');
		}

		$this->filesystem->phpbb_chmod($this->root_path . self::FOLDER . $name, \phpbb\filesystem\filesystem_interface::CHMOD_READ | \phpbb\filesystem\filesystem_interface::CHMOD_WRITE);

		return array('file' => $name, 'width' => (int) $info[0], 'height' => (int) $info[1]);
	}

	/**
	 * Deletes the images that no theme uses any more.
	 *
	 * @param array $used File names
	 * @return void
	 */
	public function clean_images(array $used)
	{
		foreach ($this->names('#^(?:logo|background|icon)-[a-f0-9]+\.(?:png|jpg|gif|webp)$#') as $name)
		{
			if (!in_array($name, $used, true))
			{
				@unlink($this->root_path . self::FOLDER . $name);
			}
		}
	}

	/**
	 * Writes a compiled style sheet or script, named after its content, and deletes the older ones of that kind.
	 *
	 * @param string $content	Empty to only delete the older ones
	 * @param string $extension	css or js
	 * @return string			File name, empty when there is nothing to write or when writing failed
	 */
	public function write_build($content, $extension)
	{
		$name = $content !== '' ? 'build-' . substr(hash('sha256', $content), 0, 16) . '.' . $extension : '';

		if ($name !== '' && !is_file($this->root_path . self::FOLDER . $name))
		{
			$temporary = $this->root_path . self::FOLDER . 'tmp-' . bin2hex(random_bytes(6));
			if (!$this->ensure_folder() || @file_put_contents($temporary, $content) !== strlen($content) || !@rename($temporary, $this->root_path . self::FOLDER . $name))
			{
				@unlink($temporary);

				return '';
			}
		}

		foreach ($this->names('#^build-[a-f0-9]+\.' . $extension . '$#') as $old)
		{
			if ($old !== $name)
			{
				@unlink($this->root_path . self::FOLDER . $old);
			}
		}

		return $name;
	}

	/**
	 * Writes the templates of a theme in a folder named after their content, unless it already exists.
	 *
	 * @param array $templates	Code by template name, names checked by catalogue::is_code_name()
	 * @return string			Folder name, empty when there is no template or when writing failed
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

		$temporary = $this->root_path . self::FOLDER . 'tmp-' . bin2hex(random_bytes(6));
		if (!$this->ensure_folder())
		{
			return '';
		}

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
	 * Path of a folder of templates, or null when it does not exist.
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
	 * Deletes the folders of templates, and those left by a failed writing, except one.
	 *
	 * @param string $keep Folder name
	 * @return void
	 */
	public function clean_templates($keep)
	{
		foreach ($this->names('#^(?:templates|tmp)-[a-f0-9]+$#') as $name)
		{
			if ($name !== $keep && is_dir($this->root_path . self::FOLDER . $name))
			{
				$this->remove_folder($this->root_path . self::FOLDER . $name);
			}
		}
	}

	/**
	 * Creates the folder when it is missing.
	 *
	 * @return bool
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
	 * Names of the files of the folder matching a pattern.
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
	 * Deletes a folder and everything in it.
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
