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
 * Reads the icon formats that the upload classes of phpBB do not check: ICO files and SVG drawings.
 */
class icon_file
{
	/** @var string Namespace of the elements of a drawing */
	const SVG = 'http://www.w3.org/2000/svg';

	/** @var array Namespaces whose elements a browser would show or run inside a drawing */
	const REFUSED_NAMESPACES = array('http://www.w3.org/1999/xhtml', 'http://www.w3.org/1998/Math/MathML');

	/** @var string Elements that only draw: no script, no animation, no link and no embedded page */
	const DRAWING_ELEMENTS = '#^(?:svg|g|defs|symbol|use|switch|title|desc|metadata|style|view|path|rect|circle|ellipse|line|polyline|polygon|text|tspan|textPath|image|marker|linearGradient|radialGradient|stop|pattern|clipPath|mask|filter|fe[A-Z][A-Za-z]+)\z#';

	/** @var string Addresses allowed in a drawing: its own elements and embedded images */
	const DRAWING_ADDRESSES = '~^\s*(?:\#|data:image/(?:png|jpeg|gif|webp);)~i';

	/** @var string Address of another file in the style of a drawing, which may hold its own images and fonts */
	const STYLE_ADDRESSES = '~@import|\burl\(\s*["\']?\s*(?!["\'\s\#]|data:(?:image/(?:png|jpeg|gif|webp)|font/|application/(?:x-)?font-))~i';

	/**
	 * Whether a file with this extension is read here.
	 *
	 * @param string $extension
	 * @return bool
	 */
	public static function is_supported($extension)
	{
		return in_array($extension, array('ico', 'svg'), true);
	}

	/**
	 * Width and height of an icon.
	 *
	 * @param string $path
	 * @param string $extension
	 * @return array|null Null when the file is damaged or holds more than an image
	 */
	public static function size($path, $extension)
	{
		$data = (string) @file_get_contents($path);

		return ($extension === 'svg') ? self::svg_size($data) : self::ico_size($data);
	}

	/**
	 * Size of the largest image of an ICO file, once all of them are checked.
	 *
	 * @param string $data
	 * @return array|null
	 */
	protected static function ico_size($data)
	{
		$header = (strlen($data) > 6) ? unpack('vreserved/vtype/vcount', $data) : null;

		if (!$header || $header['reserved'] !== 0 || $header['type'] !== 1 || !$header['count'] || strlen($data) < 6 + 16 * $header['count'])
		{
			return null;
		}

		$size = array(0, 0);

		for ($i = 0; $i < $header['count']; $i++)
		{
			$entry = unpack('Cwidth/Cheight/x6/Vbytes/Voffset', substr($data, 6 + 16 * $i, 16));
			$image = (string) substr($data, $entry['offset'], $entry['bytes']);

			// Each image is a whole PNG file or a bitmap, which starts with the length of its header
			if (strlen($image) !== $entry['bytes'] || (strpos($image, "\x89PNG\r\n\x1a\n") !== 0 && strpos($image, "\x28\0\0\0") !== 0))
			{
				return null;
			}

			// A side of 256 pixels is written 0
			$width = $entry['width'] ?: 256;

			if ($width > $size[0])
			{
				$size = array($width, $entry['height'] ?: 256);
			}
		}

		return $size;
	}

	/**
	 * Size of an SVG drawing. Only its proportions matter: a drawing fits any size.
	 *
	 * @param string $data
	 * @return array|null
	 */
	protected static function svg_size($data)
	{
		if ($data === '' || !class_exists('\DOMDocument'))
		{
			return null;
		}

		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$is_loaded = $document->loadXML($data, LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		if (!$is_loaded || !self::is_drawing($document))
		{
			return null;
		}

		$root = $document->documentElement;
		$pattern = '#^\s*(\d++(?:\.\d++)?+|\.\d++)([a-z]*)\s*\z#i';

		if (preg_match($pattern, $root->getAttribute('width'), $width) && preg_match($pattern, $root->getAttribute('height'), $height) && $width[2] === $height[2])
		{
			$size = array($width[1], $height[1]);
		}
		else
		{
			$size = array_slice(preg_split('#[\s,]+#', trim($root->getAttribute('viewBox'))), 2);
		}

		if (count($size) !== 2 || (float) $size[0] <= 0 || (float) $size[1] <= 0)
		{
			return null;
		}

		return array(round((float) $size[0], 1), round((float) $size[1], 1));
	}

	/**
	 * Whether a document is an SVG file that only draws, without anything that could run or load another file.
	 *
	 * @param \DOMDocument $document
	 * @return bool
	 */
	protected static function is_drawing(\DOMDocument $document)
	{
		$root = $document->documentElement;

		if ($root->namespaceURI !== self::SVG || $root->localName !== 'svg' || ($document->doctype && $document->doctype->internalSubset))
		{
			return false;
		}

		foreach ($document->childNodes as $node)
		{
			// Style sheet of another file
			if ($node->nodeType === XML_PI_NODE)
			{
				return false;
			}
		}

		foreach ($document->getElementsByTagName('*') as $element)
		{
			// Drawing programs add data of their own, in namespaces that browsers ignore
			if ($element->namespaceURI !== self::SVG)
			{
				if (in_array($element->namespaceURI, self::REFUSED_NAMESPACES, true))
				{
					return false;
				}

				continue;
			}

			if (!preg_match(self::DRAWING_ELEMENTS, $element->localName))
			{
				return false;
			}

			if ($element->localName === 'style' && preg_match(self::STYLE_ADDRESSES, $element->textContent))
			{
				return false;
			}

			foreach ($element->attributes as $attribute)
			{
				$is_event = stripos($attribute->localName, 'on') === 0;
				$is_link = $attribute->localName === 'href' && !preg_match(self::DRAWING_ADDRESSES, $attribute->value);

				if ($is_event || $is_link || preg_match(self::STYLE_ADDRESSES, $attribute->value))
				{
					return false;
				}
			}
		}

		return true;
	}
}
