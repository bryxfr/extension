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
 * Checks a sent image and draws it again with GD: what is kept holds only pixels and the colour profile, without
 * metadata nor anything hidden in the original file. Photos are turned upright, large images made smaller and, when
 * GD can write it, every still image is converted to WebP, much lighter. Animations are kept as sent, only cleaned
 * of their comments and metadata: GD would keep their first frame alone.
 */
class processor
{
	/** @var int Most pixels read, to keep memory use bounded */
	const MAX_PIXELS = 16000000;

	/** @var int Longest side read */
	const MAX_SIDE = 8000;

	/** @var int Memory taken by a pixel while an image is read, made smaller and turned */
	const BYTES_PER_PIXEL = 13;

	/** @var int Quality of JPEG images */
	const QUALITY = 85;

	/** @var int Quality of WebP images */
	const WEBP_QUALITY = 82;

	/** @var array Format kept for each image type */
	const FORMATS = array(
		IMAGETYPE_JPEG	=> 'jpg',
		IMAGETYPE_PNG	=> 'png',
		IMAGETYPE_GIF	=> 'gif',
		IMAGETYPE_WEBP	=> 'webp',
	);

	/**
	 * Whether PHP has GD, without which images cannot be read.
	 *
	 * @return bool
	 */
	public static function supported()
	{
		return function_exists('imagecreatefromstring');
	}

	/**
	 * Whether GD can write WebP images on this server.
	 *
	 * @return bool
	 */
	public static function webp_supported()
	{
		return function_exists('imagewebp') && defined('IMG_WEBP') && (imagetypes() & IMG_WEBP);
	}

	/**
	 * Size given by a setting of PHP, such as 128M.
	 *
	 * @param string $name
	 * @return int Bytes, zero or less when there is no limit
	 */
	public static function ini_bytes($name)
	{
		$value = trim((string) ini_get($name));
		$units = array('k' => 1024, 'm' => 1048576, 'g' => 1073741824);
		$unit = strtolower(substr($value, -1));

		return (int) $value * (isset($units[$unit]) ? $units[$unit] : 1);
	}

	/**
	 * Reads, checks and encodes an image again.
	 *
	 * @param string	$file		Sent file
	 * @param int		$max_side	Longest side kept, 0 to keep the size
	 * @param bool		$webp		Convert still images to WebP when GD can write it
	 * @return array data, ext, width, height
	 * @throws \RuntimeException When the image is refused: a language key, and the longest side allowed as its code
	 */
	public function process($file, $max_side, $webp = true)
	{
		$bytes = (string) @file_get_contents($file);
		$info = @getimagesizefromstring($bytes);

		if ($info === false || !isset(self::FORMATS[$info[2]]) || ($info[2] === IMAGETYPE_WEBP && !function_exists('imagecreatefromwebp')))
		{
			throw new \RuntimeException('BRYXFR_POSTTOOLKIT_IMAGES_INVALID');
		}

		list($width, $height, $type) = $info;

		if ($width < 1 || $height < 1 || $width > self::MAX_SIDE || $height > self::MAX_SIDE || $width * $height > self::MAX_PIXELS)
		{
			throw new \RuntimeException('BRYXFR_POSTTOOLKIT_IMAGES_TOO_WIDE', self::MAX_SIDE);
		}

		// Animations are kept as sent, at their size, cleaned of their comments and metadata.
		if (profile::animated($bytes, $type))
		{
			if ($max_side > 0 && max($width, $height) > $max_side)
			{
				throw new \RuntimeException('BRYXFR_POSTTOOLKIT_IMAGES_ANIMATION_WIDE', (int) $max_side);
			}

			$data = profile::clean_animation($bytes, $type);

			if ($data === null)
			{
				throw new \RuntimeException('BRYXFR_POSTTOOLKIT_IMAGES_INVALID');
			}

			return array('data' => $data, 'ext' => self::FORMATS[$type], 'width' => $width, 'height' => $height);
		}

		// GD shows a CMYK photo almost black when it does not bear the mark of Adobe
		if ($type === IMAGETYPE_JPEG && isset($info['channels']) && $info['channels'] === 4 && strpos($bytes, "\xFF\xEE\x00\x0EAdobe") === false)
		{
			throw new \RuntimeException('BRYXFR_POSTTOOLKIT_IMAGES_INVALID');
		}

		self::make_room($width * $height);

		$icc = profile::read($bytes, $type);
		$image = self::decode($file, $bytes, $type);
		unset($bytes);

		if ($image === false)
		{
			throw new \RuntimeException('BRYXFR_POSTTOOLKIT_IMAGES_INVALID');
		}

		if ($type === IMAGETYPE_PNG && imagecolortransparent($image) >= 0)
		{
			$image = self::clear($image);
		}

		$ext = ($webp && self::webp_supported()) ? 'webp' : self::FORMATS[$type];
		$image = self::shrink($image, (int) $max_side, self::FORMATS[$type]);

		// Turned once smaller: turning a photo takes a second copy of it in the memory
		if ($type === IMAGETYPE_JPEG)
		{
			$image = self::upright($image, self::orientation($file));
		}

		$data = self::encode($image, $ext);
		$result = array(
			'data'		=> ($data !== '') ? profile::embed($data, $ext, $icc) : '',
			'ext'		=> $ext,
			'width'		=> imagesx($image),
			'height'	=> imagesy($image),
		);
		imagedestroy($image);

		if ($result['data'] === '')
		{
			throw new \RuntimeException('BRYXFR_POSTTOOLKIT_IMAGES_INVALID');
		}

		return $result;
	}

	/**
	 * Raises the memory limit of this page when an image needs more: PHP would stop in the middle.
	 *
	 * @param int $pixels
	 * @return void
	 */
	protected static function make_room($pixels)
	{
		$limit = self::ini_bytes('memory_limit');
		$needed = memory_get_usage(true) + $pixels * self::BYTES_PER_PIXEL + 16777216;

		if ($limit > 0 && $limit < $needed)
		{
			@ini_set('memory_limit', (string) $needed);
		}
	}

	/**
	 * Reads an image with GD. PHP 7.2 does not recognise WebP in imagecreatefromstring(), only in its own function.
	 *
	 * @param string	$file	Sent file
	 * @param string	$bytes	Its content
	 * @param int		$type	IMAGETYPE_* constant
	 * @return resource|false
	 */
	protected static function decode($file, $bytes, $type)
	{
		if ($type !== IMAGETYPE_WEBP)
		{
			return @imagecreatefromstring($bytes);
		}

		// GD may stop PHP on a damaged WebP. One that was cut off is known beforehand: its length is in its header.
		$length = unpack('V', substr($bytes, 4, 4));

		return strlen($bytes) >= $length[1] + 8 ? @imagecreatefromwebp($file) : false;
	}

	/**
	 * Turns the transparent colour of a PNG without alpha channel into real transparency, which WebP and a smaller size
	 * keep.
	 *
	 * @param resource $image
	 * @return resource
	 */
	protected static function clear($image)
	{
		$width = imagesx($image);
		$height = imagesy($image);
		$copy = imagecreatetruecolor($width, $height);
		imagealphablending($copy, false);
		imagesavealpha($copy, true);
		imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 0, 0, 0, 127));

		// GD leaves the pixels of the transparent colour out of the copy
		imagecopy($copy, $image, 0, 0, 0, 0, $width, $height);
		imagedestroy($image);

		return $copy;
	}

	/**
	 * Makes the image smaller when its longest side is over the limit, keeping transparency.
	 *
	 * @param resource	$image
	 * @param int		$max_side
	 * @param string	$ext
	 * @return resource
	 */
	protected static function shrink($image, $max_side, $ext)
	{
		$width = imagesx($image);
		$height = imagesy($image);

		if ($max_side < 1 || max($width, $height) <= $max_side)
		{
			return $image;
		}

		$ratio = $max_side / max($width, $height);
		$new_width = max(1, (int) round($width * $ratio));
		$new_height = max(1, (int) round($height * $ratio));
		$resized = imagecreatetruecolor($new_width, $new_height);

		if ($ext === 'gif')
		{
			$transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
			imagecolortransparent($resized, $transparent);
			imagefill($resized, 0, 0, $transparent);
		}
		else if ($ext !== 'jpg')
		{
			imagealphablending($resized, false);
			imagesavealpha($resized, true);
			imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
		}

		imagecopyresampled($resized, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
		imagedestroy($image);

		return $resized;
	}

	/**
	 * Encodes the image in its format.
	 *
	 * @param resource	$image
	 * @param string	$ext
	 * @return string
	 */
	protected static function encode($image, $ext)
	{
		ob_start();

		switch ($ext)
		{
			case 'jpg':
				imageinterlace($image, true);
				imagejpeg($image, null, self::QUALITY);
			break;

			case 'png':
				imagesavealpha($image, true);
				imagepng($image, null, 6);
			break;

			case 'gif':
				imagegif($image);
			break;

			case 'webp':
				if (!imageistruecolor($image))
				{
					imagepalettetotruecolor($image);
				}
				imagesavealpha($image, true);
				imagewebp($image, null, self::WEBP_QUALITY);
			break;
		}

		return (string) ob_get_clean();
	}

	/**
	 * Turns a photo the way its camera recorded it, since the record itself is not kept.
	 *
	 * @param resource	$image
	 * @param int		$orientation	EXIF orientation, 1 to 8
	 * @return resource
	 */
	protected static function upright($image, $orientation)
	{
		$rotations = array(3 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90);

		if (isset($rotations[$orientation]))
		{
			$rotated = imagerotate($image, $rotations[$orientation], 0);
			if ($rotated !== false)
			{
				imagedestroy($image);
				$image = $rotated;
			}
		}

		if (in_array($orientation, array(2, 5, 7), true))
		{
			imageflip($image, IMG_FLIP_HORIZONTAL);
		}
		else if ($orientation === 4)
		{
			imageflip($image, IMG_FLIP_VERTICAL);
		}

		return $image;
	}

	/**
	 * EXIF orientation of a JPEG file, read from its first segments without the exif extension of PHP.
	 *
	 * @param string $file
	 * @return int 1 (upright) to 8
	 */
	protected static function orientation($file)
	{
		$data = (string) @file_get_contents($file, false, null, 0, 131072);
		$length = strlen($data);
		$position = 2;

		if (substr($data, 0, 2) !== "\xFF\xD8")
		{
			return 1;
		}

		while ($position + 4 <= $length && $data[$position] === "\xFF")
		{
			$marker = ord($data[$position + 1]);
			$size = unpack('n', substr($data, $position + 2, 2))[1];

			if ($marker === 0xE1 && $size > 8 && substr($data, $position + 4, 6) === "Exif\0\0")
			{
				return self::exif_orientation(substr($data, $position + 10, $size - 8));
			}

			// Start of the image data: no EXIF segment before it
			if ($marker === 0xDA || $size < 2)
			{
				break;
			}

			$position += 2 + $size;
		}

		return 1;
	}

	/**
	 * Orientation tag of the first EXIF directory.
	 *
	 * @param string $tiff EXIF data, from its TIFF header
	 * @return int
	 */
	protected static function exif_orientation($tiff)
	{
		$order = (string) substr($tiff, 0, 2);
		if ($order !== 'II' && $order !== 'MM')
		{
			return 1;
		}

		$short = $order === 'II' ? 'v' : 'n';
		$long = $order === 'II' ? 'V' : 'N';
		$length = strlen($tiff);

		if ($length < 8)
		{
			return 1;
		}

		$directory = unpack($long, substr($tiff, 4, 4))[1];
		if ($directory + 2 > $length)
		{
			return 1;
		}

		$entries = unpack($short, substr($tiff, $directory, 2))[1];
		for ($i = 0; $i < $entries; $i++)
		{
			$entry = $directory + 2 + $i * 12;
			if ($entry + 12 > $length)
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
}
