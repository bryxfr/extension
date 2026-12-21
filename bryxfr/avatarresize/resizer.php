<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\avatarresize;

/**
 * Image work of the extension, with PHP's GD library only.
 *
 * An image is turned upright (orientation of phone photos), scaled down to fit the largest dimensions and written again
 * in the same format. Writing it again drops every metadata block (EXIF with GPS position and camera, XMP, IPTC,
 * comments, embedded thumbnails). Animated images are never touched: GD would keep only their first frame.
 */
class resizer
{
	/** Results of process(). */
	public const UNCHANGED = 0;
	public const DONE = 1;
	public const SKIPPED = 2;

	/** Image types handled, as returned by getimagesize(). */
	public const TYPES = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP);

	/** Bytes of memory used by GD per pixel of a true colour image, with a margin. */
	public const BYTES_PER_PIXEL = 6;

	/** @var int JPEG and WebP quality, 1 to 100 */
	protected $quality;

	/** @var int Largest source image handled, in pixels */
	protected $max_pixels;

	/**
	 * Constructor
	 *
	 * @param int $quality		JPEG and WebP quality, 1 to 100
	 * @param int $max_pixels	Largest source image handled, in pixels
	 */
	public function __construct($quality, $max_pixels)
	{
		$this->quality = max(1, min(100, (int) $quality));
		$this->max_pixels = max(1, (int) $max_pixels);
	}

	/**
	 * Processes an image file in place.
	 *
	 * @param string	$path		Image file
	 * @param int		$max_width	Largest width, 0 for no limit
	 * @param int		$max_height	Largest height, 0 for no limit
	 * @param bool		$always		Write the image again even when it has the right size and orientation, to drop
	 *								its metadata
	 * @return int UNCHANGED (nothing to do or not an image handled here), DONE, or SKIPPED (too large for this server,
	 *             animated, unreadable or not written)
	 */
	public function process($path, $max_width, $max_height, $always)
	{
		$info = @getimagesize($path);

		if ($info === false || !in_array($info[2], self::TYPES, true) || !$this->is_supported($info[2]))
		{
			return self::UNCHANGED;
		}

		list($width, $height, $type) = $info;
		$orientation = ($type === IMAGETYPE_JPEG) ? $this->jpeg_orientation($path) : 1;

		// Orientations 5 to 8 swap width and height.
		$upright_width = ($orientation >= 5) ? $height : $width;
		$upright_height = ($orientation >= 5) ? $width : $height;
		list($new_width, $new_height) = $this->fit($upright_width, $upright_height, (int) $max_width, (int) $max_height);

		$resize = $new_width !== $upright_width || $new_height !== $upright_height;

		if (!$resize && $orientation === 1 && !$always)
		{
			return self::UNCHANGED;
		}

		if ($width * $height > $this->max_pixels || $this->is_animated($path, $type) || !$this->has_memory($width * $height + $new_width * $new_height))
		{
			return self::SKIPPED;
		}

		$image = $this->read($path, $type);

		if ($image === false)
		{
			return self::SKIPPED;
		}

		$image = $this->turn_upright($image, $orientation);

		if ($resize)
		{
			$image = $this->scale($image, $new_width, $new_height, $type);
		}

		$written = ($image !== false) && $this->write($image, $path, $type, $new_width, $new_height);

		if ($image !== false)
		{
			imagedestroy($image);
		}

		return $written ? self::DONE : self::SKIPPED;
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
	 * Orientation of a JPEG photo (EXIF tag 0x0112, 1 to 8), 1 when absent or unreadable.
	 *
	 * Only the first segments of the file are read: the EXIF block comes right after the start of the image.
	 *
	 * @param string $path JPEG file
	 * @return int
	 */
	public function jpeg_orientation($path)
	{
		$data = @file_get_contents($path, false, null, 0, 131072);

		if (!is_string($data) || strncmp($data, "\xFF\xD8", 2) !== 0)
		{
			return 1;
		}

		$offset = 2;
		$length = strlen($data);

		// Walk the segments until the EXIF block (APP1) or the image data.
		while ($offset + 4 <= $length && $data[$offset] === "\xFF")
		{
			$marker = ord($data[$offset + 1]);
			$size = unpack('n', substr($data, $offset + 2, 2))[1];

			if ($marker === 0xDA || $size < 2)
			{
				break;
			}

			if ($marker === 0xE1 && substr($data, $offset + 4, 6) === "Exif\0\0")
			{
				return $this->tiff_orientation((string) substr($data, $offset + 10, $size - 8));
			}

			$offset += 2 + $size;
		}

		return 1;
	}

	/**
	 * Orientation tag of the first directory of a TIFF block (the content of the EXIF segment).
	 *
	 * @param string $tiff TIFF block
	 * @return int
	 */
	protected function tiff_orientation($tiff)
	{
		$order = substr($tiff, 0, 2);

		if ($order !== 'II' && $order !== 'MM')
		{
			return 1;
		}

		$short = ($order === 'II') ? 'v' : 'n';
		$long = ($order === 'II') ? 'V' : 'N';

		if (strlen($tiff) < 8)
		{
			return 1;
		}

		$directory = unpack($long, substr($tiff, 4, 4))[1];

		if ($directory + 2 > strlen($tiff))
		{
			return 1;
		}

		$entries = unpack($short, substr($tiff, $directory, 2))[1];

		for ($i = 0; $i < $entries; $i++)
		{
			$entry = $directory + 2 + 12 * $i;

			if ($entry + 12 > strlen($tiff))
			{
				break;
			}

			if (unpack($short, substr($tiff, $entry, 2))[1] === 0x0112)
			{
				$value = unpack($short, substr($tiff, $entry + 8, 2))[1];

				return ($value >= 1 && $value <= 8) ? $value : 1;
			}
		}

		return 1;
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

			case IMAGETYPE_WEBP:
				return defined('IMG_WEBP') && ($types & IMG_WEBP);
		}

		return false;
	}

	/**
	 * Whether a GIF has several frames or a WebP holds an animation.
	 *
	 * @param string	$path	Image file
	 * @param int		$type	Image type
	 * @return bool
	 */
	protected function is_animated($path, $type)
	{
		if ($type === IMAGETYPE_WEBP)
		{
			// Extended WebP header (VP8X): animation flag in the byte after the chunk size.
			$header = (string) @file_get_contents($path, false, null, 0, 21);

			return substr($header, 12, 4) === 'VP8X' && (ord(substr($header, 20, 1)) & 0x02);
		}

		if ($type !== IMAGETYPE_GIF)
		{
			return false;
		}

		return $this->gif_frames((string) @file_get_contents($path)) > 1;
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
				return @imagecreatefromgif($path);

			case IMAGETYPE_WEBP:
				return @imagecreatefromwebp($path);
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
	 * Image written in place of the file, in its format. The file is only replaced once the new image is checked.
	 *
	 * @param resource|\GdImage	$image	Image
	 * @param string			$path	Image file
	 * @param int				$type	Image type
	 * @param int				$width	Expected width
	 * @param int				$height	Expected height
	 * @return bool
	 */
	protected function write($image, $path, $type, $width, $height)
	{
		$temporary = @tempnam(dirname($path), 'bryxfr_avatarresize_');

		if ($temporary === false)
		{
			return false;
		}

		switch ($type)
		{
			case IMAGETYPE_JPEG:
				imageinterlace($image, true);
				$written = imagejpeg($image, $temporary, $this->quality);
			break;

			case IMAGETYPE_PNG:
				imagesavealpha($image, true);
				$written = imagepng($image, $temporary, 9);
			break;

			case IMAGETYPE_GIF:
				$written = imagegif($image, $temporary);
			break;

			default:
				imagesavealpha($image, true);
				$written = imagewebp($image, $temporary, $this->quality);
			break;
		}

		$check = $written ? @getimagesize($temporary) : false;
		$valid = $check !== false && $check[2] === $type && (int) $check[0] === imagesx($image) && (int) $check[1] === imagesy($image);

		// The file keeps its path and rights: an uploaded file must stay where PHP received it.
		$replaced = $valid && @file_put_contents($path, (string) @file_get_contents($temporary)) !== false;
		@unlink($temporary);
		clearstatcache(true, $path);

		return $replaced;
	}
}
