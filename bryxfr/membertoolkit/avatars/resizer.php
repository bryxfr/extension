<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\avatars;

use bryxfr\membertoolkit\features;

/**
 * Image work of the extension, with PHP's GD library only.
 *
 * An image too large or turned sideways (orientation of phone photos) is turned upright, scaled down to fit the largest
 * dimensions and encoded again in the same format, its colour profile put back. An image at the right size only loses
 * its metadata (cleaner), without being encoded again. Animated images are never encoded again: GD would keep only
 * their first frame.
 */
class resizer
{
	/** Bounds of the settings. */
	public const MIN_QUALITY = 50;
	public const MAX_QUALITY = 100;
	public const MIN_MEGAPIXELS = 1;
	public const MAX_MEGAPIXELS = 100;
	public const MAX_UPLOAD_KIB = 102400;

	/** Results of process(). */
	public const UNCHANGED = 0;
	public const DONE = 1;
	public const SKIPPED = 2;
	public const REFUSED = 3;

	/** Image types handled, as returned by getimagesize(): those that phpBB accepts for an avatar. */
	public const TYPES = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF);

	/** Bytes of memory used by GD per pixel of a true colour image, with a margin. */
	public const BYTES_PER_PIXEL = 6;

	/** Smallest gain, in percent of the cleaned file, for an image at the right size to be encoded again. */
	public const MIN_GAIN = 10;

	/** Largest image turned into a palette PNG, in pixels (the colours are counted one by one). */
	public const PALETTE_MAX_PIXELS = 65536;

	/** @var int JPEG quality, 1 to 100 */
	protected $quality;

	/** @var int Largest source image handled, in pixels */
	protected $max_pixels;

	/** @var cleaner */
	protected $cleaner;

	/**
	 * Constructor
	 *
	 * @param int $quality		JPEG quality, 1 to 100
	 * @param int $max_pixels	Largest source image handled, in pixels
	 */
	public function __construct($quality, $max_pixels)
	{
		$this->quality = max(1, min(100, (int) $quality));
		$this->max_pixels = max(1, (int) $max_pixels);
		$this->cleaner = new cleaner();
	}

	/**
	 * Resizer with the settings of the board, each kept within its bounds.
	 *
	 * @param \phpbb\config\config $config
	 * @return resizer
	 */
	public static function from_config(\phpbb\config\config $config)
	{
		$quality = (int) $config[features::RESIZE . '_quality'];
		$megapixels = (int) $config[features::RESIZE . '_max_megapixels'];

		return new self(
			max(self::MIN_QUALITY, min(self::MAX_QUALITY, $quality)),
			max(self::MIN_MEGAPIXELS, min(self::MAX_MEGAPIXELS, $megapixels)) * 1000000
		);
	}

	/**
	 * Whether this server can process images: the GD extension of PHP is needed.
	 *
	 * @return bool
	 */
	public static function is_available()
	{
		return extension_loaded('gd');
	}

	/**
	 * Processes an image file in place.
	 *
	 * An image too large or turned sideways is encoded again by GD, its colour profile put back. Otherwise, with
	 * $strip, its metadata is removed without encoding it again (no quality lost), unless encoding it again saves at
	 * least MIN_GAIN percent. An image whose structure cannot be read is always encoded again, as its metadata could
	 * not be found; when that fails too, it is refused.
	 *
	 * @param string	$path		Image file
	 * @param int		$max_width	Largest width, 0 for no limit
	 * @param int		$max_height	Largest height, 0 for no limit
	 * @param bool		$strip		Remove the metadata even when the image has the right size and orientation
	 * @param bool		$orient		Turn the image upright; false keeps its orientation tag (avatars already saved,
	 *								whose dimensions are stored by phpBB)
	 * @return int UNCHANGED (nothing to do or not an image handled here), DONE, SKIPPED (too large for this server,
	 *             animated or not written: left to phpBB) or REFUSED (metadata that cannot be removed, crafted header)
	 */
	public function process($path, $max_width, $max_height, $strip, $orient = true)
	{
		$info = @getimagesize($path);

		if ($info === false || !in_array($info[2], self::TYPES, true) || !$info[0] || !$info[1])
		{
			return self::UNCHANGED;
		}

		list($width, $height, $type) = $info;
		$bytes = (string) @file_get_contents($path);
		$orientation = $this->cleaner->orientation($bytes, $type);
		$turn = $orient && $orientation >= 2;
		$clean = $this->cleaner->clean($bytes, $type, $turn ? 0 : $orientation, $found);

		// Frame header read by the decoder other than the one getimagesize() saw: real dimensions unknown.
		if ($clean !== null && $type === IMAGETYPE_JPEG && ($found['width'] !== $width || $found['height'] !== $height))
		{
			return self::REFUSED;
		}

		// Orientations 5 to 8 swap width and height.
		$upright_width = ($turn && $orientation >= 5) ? $height : $width;
		$upright_height = ($turn && $orientation >= 5) ? $width : $height;
		list($new_width, $new_height) = $this->fit($upright_width, $upright_height, (int) $max_width, (int) $max_height);
		$resize = $new_width !== $upright_width || $new_height !== $upright_height;

		// GD keeps only the first frame of an animation and renders a CMYK JPEG without Adobe header almost black.
		$encodable = $this->is_supported($type) && !$found['animated'] && !$this->is_animated($bytes, $type)
			&& !($type === IMAGETYPE_JPEG && $found['components'] === 4 && !$found['adobe'])
			&& $width * $height <= $this->max_pixels && $this->has_memory($width * $height + $new_width * $new_height);
		unset($bytes);

		if ($resize || $turn)
		{
			$encoded = $encodable ? $this->encode($path, $type, $turn ? $orientation : 1, $new_width, $new_height, $found['profile']) : null;

			if ($encoded !== null)
			{
				return $this->save($path, $encoded) ? self::DONE : self::SKIPPED;
			}

			// Only turned sideways: cleaned, its orientation tag kept for the browsers. Too large: left to phpBB.
			if (!$resize && $clean !== null && $strip)
			{
				$clean = $this->cleaner->clean((string) @file_get_contents($path), $type, $orientation, $found);

				return ($clean !== null && $this->save($path, $clean)) ? self::DONE : self::SKIPPED;
			}

			return ($clean === null && $strip) ? self::REFUSED : self::SKIPPED;
		}

		if (!$strip)
		{
			return self::UNCHANGED;
		}

		// Structure not read to the end: encoded again whatever the gain, or refused.
		if ($clean === null)
		{
			$encoded = ($encodable && $orientation < 2) ? $this->encode($path, $type, 1, $width, $height, array()) : null;

			return ($encoded !== null && $this->save($path, $encoded)) ? self::DONE : self::REFUSED;
		}

		// Encoded again only when it saves enough (a GIF is already a compact palette, an animation would be lost).
		if ($encodable && $type !== IMAGETYPE_GIF && $orientation < 2)
		{
			$encoded = $this->encode($path, $type, 1, $width, $height, $found['profile']);

			if ($encoded !== null && strlen($encoded) * 100 <= strlen($clean) * (100 - self::MIN_GAIN))
			{
				return $this->save($path, $encoded) ? self::DONE : self::SKIPPED;
			}
		}

		if ($clean === (string) @file_get_contents($path))
		{
			return self::UNCHANGED;
		}

		return $this->save($path, $clean) ? self::DONE : self::SKIPPED;
	}

	/**
	 * Dimensions that fit in the largest ones, keeping the proportions; never enlarged.
	 *
	 * @param int $width		Width
	 * @param int $height		Height
	 * @param int $max_width	Largest width, 0 for no limit
	 * @param int $max_height	Largest height, 0 for no limit
	 * @return array Width and height
	 */
	public function fit($width, $height, $max_width, $max_height)
	{
		$ratio = 1;

		if ($max_width > 0 && $width > $max_width)
		{
			$ratio = $max_width / $width;
		}

		if ($max_height > 0 && $height * $ratio > $max_height)
		{
			$ratio = $max_height / $height;
		}

		if ($ratio >= 1)
		{
			return array($width, $height);
		}

		return array(
			max(1, min($max_width ?: PHP_INT_MAX, (int) round($width * $ratio))),
			max(1, min($max_height ?: PHP_INT_MAX, (int) round($height * $ratio))),
		);
	}

	/**
	 * Whether GD can read and write this type on this server.
	 *
	 * @param int $type Image type
	 * @return bool
	 */
	protected function is_supported($type)
	{
		$types = imagetypes();

		switch ($type)
		{
			case IMAGETYPE_JPEG:
				return (bool) ($types & IMG_JPG);

			case IMAGETYPE_PNG:
				return (bool) ($types & IMG_PNG);

			case IMAGETYPE_GIF:
				return (bool) ($types & IMG_GIF);
		}

		return false;
	}

	/**
	 * Whether an image is a GIF with several frames.
	 *
	 * @param string	$bytes	Whole image file
	 * @param int		$type	Image type
	 * @return bool
	 */
	protected function is_animated($bytes, $type)
	{
		return $type === IMAGETYPE_GIF && $this->gif_frames($bytes) > 1;
	}

	/**
	 * Number of frames of a GIF, counted by walking its blocks.
	 *
	 * @param string $data GIF file content
	 * @return int
	 */
	public function gif_frames($data)
	{
		$length = strlen($data);

		if ($length < 13 || strncmp($data, 'GIF', 3) !== 0)
		{
			return 0;
		}

		// Header and logical screen descriptor, then the global colour table if any.
		$flags = ord($data[10]);
		$offset = 13 + (($flags & 0x80) ? 3 * (2 << ($flags & 0x07)) : 0);
		$frames = 0;

		while ($offset < $length)
		{
			$block = ord($data[$offset]);

			if ($block === 0x3B)
			{
				break;
			}

			if ($block === 0x21)
			{
				// Extension: label, then data sub-blocks.
				$offset = $this->skip_sub_blocks($data, $offset + 2);
			}
			else if ($block === 0x2C && $offset + 10 <= $length)
			{
				$frames++;
				$flags = ord($data[$offset + 9]);
				$offset += 10 + (($flags & 0x80) ? 3 * (2 << ($flags & 0x07)) : 0);

				// LZW minimum code size, then image data sub-blocks.
				$offset = $this->skip_sub_blocks($data, $offset + 1);
			}
			else
			{
				break;
			}
		}

		return $frames;
	}

	/**
	 * Offset after a chain of GIF data sub-blocks.
	 *
	 * @param string	$data	GIF file content
	 * @param int		$offset	Offset of the first sub-block
	 * @return int
	 */
	protected function skip_sub_blocks($data, $offset)
	{
		$length = strlen($data);

		while ($offset < $length)
		{
			$size = ord($data[$offset]);
			$offset += 1 + $size;

			if ($size === 0)
			{
				break;
			}
		}

		return $offset;
	}

	/**
	 * Whether the memory left to PHP is enough to hold the given pixels.
	 *
	 * @param int $pixels Pixels of the images held at the same time
	 * @return bool
	 */
	protected function has_memory($pixels)
	{
		$limit = trim((string) ini_get('memory_limit'));

		if ($limit === '' || $limit === '-1')
		{
			return true;
		}

		$bytes = (int) $limit;
		$unit = strtolower(substr($limit, -1));
		$bytes *= ($unit === 'g') ? 1073741824 : (($unit === 'm') ? 1048576 : (($unit === 'k') ? 1024 : 1));

		return $bytes - memory_get_usage() > $pixels * self::BYTES_PER_PIXEL + 2097152;
	}

	/**
	 * Image read with GD.
	 *
	 * @param string	$path	Image file
	 * @param int		$type	Image type
	 * @return resource|\GdImage|false
	 */
	protected function read($path, $type)
	{
		switch ($type)
		{
			case IMAGETYPE_JPEG:
				return @imagecreatefromjpeg($path);

			case IMAGETYPE_PNG:
				return @imagecreatefrompng($path);

			case IMAGETYPE_GIF:
				$image = @imagecreatefromgif($path);
				$size = @getimagesize($path);

				// GD leaves out the empty border around a picture smaller than its canvas: scaled, it would be stretched
				return ($image && $size && imagesx($image) === $size[0] && imagesy($image) === $size[1]) ? $image : false;
		}

		return false;
	}

	/**
	 * Image turned upright according to its EXIF orientation.
	 *
	 * @param resource|\GdImage	$image			Image
	 * @param int				$orientation	EXIF orientation, 1 to 8
	 * @return resource|\GdImage
	 */
	protected function turn_upright($image, $orientation)
	{
		// Mirrored orientations: flip first, then turn like the matching plain orientation.
		if (in_array($orientation, array(2, 4, 5, 7), true))
		{
			imageflip($image, IMG_FLIP_HORIZONTAL);
		}

		$angles = array(3 => 180, 4 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90);

		if (isset($angles[$orientation]))
		{
			$turned = imagerotate($image, $angles[$orientation], 0);

			if ($turned !== false)
			{
				imagedestroy($image);
				$image = $turned;
			}
		}

		return $image;
	}

	/**
	 * Image scaled to the new dimensions, transparency kept.
	 *
	 * @param resource|\GdImage	$image	Image
	 * @param int				$width	New width
	 * @param int				$height	New height
	 * @param int				$type	Image type
	 * @return resource|\GdImage|false
	 */
	protected function scale($image, $width, $height, $type)
	{
		$scaled = imagecreatetruecolor($width, $height);

		if ($scaled === false)
		{
			imagedestroy($image);

			return false;
		}

		if ($type !== IMAGETYPE_JPEG)
		{
			imagealphablending($scaled, false);
			imagesavealpha($scaled, true);
			imagefill($scaled, 0, 0, imagecolorallocatealpha($scaled, 0, 0, 0, 127));
		}

		imagecopyresampled($scaled, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
		imagedestroy($image);

		return $scaled;
	}

	/**
	 * Image encoded again by GD: scaled, turned upright, written in its format with its colour profile put back. Scaled
	 * first, as turning a photo takes a second copy of it in the memory.
	 *
	 * @param string	$path			Image file
	 * @param int		$type			Image type
	 * @param int		$orientation	EXIF orientation to apply, 1 to 8
	 * @param int		$width			Width of the result, once upright
	 * @param int		$height			Height of the result, once upright
	 * @param array		$profile		Blocks of the colour profile (cleaner::clean())
	 * @return string|null Encoded image, checked; null when GD fails
	 */
	protected function encode($path, $type, $orientation, $width, $height, array $profile)
	{
		$image = $this->read($path, $type);

		if ($image === false)
		{
			return null;
		}

		// Orientations 5 to 8 swap width and height.
		list($scaled_width, $scaled_height) = ($orientation >= 5) ? array($height, $width) : array($width, $height);

		if (imagesx($image) !== $scaled_width || imagesy($image) !== $scaled_height)
		{
			$image = $this->scale($image, $scaled_width, $scaled_height, $type);

			if ($image === false)
			{
				return null;
			}
		}

		$image = $this->turn_upright($image, $orientation);

		if ($type === IMAGETYPE_PNG)
		{
			$image = $this->palette($image);
		}

		$written = false;
		ob_start();

		switch ($type)
		{
			case IMAGETYPE_JPEG:
				imageinterlace($image, true);
				$written = imagejpeg($image, null, $this->quality);
			break;

			case IMAGETYPE_PNG:
				imagesavealpha($image, true);
				$written = imagepng($image, null, 9);
			break;

			case IMAGETYPE_GIF:
				$image = $this->gif($image);
				$written = imagegif($image);
			break;
		}

		$bytes = (string) ob_get_clean();
		imagedestroy($image);

		// The comment of GD is removed, then the colour profile, which GD drops without converting the colours, is put
		// back as it was.
		$bytes = $written ? $this->cleaner->clean($bytes, $type, 0, $unused) : null;
		$bytes = ($bytes !== null) ? $this->cleaner->attach_profile($bytes, $type, $profile) : null;

		$check = ($written && $bytes !== null && $bytes !== '') ? @getimagesizefromstring($bytes) : false;

		return ($check !== false && $check[2] === $type && (int) $check[0] === $width && (int) $check[1] === $height) ? $bytes : null;
	}

	/**
	 * True colour image prepared for a GIF, which has no partial transparency: GD writes a black background unless one
	 * colour is declared transparent. That colour replaces the pixels that are at least half transparent.
	 *
	 * @param resource|\GdImage $image
	 * @return resource|\GdImage The prepared image, or the same image
	 */
	protected function gif($image)
	{
		$width = imagesx($image);
		$height = imagesy($image);
		$flat = imageistruecolor($image) ? imagecreatetruecolor($width, $height) : false;

		if ($flat === false)
		{
			return $image;
		}

		$transparent = imagecolorallocate($flat, 255, 0, 255);
		imagefill($flat, 0, 0, $transparent);
		imagecolortransparent($flat, $transparent);

		for ($y = 0; $y < $height; $y++)
		{
			for ($x = 0; $x < $width; $x++)
			{
				$color = imagecolorat($image, $x, $y);

				if (($color >> 24) < 64)
				{
					$color &= 0xFFFFFF;
					imagesetpixel($flat, $x, $y, ($color === $transparent) ? $color - 1 : $color);
				}
			}
		}
		imagedestroy($image);

		return $flat;
	}

	/**
	 * Opaque PNG of 256 colours or fewer turned into a palette PNG, which loses nothing and is much lighter. The colours
	 * are counted and copied pixel by pixel: the conversion of GD (imagetruecolortopalette()) approaches them.
	 *
	 * @param resource|\GdImage $image True colour image
	 * @return resource|\GdImage The palette image, or the same image
	 */
	protected function palette($image)
	{
		$width = imagesx($image);
		$height = imagesy($image);

		if (!imageistruecolor($image) || $width * $height > self::PALETTE_MAX_PIXELS)
		{
			return $image;
		}

		$colors = array();

		for ($y = 0; $y < $height; $y++)
		{
			for ($x = 0; $x < $width; $x++)
			{
				$color = imagecolorat($image, $x, $y);

				// Transparency is kept in true colour.
				if ($color >> 24)
				{
					return $image;
				}

				if (!isset($colors[$color]))
				{
					if (count($colors) === 256)
					{
						return $image;
					}
					$colors[$color] = true;
				}
			}
		}

		$palette = imagecreate($width, $height);

		if ($palette === false)
		{
			return $image;
		}

		foreach ($colors as $color => $unused)
		{
			$colors[$color] = imagecolorallocate($palette, ($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF);
		}

		for ($y = 0; $y < $height; $y++)
		{
			for ($x = 0; $x < $width; $x++)
			{
				imagesetpixel($palette, $x, $y, $colors[imagecolorat($image, $x, $y)]);
			}
		}
		imagedestroy($image);

		return $palette;
	}

	/**
	 * New content written in place of the file. The file keeps its path and rights: an uploaded file must stay where
	 * PHP received it.
	 *
	 * @param string	$path	Image file
	 * @param string	$bytes	New content
	 * @return bool
	 */
	protected function save($path, $bytes)
	{
		$written = @file_put_contents($path, $bytes) === strlen($bytes);
		clearstatcache(true, $path);

		return $written;
	}
}
