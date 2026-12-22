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
 * Byte-level work on image files, without decoding them:
 * - the RGB colour profile (ICC) of a sent image is read, then put into the image drawn again by GD, which drops it
 *   without converting the colours (a wide-gamut photo would look dull);
 * - animations (GIF, WebP) are kept as sent, without their comments and metadata blocks: GD would only keep their
 *   first frame.
 */
class profile
{
	/** @var int Largest colour profile kept, in bytes */
	const ICC_MAX = 65536;

	/** @var array GIF application extensions kept: the loop count of animations */
	const GIF_APPLICATIONS = array('NETSCAPE2.0', 'ANIMEXTS1.0');

	/** @var array WebP chunks kept in an animation */
	const WEBP_KEPT = array('VP8X', 'ANIM', 'ANMF', 'ICCP', 'VP8 ', 'VP8L', 'ALPH');

	/**
	 * RGB colour profile of an image.
	 *
	 * @param string	$bytes	Whole image file
	 * @param int		$type	IMAGETYPE_* of getimagesize()
	 * @return string Profile, empty when there is none, when it is not RGB or when it is too large
	 */
	public static function read($bytes, $type)
	{
		$icc = '';

		if ($type === IMAGETYPE_JPEG)
		{
			$icc = self::jpeg_profile($bytes);
		}
		else if ($type === IMAGETYPE_PNG)
		{
			$icc = self::png_profile($bytes);
		}
		else if ($type === IMAGETYPE_WEBP)
		{
			$chunks = self::webp_chunks($bytes);
			$icc = isset($chunks['ICCP']) ? $chunks['ICCP'] : '';
		}

		// Colour space of the profile header: only RGB profiles fit the RGB images written by GD.
		return (strlen($icc) >= 128 && strlen($icc) <= self::ICC_MAX && substr($icc, 16, 4) === 'RGB ') ? $icc : '';
	}

	/**
	 * Colour profile put into an image written by GD.
	 *
	 * @param string	$bytes	Image written by GD
	 * @param string	$ext	jpg, png or webp
	 * @param string	$icc	Profile
	 * @return string Image with its profile, or unchanged when the profile cannot be put
	 */
	public static function embed($bytes, $ext, $icc)
	{
		if ($icc === '')
		{
			return $bytes;
		}

		switch ($ext)
		{
			case 'jpg':
				return self::jpeg_embed($bytes, $icc);

			case 'png':
				return self::png_embed($bytes, $icc);

			case 'webp':
				return self::webp_embed($bytes, $icc);
		}

		return $bytes;
	}

	/**
	 * Whether a GIF or a WebP is animated.
	 *
	 * @param string	$bytes	Whole image file
	 * @param int		$type	IMAGETYPE_* of getimagesize()
	 * @return bool
	 */
	public static function animated($bytes, $type)
	{
		if ($type === IMAGETYPE_WEBP)
		{
			return isset(self::webp_chunks($bytes)['ANMF']);
		}

		if ($type !== IMAGETYPE_GIF)
		{
			return false;
		}

		self::clean_gif($bytes, $frames);

		return $frames > 1;
	}

	/**
	 * Animation without its comments and metadata blocks.
	 *
	 * @param string	$bytes	Whole image file
	 * @param int		$type	IMAGETYPE_GIF or IMAGETYPE_WEBP
	 * @return string|null Cleaned animation, null when its structure is broken
	 */
	public static function clean_animation($bytes, $type)
	{
		return ($type === IMAGETYPE_GIF) ? self::clean_gif($bytes, $frames) : self::clean_webp($bytes);
	}

	/**
	 * GIF without comments, plain texts nor application extensions other than the loop count; data after its end
	 * removed.
	 *
	 * @param string	$bytes	Whole GIF file
	 * @param int		$frames	Receives the number of frames
	 * @return string|null
	 */
	protected static function clean_gif($bytes, &$frames)
	{
		$frames = 0;
		$length = strlen($bytes);

		if ($length < 13 || !in_array(substr($bytes, 0, 6), array('GIF87a', 'GIF89a'), true))
		{
			return null;
		}

		$flags = ord($bytes[10]);
		$offset = 13 + (($flags & 0x80) ? 3 * (2 << ($flags & 0x07)) : 0);
		$output = substr($bytes, 0, $offset);

		while ($offset < $length)
		{
			$start = $offset;
			$block = ord($bytes[$offset]);

			if ($block === 0x3B)
			{
				return $frames ? $output . "\x3B" : null;
			}

			if ($block === 0x21 && $offset + 2 <= $length)
			{
				$label = ord($bytes[$offset + 1]);
				$offset = self::gif_sub_blocks($bytes, $offset + 2);
				$application = ($label === 0xFF) ? substr($bytes, $start + 3, 11) : '';

				// Graphic control (delay, transparency) and the loop count are kept.
				if ($offset !== null && ($label === 0xF9 || in_array($application, self::GIF_APPLICATIONS, true)))
				{
					$output .= substr($bytes, $start, $offset - $start);
				}
			}
			else if ($block === 0x2C && $offset + 10 <= $length)
			{
				$frames++;
				$flags = ord($bytes[$offset + 9]);
				$offset = self::gif_sub_blocks($bytes, $offset + 11 + (($flags & 0x80) ? 3 * (2 << ($flags & 0x07)) : 0));

				if ($offset !== null)
				{
					$output .= substr($bytes, $start, $offset - $start);
				}
			}
			else
			{
				return null;
			}

			if ($offset === null)
			{
				return null;
			}
		}

		return null;
	}

	/**
	 * Offset after a chain of GIF data sub-blocks.
	 *
	 * @param string	$bytes	Whole GIF file
	 * @param int		$offset	Offset of the first sub-block
	 * @return int|null Null when the chain is cut
	 */
	protected static function gif_sub_blocks($bytes, $offset)
	{
		$length = strlen($bytes);

		while ($offset < $length)
		{
			$size = ord($bytes[$offset]);
			$offset += 1 + $size;

			if ($size === 0)
			{
				return ($offset <= $length) ? $offset : null;
			}
		}

		return null;
	}

	/**
	 * Animated WebP without EXIF, XMP nor unknown chunks; flags of its extended header updated.
	 *
	 * @param string $bytes Whole WebP file
	 * @return string|null
	 */
	protected static function clean_webp($bytes)
	{
		$chunks = self::webp_chunks($bytes, true);

		if (!$chunks || !isset($chunks[0]) || $chunks[0][0] !== 'VP8X')
		{
			return null;
		}

		$body = '';

		foreach ($chunks as $chunk)
		{
			list($type, $raw) = $chunk;

			if (!in_array($type, self::WEBP_KEPT, true))
			{
				continue;
			}

			// EXIF (0x08) and XMP (0x04) flags cleared.
			if ($type === 'VP8X' && strlen($raw) >= 9)
			{
				$raw[8] = chr(ord($raw[8]) & ~0x0C & 0xFF);
			}
			$body .= $raw;
		}

		return 'RIFF' . pack('V', strlen($body) + 4) . 'WEBP' . $body;
	}

	/**
	 * Chunks of a WebP.
	 *
	 * @param string	$bytes	Whole WebP file
	 * @param bool		$list	Whole chunks in their order (type, bytes) instead of data by type
	 * @return array
	 */
	protected static function webp_chunks($bytes, $list = false)
	{
		$chunks = array();

		if (strlen($bytes) < 20 || strncmp($bytes, 'RIFF', 4) !== 0 || substr($bytes, 8, 4) !== 'WEBP')
		{
			return $chunks;
		}

		$length = min(strlen($bytes), 8 + unpack('V', substr($bytes, 4, 4))[1]);
		$offset = 12;

		while ($offset + 8 <= $length)
		{
			$type = substr($bytes, $offset, 4);
			$size = unpack('V', substr($bytes, $offset + 4, 4))[1];

			if ($offset + 8 + $size > $length)
			{
				break;
			}

			if ($list)
			{
				$chunks[] = array($type, substr($bytes, $offset, 8 + $size + ($size & 1)));
			}
			else if (!isset($chunks[$type]))
			{
				$chunks[$type] = substr($bytes, $offset + 8, $size);
			}
			$offset += 8 + $size + ($size & 1);
		}

		return $chunks;
	}

	/**
	 * Colour profile of a JPEG: the APP2 ICC_PROFILE segments put together in their order.
	 *
	 * @param string $bytes Whole JPEG file
	 * @return string
	 */
	protected static function jpeg_profile($bytes)
	{
		$length = strlen($bytes);
		$offset = 2;
		$parts = array();

		while ($offset + 4 <= $length && $bytes[$offset] === "\xFF")
		{
			$marker = ord($bytes[$offset + 1]);
			$size = unpack('n', substr($bytes, $offset + 2, 2))[1];

			if ($marker === 0xDA || $size < 2)
			{
				break;
			}

			if ($marker === 0xE2 && $size > 16 && substr($bytes, $offset + 4, 12) === "ICC_PROFILE\0")
			{
				$parts[ord($bytes[$offset + 16])] = substr($bytes, $offset + 18, $size - 16);
			}
			$offset += 2 + $size;
		}

		ksort($parts);

		return implode('', $parts);
	}

	/**
	 * Colour profile of a PNG: the iCCP chunk, inflated.
	 *
	 * @param string $bytes Whole PNG file
	 * @return string
	 */
	protected static function png_profile($bytes)
	{
		$offset = 8;
		$length = strlen($bytes);

		while ($offset + 12 <= $length)
		{
			$size = unpack('N', substr($bytes, $offset, 4))[1];
			$type = substr($bytes, $offset + 4, 4);

			if ($type === 'IDAT' || $type === 'IEND' || $size > $length - $offset - 12)
			{
				break;
			}

			if ($type === 'iCCP')
			{
				$data = substr($bytes, $offset + 8, $size);
				$separator = strpos($data, "\0");
				$icc = ($separator !== false && function_exists('gzuncompress')) ? @gzuncompress((string) substr($data, $separator + 2), self::ICC_MAX) : false;

				return is_string($icc) ? $icc : '';
			}
			$offset += $size + 12;
		}

		return '';
	}

	/**
	 * Profile written as APP2 segments right after the JFIF header that GD writes first.
	 *
	 * @param string	$bytes	JPEG written by GD
	 * @param string	$icc	Profile
	 * @return string
	 */
	protected static function jpeg_embed($bytes, $icc)
	{
		$parts = str_split($icc, 65519);
		$segments = '';

		foreach ($parts as $index => $part)
		{
			$segments .= "\xFF\xE2" . pack('n', strlen($part) + 16) . "ICC_PROFILE\0" . chr($index + 1) . chr(count($parts)) . $part;
		}

		$offset = 2;

		if (substr($bytes, 2, 2) === "\xFF\xE0")
		{
			$offset += 2 + unpack('n', substr($bytes, 4, 2))[1];
		}

		return substr($bytes, 0, $offset) . $segments . substr($bytes, $offset);
	}

	/**
	 * Profile written as an iCCP chunk right after IHDR.
	 *
	 * @param string	$bytes	PNG written by GD
	 * @param string	$icc	Profile
	 * @return string
	 */
	protected static function png_embed($bytes, $icc)
	{
		if (substr($bytes, 12, 4) !== 'IHDR' || !function_exists('gzcompress'))
		{
			return $bytes;
		}

		$chunk = 'iCCP' . "ICC profile\0\0" . gzcompress($icc, 9);

		return substr($bytes, 0, 33) . pack('N', strlen($chunk) - 4) . $chunk . pack('N', crc32($chunk)) . substr($bytes, 33);
	}

	/**
	 * Profile written as an ICCP chunk; a simple WebP gets the extended header that announces it.
	 *
	 * @param string	$bytes	WebP written by GD
	 * @param string	$icc	Profile
	 * @return string
	 */
	protected static function webp_embed($bytes, $icc)
	{
		$size = @getimagesizefromstring($bytes);
		$first = substr($bytes, 12, 4);
		$chunk = 'ICCP' . pack('V', strlen($icc)) . $icc . ((strlen($icc) & 1) ? "\0" : '');
		$chunks = (string) substr($bytes, 12);

		if ($size === false)
		{
			return $bytes;
		}

		if ($first === 'VP8X')
		{
			$header = substr($chunks, 0, 18);
			$header[8] = chr(ord($header[8]) | 0x20);
			$body = $header . $chunk . substr($chunks, 18);
		}
		else if ($first === 'VP8 ' || $first === 'VP8L')
		{
			// Alpha used: last bit of the 32-bit header that follows the signature byte of a lossless image.
			$alpha = $first === 'VP8L' && strlen($bytes) >= 25 && ((unpack('V', substr($bytes, 21, 4))[1] >> 28) & 1);
			$header = 'VP8X' . pack('V', 10) . chr(0x20 | ($alpha ? 0x10 : 0)) . "\0\0\0"
				. substr(pack('V', $size[0] - 1), 0, 3) . substr(pack('V', $size[1] - 1), 0, 3);
			$body = $header . $chunk . $chunks;
		}
		else
		{
			return $bytes;
		}

		return 'RIFF' . pack('V', strlen($body) + 4) . 'WEBP' . $body;
	}
}
