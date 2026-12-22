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

/**
 * Lossless metadata removal: the blocks of an image file are read and only those needed to display it are copied.
 * Nothing is decoded or encoded again, so the image keeps its quality and never gets heavier.
 *
 * Kept: the image data, its colours (ICC profile up to ICC_MAX, gamma and chromaticities, sRGB and cICP of a PNG),
 * transparency and animation. Removed: EXIF (GPS position, camera, date taken), XMP, IPTC, comments, texts, embedded
 * thumbnails, software blocks and any data after the end of the image. The EXIF orientation of a photo can be written
 * back alone, so that the image is still displayed the right way up.
 */
class cleaner
{
	/** Largest colour profile kept, in bytes (sRGB and Display P3 profiles are under 4 KiB). */
	public const ICC_MAX = 16384;

	/**
	 * JPEG segments needed to decode the image: frame headers (SOF0 to SOF15 but JPG), Huffman tables (DHT), arithmetic
	 * coding (DAC), quantization tables (DQT), number of lines (DNL) and restart interval (DRI).
	 */
	public const JPEG_KEPT = array(
		0xC0, 0xC1, 0xC2, 0xC3, 0xC4, 0xC5, 0xC6, 0xC7, 0xC9, 0xCA, 0xCB, 0xCC, 0xCD, 0xCE, 0xCF, 0xDB, 0xDC, 0xDD,
	);

	/**
	 * PNG chunks kept, with the size bounds of their data. A chunk of another size, or repeated when it may only appear
	 * once, is removed. IDAT, fcTL and fdAT may be repeated (image data, animation frames).
	 */
	public const PNG_KEPT = array(
		'IHDR' => array(13, 13), 'PLTE' => array(3, 768), 'IDAT' => null, 'IEND' => array(0, 0), 'tRNS' => array(1, 256),
		'gAMA' => array(4, 4), 'cHRM' => array(32, 32), 'sRGB' => array(1, 1), 'iCCP' => array(3, 0x7FFFFFFF),
		'sBIT' => array(1, 4), 'bKGD' => array(1, 6), 'pHYs' => array(9, 9), 'cICP' => array(4, 4),
		'mDCv' => array(24, 24), 'cLLi' => array(8, 8), 'acTL' => array(8, 8), 'fcTL' => null, 'fdAT' => null,
	);

	/** WebP chunks kept: image data, alpha, extended header, animation and colour profile. */
	public const WEBP_KEPT = array('VP8 ', 'VP8L', 'VP8X', 'ALPH', 'ANIM', 'ANMF', 'ICCP');

	/** GIF application extensions kept: the loop count of animations. */
	public const GIF_APPLICATIONS = array('NETSCAPE2.0', 'ANIMEXTS1.0');

	/**
	 * Image without its metadata.
	 *
	 * @param string	$bytes			Whole image file
	 * @param int		$type			IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF or IMAGETYPE_WEBP
	 * @param int		$orientation	EXIF orientation written back alone (2 to 8), or 0
	 * @param array		$found			Receives what was read: 'profile' (blocks of the colour profile, ready to be put
	 *									back after a new encoding), 'animated', 'components' (of a JPEG), 'adobe' (Adobe
	 *									header of a JPEG), 'width' and 'height' (of the first JPEG frame header)
	 * @return string|null Cleaned image, null when its structure cannot be read to the end
	 */
	public function clean($bytes, $type, $orientation, &$found)
	{
		$found = array('profile' => array(), 'animated' => false, 'components' => 0, 'adobe' => false, 'width' => 0, 'height' => 0);
		$orientation = ($orientation >= 2 && $orientation <= 8) ? (int) $orientation : 0;

		switch ($type)
		{
			case IMAGETYPE_JPEG:
				return $this->clean_jpeg((string) $bytes, $orientation, $found);

			case IMAGETYPE_PNG:
				return $this->clean_png((string) $bytes, $orientation, $found);

			case IMAGETYPE_GIF:
				return $this->clean_gif((string) $bytes, $found);

			case IMAGETYPE_WEBP:
				return $this->clean_webp((string) $bytes, $found);
		}

		return null;
	}

	/**
	 * EXIF orientation of a JPEG or a PNG (1 to 8), 0 when absent or unreadable.
	 *
	 * @param string	$bytes	Whole image file
	 * @param int		$type	Image type
	 * @return int
	 */
	public function orientation($bytes, $type)
	{
		if ($type === IMAGETYPE_JPEG)
		{
			$segments = $this->jpeg_segments((string) $bytes);

			foreach ($segments === null ? array() : $segments['segments'] as list($marker, $segment))
			{
				if ($marker === 0xE1 && substr($segment, 4, 6) === "Exif\0\0")
				{
					return $this->tiff_orientation((string) substr($segment, 10));
				}
			}
		}
		else if ($type === IMAGETYPE_PNG)
		{
			foreach ((array) $this->png_chunks((string) $bytes) as list($chunk, $data))
			{
				if ($chunk === 'eXIf')
				{
					return $this->tiff_orientation((string) substr($data, 8, -4));
				}
			}
		}

		return 0;
	}

	/**
	 * Colour profile put back into an image written again by GD, which drops it without converting the colours.
	 *
	 * @param string	$bytes		Image written by GD
	 * @param int		$type		Image type
	 * @param array		$profile	Blocks of the profile, from clean()
	 * @return string|null Image with its profile, null when it cannot be put back
	 */
	public function attach_profile($bytes, $type, array $profile)
	{
		if ($profile === array())
		{
			return $bytes;
		}

		if ($type === IMAGETYPE_JPEG)
		{
			$jpeg = $this->jpeg_segments((string) $bytes);

			if ($jpeg === null)
			{
				return null;
			}

			// The profile goes right after the JFIF header that GD writes first.
			$output = "\xFF\xD8";
			$attached = false;

			foreach ($jpeg['segments'] as list($marker, $segment))
			{
				if (!$attached && $marker !== 0xE0)
				{
					$output .= implode('', $profile);
					$attached = true;
				}
				$output .= $segment;
			}

			return $output . "\xFF\xD9";
		}

		if ($type === IMAGETYPE_PNG)
		{
			$chunks = $this->png_chunks((string) $bytes);

			if ($chunks === null)
			{
				return null;
			}

			// One colour space only: the chunks GD may write are replaced by the original ones, right after IHDR.
			$output = substr($bytes, 0, 8);

			foreach ($chunks as list($chunk, $data))
			{
				if (!in_array($chunk, array('iCCP', 'sRGB', 'gAMA', 'cHRM', 'cICP', 'mDCv', 'cLLi'), true))
				{
					$output .= $data . ($chunk === 'IHDR' ? implode('', $profile) : '');
				}
			}

			return $output;
		}

		if ($type === IMAGETYPE_WEBP)
		{
			return $this->webp_attach_profile((string) $bytes, $profile[0]);
		}

		return ($type === IMAGETYPE_GIF) ? $bytes : null;
	}

	/**
	 * ICC profile put into a WebP written by GD. A simple WebP (VP8 or VP8L alone) gets the extended header (VP8X)
	 * that announces the profile.
	 *
	 * @param string	$bytes	WebP written by GD
	 * @param string	$icc	ICCP chunk
	 * @return string|null
	 */
	protected function webp_attach_profile($bytes, $icc)
	{
		$size = @getimagesizefromstring($bytes);

		if ($size === false || strncmp($bytes, 'RIFF', 4) !== 0 || substr($bytes, 8, 4) !== 'WEBP')
		{
			return null;
		}

		$first = substr($bytes, 12, 4);
		$chunks = (string) substr($bytes, 12);

		if ($first === 'VP8X')
		{
			// Extended header already there: ICC flag set, profile right after it.
			$header = substr($chunks, 0, 18);
			$header[8] = chr(ord($header[8]) | 0x20);
			$body = $header . $icc . substr($chunks, 18);
		}
		else if ($first === 'VP8 ' || $first === 'VP8L')
		{
			// Alpha used: last bit of the 32-bit header that follows the signature byte of a lossless image.
			$alpha = $first === 'VP8L' && strlen($bytes) >= 25 && (unpack('V', substr($bytes, 21, 4))[1] >> 28) & 1;
			$width = $size[0] - 1;
			$height = $size[1] - 1;
			$header = 'VP8X' . pack('V', 10) . chr(0x20 | ($alpha ? 0x10 : 0)) . "\0\0\0"
				. substr(pack('V', $width), 0, 3) . substr(pack('V', $height), 0, 3);
			$body = $header . $icc . $chunks;
		}
		else
		{
			return null;
		}

		return 'RIFF' . pack('V', strlen($body) + 4) . 'WEBP' . $body;
	}

	/**
	 * JPEG without metadata. The first JFIF header is kept without its thumbnail, the colour profile and the Adobe
	 * header (colour transform) are kept, every other application segment and comment is removed.
	 *
	 * @param string	$bytes			Whole JPEG file
	 * @param int		$orientation	Orientation written back alone, or 0
	 * @param array		$found			See clean()
	 * @return string|null
	 */
	protected function clean_jpeg($bytes, $orientation, &$found)
	{
		$jpeg = $this->jpeg_segments($bytes);

		if ($jpeg === null)
		{
			return null;
		}

		$profile = array();
		$jfif = '';
		$adobe = '';
		$body = '';

		foreach ($jpeg['segments'] as list($marker, $segment))
		{
			if ($marker === 0xE0 && $jfif === '' && strlen($segment) >= 18 && substr($segment, 4, 5) === "JFIF\0")
			{
				// Version, density and units, without the thumbnail.
				$jfif = "\xFF\xE0\x00\x10" . substr($segment, 4, 12) . "\x00\x00";
			}
			else if ($marker === 0xE2 && substr($segment, 4, 12) === "ICC_PROFILE\0")
			{
				$profile[] = $segment;
			}
			else if ($marker === 0xEE && $adobe === '' && strlen($segment) >= 16 && substr($segment, 4, 5) === 'Adobe')
			{
				$adobe = "\xFF\xEE\x00\x0E" . substr($segment, 4, 12);
				$found['adobe'] = true;
			}
			else if ($marker === 0xDA || $this->jpeg_kept($marker, $segment))
			{
				// Frame header: number of components and dimensions of the image decoded by libjpeg.
				if ($marker !== 0xC4 && $marker !== 0xCC && $marker >= 0xC0 && $marker <= 0xCF && strlen($segment) >= 10 && !$found['components'])
				{
					$found['height'] = unpack('n', substr($segment, 5, 2))[1];
					$found['width'] = unpack('n', substr($segment, 7, 2))[1];
					$found['components'] = ord($segment[9]);
				}
				$body .= $segment;
			}
		}

		// A profile too large is removed, as it could not be put back after a new encoding.
		$found['profile'] = (strlen(implode('', $profile)) <= self::ICC_MAX) ? $profile : array();
		$exif = '';

		if ($orientation)
		{
			$tiff = $this->tiff($orientation);
			$exif = "\xFF\xE1" . pack('n', strlen($tiff) + 8) . "Exif\0\0" . $tiff;
		}

		return "\xFF\xD8" . $jfif . $exif . implode('', $found['profile']) . $adobe . $body . "\xFF\xD9";
	}

	/**
	 * Whether a JPEG segment is needed to decode the image. DNL and DRI only at their exact size, with nothing hidden
	 * behind.
	 *
	 * @param int		$marker		Marker
	 * @param string	$segment	Whole segment, with its marker
	 * @return bool
	 */
	protected function jpeg_kept($marker, $segment)
	{
		return in_array($marker, self::JPEG_KEPT, true) && (($marker !== 0xDC && $marker !== 0xDD) || strlen($segment) === 6);
	}

	/**
	 * Segments of a JPEG, up to its end (EOI). A scan (SOS) holds its header and its entropy-coded data.
	 *
	 * @param string $bytes Whole JPEG file
	 * @return array|null array('segments' => array(array(marker, bytes), ...)), null when the structure is broken
	 */
	protected function jpeg_segments($bytes)
	{
		$length = strlen($bytes);

		if ($length < 4 || strncmp($bytes, "\xFF\xD8", 2) !== 0)
		{
			return null;
		}

		$segments = array();
		$offset = 2;

		while ($offset < $length)
		{
			if ($bytes[$offset] !== "\xFF")
			{
				return null;
			}

			// Fill bytes before a marker.
			while ($offset + 1 < $length && $bytes[$offset + 1] === "\xFF")
			{
				$offset++;
			}

			if ($offset + 1 >= $length)
			{
				return null;
			}

			$marker = ord($bytes[$offset + 1]);

			if ($marker === 0xD9)
			{
				return array('segments' => $segments);
			}

			// Markers without data.
			if (($marker >= 0xD0 && $marker <= 0xD7) || $marker === 0x01)
			{
				$offset += 2;
				continue;
			}

			if ($offset + 4 > $length)
			{
				return null;
			}

			$size = unpack('n', substr($bytes, $offset + 2, 2))[1];
			$end = $offset + 2 + $size;

			if ($size < 2 || $end > $length)
			{
				return null;
			}

			// Entropy-coded data of a scan: up to the next marker that is neither stuffed (FF 00) nor a restart marker.
			if ($marker === 0xDA)
			{
				while (true)
				{
					$end = strpos($bytes, "\xFF", $end);

					if ($end === false || $end + 1 >= $length)
					{
						return null;
					}

					$next = ord($bytes[$end + 1]);

					if ($next !== 0x00 && $next !== 0xFF && ($next < 0xD0 || $next > 0xD7))
					{
						break;
					}
					$end += ($next === 0xFF) ? 1 : 2;
				}
			}

			$segments[] = array($marker, substr($bytes, $offset, $end - $offset));
			$offset = $end;
		}

		return null;
	}

	/**
	 * PNG without metadata: only the chunks of PNG_KEPT, data after IEND removed.
	 *
	 * @param string	$bytes			Whole PNG file
	 * @param int		$orientation	Orientation written back alone, or 0
	 * @param array		$found			See clean()
	 * @return string|null
	 */
	protected function clean_png($bytes, $orientation, &$found)
	{
		$chunks = $this->png_chunks($bytes);

		if ($chunks === null || $chunks === array() || $chunks[0][0] !== 'IHDR' || strlen($chunks[0][1]) !== 25)
		{
			return null;
		}

		$output = substr($bytes, 0, 8);
		$seen = array();
		$gamma = array();
		$coded = array();
		$srgb = false;
		$image = false;

		foreach ($chunks as list($chunk, $data))
		{
			if (!array_key_exists($chunk, self::PNG_KEPT))
			{
				continue;
			}

			$bounds = self::PNG_KEPT[$chunk];

			if ($bounds !== null)
			{
				if (isset($seen[$chunk]) || strlen($data) < 12 + $bounds[0] || strlen($data) > 12 + $bounds[1])
				{
					continue;
				}
				$seen[$chunk] = true;
			}

			if ($chunk === 'iCCP')
			{
				$data = $this->png_profile($data);

				if ($data === null)
				{
					continue;
				}
				$found['profile'] = array($data);
			}
			else if ($chunk === 'gAMA' || $chunk === 'cHRM')
			{
				$gamma[] = $data;
			}
			else if (in_array($chunk, array('cICP', 'mDCv', 'cLLi'), true))
			{
				$coded[] = $data;
			}

			$srgb = $srgb || $chunk === 'sRGB';
			$image = $image || $chunk === 'IDAT';
			$found['animated'] = $found['animated'] || $chunk === 'acTL';
			$output .= $data;

			// Orientation right after the header, before the image data.
			if ($chunk === 'IHDR' && $orientation)
			{
				$tiff = $this->tiff($orientation);
				$output .= pack('N', strlen($tiff)) . 'eXIf' . $tiff . pack('N', crc32('eXIf' . $tiff));
			}

			if ($chunk === 'IEND')
			{
				break;
			}
		}

		if (!$image)
		{
			return null;
		}

		$output .= isset($seen['IEND']) ? '' : "\x00\x00\x00\x00IEND\xAE\x42\x60\x82";

		// Gamma and chromaticities without ICC profile nor sRGB describe the colours too.
		if ($found['profile'] === array() && !$srgb)
		{
			$found['profile'] = $gamma;
		}
		$found['profile'] = array_merge($found['profile'], $coded);

		return $output;
	}

	/**
	 * iCCP chunk checked: a known compression, a profile of at most ICC_MAX bytes once inflated. A chunk with an odd
	 * name or data after the profile is written again with the profile alone.
	 *
	 * @param string $data Whole chunk (length, type, data, CRC)
	 * @return string|null Chunk to keep, null to remove it
	 */
	protected function png_profile($data)
	{
		$separator = strpos($data, "\0", 8);

		if ($separator === false || ($data[$separator + 1] ?? '') !== "\0" || !function_exists('gzuncompress'))
		{
			return null;
		}

		$compressed = (string) substr($data, $separator + 2, -4);
		$icc = @gzuncompress($compressed, self::ICC_MAX);

		if (!is_string($icc) || strlen($icc) < 128)
		{
			return null;
		}

		// Written again with a plain name and the profile alone: nothing hidden in the name or after the profile stays.
		$chunk = 'iCCP' . "ICC profile\0\0" . gzcompress($icc, 9);

		return pack('N', strlen($chunk) - 4) . $chunk . pack('N', crc32($chunk));
	}

	/**
	 * Chunks of a PNG, up to IEND or the end of the file.
	 *
	 * @param string $bytes Whole PNG file
	 * @return array|null array(array(type, whole chunk), ...), null when the structure is broken
	 */
	protected function png_chunks($bytes)
	{
		if (strncmp($bytes, "\x89PNG\r\n\x1A\n", 8) !== 0)
		{
			return null;
		}

		$chunks = array();
		$offset = 8;
		$length = strlen($bytes);

		while ($offset + 12 <= $length)
		{
			$size = unpack('N', substr($bytes, $offset, 4))[1];
			$type = substr($bytes, $offset + 4, 4);

			if ($size > $length - $offset - 12 || !preg_match('/\A[A-Za-z]{4}\z/', $type))
			{
				return null;
			}

			$chunks[] = array($type, substr($bytes, $offset, $size + 12));
			$offset += $size + 12;

			if ($type === 'IEND')
			{
				break;
			}
		}

		return $chunks;
	}

	/**
	 * GIF without comments, plain texts nor application extensions other than the loop count; data after its end
	 * removed. Animations are kept.
	 *
	 * @param string	$bytes	Whole GIF file
	 * @param array		$found	See clean()
	 * @return string|null
	 */
	protected function clean_gif($bytes, &$found)
	{
		$length = strlen($bytes);

		if ($length < 13 || !in_array(substr($bytes, 0, 6), array('GIF87a', 'GIF89a'), true))
		{
			return null;
		}

		$flags = ord($bytes[10]);
		$offset = 13 + (($flags & 0x80) ? 3 * (2 << ($flags & 0x07)) : 0);
		$output = substr($bytes, 0, $offset);
		$frames = 0;

		while ($offset < $length)
		{
			$start = $offset;
			$block = ord($bytes[$offset]);

			if ($block === 0x3B)
			{
				$found['animated'] = $frames > 1;

				return $frames ? $output . "\x3B" : null;
			}

			if ($block === 0x21 && $offset + 2 <= $length)
			{
				$label = ord($bytes[$offset + 1]);
				$offset = $this->gif_sub_blocks($bytes, $offset + 2);

				if ($offset === null)
				{
					return null;
				}

				// Graphic control (delay, transparency) and the loop count are kept.
				$application = ($label === 0xFF) ? substr($bytes, $start + 3, 11) : '';

				if ($label === 0xF9 || in_array($application, self::GIF_APPLICATIONS, true))
				{
					$output .= substr($bytes, $start, $offset - $start);
				}
			}
			else if ($block === 0x2C && $offset + 10 <= $length)
			{
				$frames++;
				$flags = ord($bytes[$offset + 9]);
				$offset = $this->gif_sub_blocks($bytes, $offset + 11 + (($flags & 0x80) ? 3 * (2 << ($flags & 0x07)) : 0));

				if ($offset === null)
				{
					return null;
				}
				$output .= substr($bytes, $start, $offset - $start);
			}
			else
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
	protected function gif_sub_blocks($bytes, $offset)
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
	 * WebP without EXIF, XMP nor unknown chunks; flags of the extended header updated.
	 *
	 * @param string	$bytes	Whole WebP file
	 * @param array		$found	See clean()
	 * @return string|null
	 */
	protected function clean_webp($bytes, &$found)
	{
		$length = strlen($bytes);

		if ($length < 20 || strncmp($bytes, 'RIFF', 4) !== 0 || substr($bytes, 8, 4) !== 'WEBP')
		{
			return null;
		}

		$length = min($length, 8 + unpack('V', substr($bytes, 4, 4))[1]);
		$offset = 12;
		$chunks = array();
		$image = false;
		$icc = false;

		while ($offset + 8 <= $length)
		{
			$type = substr($bytes, $offset, 4);
			$size = unpack('V', substr($bytes, $offset + 4, 4))[1];
			$end = $offset + 8 + $size + ($size & 1);

			if ($end > $length + ($size & 1))
			{
				return null;
			}

			if (in_array($type, self::WEBP_KEPT, true))
			{
				$chunk = substr($bytes, $offset, $end - $offset);

				if ($type === 'ICCP' && $size > self::ICC_MAX)
				{
					$chunk = '';
				}
				$chunks[] = array($type, $chunk);
				$image = $image || in_array($type, array('VP8 ', 'VP8L', 'ANMF'), true);
				$icc = $icc || ($type === 'ICCP' && $chunk !== '');
				$found['profile'] = ($type === 'ICCP' && $chunk !== '') ? array($chunk) : $found['profile'];
				$found['animated'] = $found['animated'] || $type === 'ANMF';
			}
			$offset = $end;
		}

		if (!$image)
		{
			return null;
		}

		$body = '';

		foreach ($chunks as list($type, $chunk))
		{
			// Extended header: EXIF (0x08) and XMP (0x04) flags cleared, ICC (0x20) only when the profile is kept.
			if ($type === 'VP8X' && strlen($chunk) >= 9)
			{
				$flags = ord($chunk[8]) & ~0x0C & ($icc ? 0xFF : ~0x20);
				$chunk[8] = chr($flags & 0xFF);
			}
			$body .= $chunk;
		}

		return 'RIFF' . pack('V', strlen($body) + 4) . 'WEBP' . $body;
	}

	/**
	 * Orientation tag of the first directory of a TIFF block (content of an EXIF block).
	 *
	 * @param string $tiff TIFF block
	 * @return int 1 to 8, 0 when absent
	 */
	protected function tiff_orientation($tiff)
	{
		$order = substr($tiff, 0, 2);

		if (($order !== 'II' && $order !== 'MM') || strlen($tiff) < 8)
		{
			return 0;
		}

		$short = ($order === 'II') ? 'v' : 'n';
		$long = ($order === 'II') ? 'V' : 'N';
		$directory = unpack($long, substr($tiff, 4, 4))[1];

		if ($directory + 2 > strlen($tiff))
		{
			return 0;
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

				return ($value >= 1 && $value <= 8) ? $value : 0;
			}
		}

		return 0;
	}

	/**
	 * TIFF block holding the orientation alone (big-endian).
	 *
	 * @param int $orientation 2 to 8
	 * @return string
	 */
	protected function tiff($orientation)
	{
		return "MM\x00\x2A" . pack('N', 8) . pack('n', 1) . pack('nnNn', 0x0112, 3, 1, $orientation) . "\x00\x00" . pack('N', 0);
	}
}
