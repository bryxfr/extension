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
 * Pictures of the assistant sent by an administrator: its avatar and the image of its rank.
 *
 * They go where phpBB keeps those of the members, under the names it expects. A picture that is too large is scaled down
 * first, as photos and generated pictures always are.
 */
class pictures
{
	/** File extensions phpBB accepts for an avatar */
	const EXTENSIONS = array('gif', 'jpg', 'jpeg', 'png');

	/** Heaviest file, in bytes */
	const MAX_BYTES = 10485760;

	/** Largest side of an avatar when the board has no limit, in pixels */
	const AVATAR_SIDE = 200;

	/** Largest image of a rank, in pixels */
	const RANK_WIDTH = 200;
	const RANK_HEIGHT = 100;

	/** Names of the images of the rank */
	const RANK_PREFIX = 'bryxfr_aiassistant_';
	const RANK_PATTERN = '/^bryxfr_aiassistant_[a-f0-9]{32}\.(?:gif|jpe?g|png)$/D';

	/** Quality of a JPEG file that is written again, out of 100 */
	const QUALITY = 90;

	/** Memory GD needs for one pixel, with a margin, and what the rest of the page may still need, in bytes */
	const PIXEL_MEMORY = 6;
	const SPARE_MEMORY = 4194304;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\files\factory */
	protected $files;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var string */
	protected $root_path;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\files\factory				$files
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param string							$root_path
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\files\factory $files, \phpbb\language\language $language, \phpbb\request\request_interface $request, $root_path)
	{
		$this->config = $config;
		$this->files = $files;
		$this->language = $language;
		$this->request = $request;
		$this->root_path = $root_path;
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
	 * Saves the avatar of an account, in place of the former one.
	 *
	 * @param string	$field
	 * @param int		$user_id
	 * @param string[]	$errors		Messages, in the language of the user
	 * @return array|null Columns of the avatar in the table of the members, null when the file is refused
	 */
	public function store_avatar($field, $user_id, array &$errors)
	{
		$file = $this->store(
			$field,
			trim($this->config['avatar_path'], '/'),
			array('avatar', $this->config['avatar_salt'] . '_', $user_id),
			(int) $this->config['avatar_max_width'] ?: self::AVATAR_SIDE,
			(int) $this->config['avatar_max_height'] ?: self::AVATAR_SIDE,
			$errors
		);

		return !$file ? null : array(
			'user_avatar'			=> $user_id . '_' . time() . '.' . $file->get('extension'),
			'user_avatar_type'		=> 'avatar.driver.upload',
			'user_avatar_width'		=> (int) $file->get('width'),
			'user_avatar_height'	=> (int) $file->get('height'),
		);
	}

	/**
	 * Saves the image of the rank.
	 *
	 * @param string	$field
	 * @param string[]	$errors	Messages, in the language of the user
	 * @return string Name of the file, empty when it is refused
	 */
	public function store_rank($field, array &$errors)
	{
		$file = $this->store($field, $this->ranks_folder(), array('unique_ext', self::RANK_PREFIX), self::RANK_WIDTH, self::RANK_HEIGHT, $errors);

		return $file ? $file->get('realname') : '';
	}

	/**
	 * Deletes an image of the rank. The images an administrator put in the folder themselves stay.
	 *
	 * @param string $name
	 * @return bool Whether it was deleted
	 */
	public function delete_rank($name)
	{
		$path = $this->root_path . $this->ranks_folder() . '/' . $name;

		return preg_match(self::RANK_PATTERN, $name) && is_file($path) && @unlink($path);
	}

	/**
	 * Address of an image of a rank, from the administration.
	 *
	 * @param string $name
	 * @return string Empty without image
	 */
	public function rank_url($name)
	{
		return $name !== '' ? $this->root_path . $this->ranks_folder() . '/' . $name : '';
	}

	/**
	 * Folder of the images of the ranks, from the board root.
	 *
	 * @return string
	 */
	protected function ranks_folder()
	{
		return trim($this->config['ranks_path'], '/');
	}

	/**
	 * Checks a picture with the classes of phpBB, then moves it to its folder.
	 *
	 * @param string	$field
	 * @param string	$folder		From the board root
	 * @param array		$name		Arguments of clean_filename(), which names the file
	 * @param int		$width		Largest width
	 * @param int		$height		Largest height
	 * @param string[]	$errors		Messages, in the language of the user
	 * @return \phpbb\files\filespec|null
	 */
	protected function store($field, $folder, array $name, $width, $height, array &$errors)
	{
		// Messages of the upload classes
		$this->language->add_lang('posting');

		$sent = $this->request->file($field);

		if (!empty($sent['tmp_name']) && is_uploaded_file($sent['tmp_name']))
		{
			$this->fit($sent['tmp_name'], $width, $height);
		}

		$file = $this->files->get('upload')
			->set_allowed_extensions(self::EXTENSIONS)
			->set_max_filesize(self::MAX_BYTES)
			->set_allowed_dimensions(1, 1, $width, $height)
			->set_disallowed_content(array_filter(explode('|', (string) $this->config['mime_triggers'])))
			->handle_upload('files.types.form', $field);

		// A file that is refused after its move would take the place of the current one.
		$info = $file->error ? false : @getimagesize($file->get('filename'));

		if (!$info || !in_array(strtolower($file->get('extension')), \phpbb\files\upload::image_types()[$info[2]] ?? array(), true))
		{
			$errors = array_merge($errors, array_filter($file->error) ?: array($this->language->lang('ACP_BRYXFR_AIASSISTANT_PICTURE_INVALID')));

			return null;
		}

		call_user_func_array(array($file, 'clean_filename'), $name);
		$moved = $file->move_file($folder, true);

		if ($moved && !$file->error && $file->is_image() && $file->get('width'))
		{
			return $file;
		}

		if ($moved)
		{
			$file->remove();
		}

		$errors = array_merge($errors, array_filter($file->error) ?: array($this->language->lang('ACP_BRYXFR_AIASSISTANT_PICTURE_INVALID')));

		return null;
	}

	/**
	 * Scales a picture down in its file, so that phpBB accepts its dimensions. What GD cannot do is left to the checks of phpBB.
	 *
	 * @param string	$path
	 * @param int		$max_width
	 * @param int		$max_height
	 * @return void
	 */
	protected function fit($path, $max_width, $max_height)
	{
		$formats = array(
			IMAGETYPE_GIF	=> 'gif',
			IMAGETYPE_JPEG	=> 'jpeg',
			IMAGETYPE_PNG	=> 'png',
		);
		$info = @getimagesize($path);

		if (!$info || !$info[0] || !$info[1] || !isset($formats[$info[2]]) || !function_exists('imagecreatefrom' . $formats[$info[2]]))
		{
			return;
		}

		list($width, $height, $type) = $info;
		$angle = $type === IMAGETYPE_JPEG ? $this->angle($path) : 0;

		// Turned by a quarter, a picture swaps its sides.
		$ratio = $angle % 180 ? min($max_width / $height, $max_height / $width) : min($max_width / $width, $max_height / $height);
		$source = $ratio < 1 && $this->has_memory($width * $height) ? @call_user_func('imagecreatefrom' . $formats[$type], $path) : false;

		// GD only reads the frame of a GIF: smaller than its canvas, it would be stretched.
		if (!$source || imagesx($source) !== $width || imagesy($source) !== $height)
		{
			return;
		}

		$new_width = max(1, (int) round($width * $ratio));
		$new_height = max(1, (int) round($height * $ratio));

		$transparent = $type === IMAGETYPE_GIF ? imagecolortransparent($source) : -1;

		// GD forgets the last colours of a GIF when no pixel uses them, the transparent one included.
		if ($transparent >= 0 && $transparent < imagecolorstotal($source))
		{
			// GIF has no partial transparency: the picture keeps the same colours, so the pixels are not mixed.
			$picture = imagecreate($new_width, $new_height);
			imagepalettecopy($picture, $source);
			imagecolortransparent($picture, $transparent);
			imagefill($picture, 0, 0, $transparent);
			imagecopyresized($picture, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
		}
		else
		{
			$picture = imagecreatetruecolor($new_width, $new_height);
			imagealphablending($picture, false);
			imagesavealpha($picture, true);
			imagecopyresampled($picture, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
		}

		if ($type === IMAGETYPE_JPEG)
		{
			$turned = $angle ? imagerotate($picture, $angle, 0) : false;
			imagejpeg($turned ? $turned : $picture, $path, self::QUALITY);
		}
		else
		{
			call_user_func('image' . $formats[$type], $picture, $path);
		}

		clearstatcache(true, $path);
	}

	/**
	 * Angle that puts the photo of a phone upright: only its metadata says how it was held, and GD drops them.
	 *
	 * @param string $path
	 * @return int Degrees, counterclockwise
	 */
	protected function angle($path)
	{
		$angles = array(3 => 180, 6 => 270, 8 => 90);
		$exif = function_exists('exif_read_data') ? @exif_read_data($path) : false;
		$orientation = $exif && isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;

		return isset($angles[$orientation]) ? $angles[$orientation] : 0;
	}

	/**
	 * Whether PHP has enough memory left to open a picture. Without it, the page would stop with an error.
	 *
	 * @param int $pixels
	 * @return bool
	 */
	protected function has_memory($pixels)
	{
		$limit = trim((string) ini_get('memory_limit'));
		$units = array('k' => 1024, 'm' => 1048576, 'g' => 1073741824);
		$unit = strtolower(substr($limit, -1));
		$bytes = (int) $limit * (isset($units[$unit]) ? $units[$unit] : 1);

		return $bytes <= 0 || $bytes - memory_get_usage() > $pixels * self::PIXEL_MEMORY + self::SPARE_MEMORY;
	}
}
