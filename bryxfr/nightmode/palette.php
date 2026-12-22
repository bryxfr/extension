<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\nightmode;

/**
 * Night version of a colour, according to what the colour is used for: text, background, border or shadow.
 *
 * It is worked out in the OKLab space, which keeps the hue. Light backgrounds become dark and dark texts become
 * light; a strong background (header, button) and the light text on it stay close to the original.
 *
 * Shared by the tool that writes the night style sheets (tools/nightmode.php) and by the colours of the themes of
 * Theme Editor, so that both follow the same rule.
 */
class palette
{
	/** Lightness from which a background is light (to darken) and a text is light (to keep). */
	const PIVOT = 0.6;

	/** Lightness of the darkest background and of the lightest text. */
	const DARKEST = 0.26;
	const LIGHTEST = 0.95;

	/** Smallest lightness of a text: contrast of 4.5 at least on the usual night backgrounds. */
	const TEXT_MIN = 0.77;

	/** Share of its lightness kept by a strong background, for the light text on it. */
	const STRONG = 0.8;

	/** Chroma from which a light background is a bright colour and not a pale tint. */
	const VIVID = 0.08;

	/** Smallest contrast ratio of a text on its background (WCAG AA). */
	const CONTRAST_MIN = 4.5;

	/** Named colours known in the style sheets. */
	const NAMED = array(
		'white'			=> '#ffffff',
		'black'			=> '#000000',
		'silver'		=> '#c0c0c0',
		'gray'			=> '#808080',
		'grey'			=> '#808080',
		'red'			=> '#ff0000',
		'maroon'		=> '#800000',
		'green'			=> '#008000',
		'blue'			=> '#0000ff',
		'navy'			=> '#000080',
		'yellow'		=> '#ffff00',
		'orange'		=> '#ffa500',
		'purple'		=> '#800080',
		'whitesmoke'	=> '#f5f5f5',
		'lightgray'		=> '#d3d3d3',
		'lightgrey'		=> '#d3d3d3',
	);

	/** Properties whose colour is read like a text. Outlines are there to stay visible around the focused element. */
	const TEXT_PROPERTIES = array('color', 'fill', 'stroke', 'caret-color', 'accent-color', 'text-decoration-color', 'outline', 'outline-color');

	/** Properties that fill a surface. */
	const BACKGROUND_PROPERTIES = array('background', 'background-color', 'background-image');

	/** Properties that draw a shadow. */
	const SHADOW_PROPERTIES = array('box-shadow', 'text-shadow');

	/**
	 * What the colour of a CSS property is used for.
	 *
	 * @param string $property
	 * @return string text, background, border, shadow, or an empty string when the property has no colour
	 */
	public static function role($property)
	{
		if (in_array($property, self::TEXT_PROPERTIES, true))
		{
			return 'text';
		}

		if (in_array($property, self::BACKGROUND_PROPERTIES, true))
		{
			return 'background';
		}

		if (in_array($property, self::SHADOW_PROPERTIES, true))
		{
			return 'shadow';
		}

		return preg_match('/^border(?!-(?:radius|spacing|collapse|image|width|style))/', $property) ? 'border' : '';
	}

	/**
	 * Night version of a colour. Its transparency is kept.
	 *
	 * @param string $colour	#rgb, #rrggbb, rgb(), rgba() or a known name
	 * @param string $role		text, background, border or shadow
	 * @return string The colour itself when it is not understood
	 */
	public static function colour($colour, $role)
	{
		$parsed = self::parse($colour);

		if ($parsed === null)
		{
			return $colour;
		}

		list($lightness, $a, $b) = self::to_oklab($parsed);
		$chroma = sqrt($a * $a + $b * $b);
		$light = $lightness >= self::PIVOT;

		switch ($role)
		{
			case 'text':
				// The darker the text was, the lighter it becomes
				$lightness = $light ? max($lightness, self::TEXT_MIN) : self::LIGHTEST - (self::LIGHTEST - self::TEXT_MIN) / self::PIVOT * $lightness;
			break;

			case 'shadow':
				$lightness = $light ? self::invert($lightness) : $lightness * 0.5;
			break;

			case 'border':
				$lightness = $light ? self::invert($lightness) + 0.06 : max(0.3, self::invert($lightness) * 0.75);
			break;

			default:
				$bright = $light && $chroma > self::VIVID;
				$lightness = $light ? self::invert($lightness) : $lightness * self::STRONG;

				// Bright colour of an open tab or a warning: darker, for the text on it
				if ($bright)
				{
					$lightness *= self::STRONG;
				}
			break;
		}

		if ($role !== 'text')
		{
			// Large dark surfaces are softer with less colour
			$chroma *= $light ? 0.8 : 0.85;
		}

		return self::format(self::to_rgb($lightness, $chroma, atan2($b, $a)), $parsed[3]);
	}

	/**
	 * Value of a CSS declaration with the night version of each of its colours.
	 *
	 * @param string $value
	 * @param string $role	text, background, border or shadow
	 * @return string
	 */
	public static function value($value, $role)
	{
		$names = implode('|', array_keys(self::NAMED));

		return preg_replace_callback('/#[0-9a-f]{3,8}\b|rgba?\([^()]*\)|(?<![\w-])(?:' . $names . ')(?![\w-])/i', function ($match) use ($role)
		{
			return self::colour($match[0], $role);
		}, $value);
	}

	/**
	 * Night colours of a set of paired colours: each one follows its role, then each text is made lighter until it
	 * reads on its background.
	 *
	 * @param array $colours	Name => array(colour, CSS property)
	 * @param array $contrasts	Name of the text => name of its background, or names of its backgrounds
	 * @return array Name => night colour
	 */
	public static function colours(array $colours, array $contrasts)
	{
		$night = array();

		foreach ($colours as $name => $colour)
		{
			$night[$name] = self::colour($colour[0], self::role($colour[1]));
		}

		foreach ($contrasts as $text => $backgrounds)
		{
			foreach ((array) $backgrounds as $background)
			{
				$night[$text] = self::readable($night[$text], $night[$background]);
			}
		}

		return $night;
	}

	/**
	 * Whether a colour is light, as a background.
	 *
	 * @param string $colour
	 * @return bool False when the colour is not understood
	 */
	public static function is_light($colour)
	{
		$parsed = self::parse($colour);

		return $parsed !== null && self::to_oklab($parsed)[0] >= self::PIVOT;
	}

	/**
	 * Text made lighter, only as much as needed, until it reads on its background.
	 *
	 * @param string $text			#rrggbb
	 * @param string $background	#rrggbb
	 * @return string
	 */
	public static function readable($text, $background)
	{
		for ($step = 0; $step < 40 && self::contrast($text, $background) < self::CONTRAST_MIN; $step++)
		{
			list($lightness, $a, $b) = self::to_oklab(self::parse($text));
			$text = self::format(self::to_rgb($lightness + 0.02, sqrt($a * $a + $b * $b) * 0.97, atan2($b, $a)), 1.0);
		}

		return $text;
	}

	/**
	 * Contrast ratio (WCAG) of two opaque colours, from 1 to 21.
	 *
	 * @param string $first
	 * @param string $second
	 * @return float
	 */
	public static function contrast($first, $second)
	{
		$values = array(self::luminance($first), self::luminance($second));

		return (max($values) + 0.05) / (min($values) + 0.05);
	}

	/**
	 * Relative luminance (WCAG) of a colour.
	 *
	 * @param string $colour
	 * @return float
	 */
	protected static function luminance($colour)
	{
		$channels = array_map(array(__CLASS__, 'to_linear'), array_slice(self::parse($colour), 0, 3));

		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * Lightness turned over, between the darkest background and the lightest text.
	 *
	 * @param float $lightness
	 * @return float
	 */
	protected static function invert($lightness)
	{
		return self::DARKEST + (self::LIGHTEST - self::DARKEST) * pow(max(0.0, 1.0 - $lightness), 0.9);
	}

	/**
	 * Red, green and blue (0 to 255) and transparency (0 to 1) of a colour.
	 *
	 * @param string $colour
	 * @return array|null Null when the colour is not understood
	 */
	protected static function parse($colour)
	{
		$colour = strtolower(trim($colour));
		$colour = isset(self::NAMED[$colour]) ? self::NAMED[$colour] : $colour;

		if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/D', $colour, $match))
		{
			$hex = strlen($match[1]) <= 4 ? preg_replace('/(.)/', '$1$1', $match[1]) : $match[1];
			$channels = array_map('hexdec', str_split($hex, 2));

			return array($channels[0], $channels[1], $channels[2], isset($channels[3]) ? $channels[3] / 255 : 1.0);
		}

		if (preg_match('#^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)\s*(?:[,/]\s*([\d.]+)(%?)\s*)?\)$#D', $colour, $match))
		{
			$alpha = isset($match[4]) ? (float) $match[4] / ($match[5] === '%' ? 100 : 1) : 1.0;

			return array(min(255, (int) round($match[1])), min(255, (int) round($match[2])), min(255, (int) round($match[3])), $alpha);
		}

		return null;
	}

	/**
	 * CSS of a colour.
	 *
	 * @param array $channels	Red, green and blue, 0 to 255
	 * @param float $alpha
	 * @return string
	 */
	protected static function format(array $channels, $alpha)
	{
		if ($alpha < 1.0)
		{
			return 'rgba(' . implode(', ', $channels) . ', ' . rtrim(rtrim(number_format($alpha, 3, '.', ''), '0'), '.') . ')';
		}

		return vsprintf('#%02x%02x%02x', $channels);
	}

	/**
	 * Channel of sRGB (0 to 255) without its gamma.
	 *
	 * @param int $channel
	 * @return float
	 */
	protected static function to_linear($channel)
	{
		$value = $channel / 255;

		return $value <= 0.04045 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4);
	}

	/**
	 * Lightness and axes a and b of a colour, in the OKLab space.
	 *
	 * @param array $channels Red, green and blue, 0 to 255
	 * @return array
	 */
	protected static function to_oklab(array $channels)
	{
		list($red, $green, $blue) = array_map(array(__CLASS__, 'to_linear'), array_slice($channels, 0, 3));

		$l = pow(0.4122214708 * $red + 0.5363325363 * $green + 0.0514459929 * $blue, 1 / 3);
		$m = pow(0.2119034982 * $red + 0.6806995451 * $green + 0.1073969566 * $blue, 1 / 3);
		$s = pow(0.0883024619 * $red + 0.2817188376 * $green + 0.6299787005 * $blue, 1 / 3);

		return array(
			0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
			1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
			0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
		);
	}

	/**
	 * Red, green and blue (0 to 255) of a colour of the OKLab space. The chroma is lowered until a screen can show it.
	 *
	 * @param float $lightness
	 * @param float $chroma
	 * @param float $hue
	 * @return array
	 */
	protected static function to_rgb($lightness, $chroma, $hue)
	{
		$lightness = min(1.0, max(0.0, $lightness));

		for ($attempt = 0; $attempt < 30; $attempt++)
		{
			$a = $chroma * cos($hue);
			$b = $chroma * sin($hue);
			$l = pow($lightness + 0.3963377774 * $a + 0.2158037573 * $b, 3);
			$m = pow($lightness - 0.1055613458 * $a - 0.0638541728 * $b, 3);
			$s = pow($lightness - 0.0894841775 * $a - 1.2914855480 * $b, 3);
			$channels = array(
				4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
				-1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
				-0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
			);

			if (min($channels) >= -0.0005 && max($channels) <= 1.0005)
			{
				break;
			}

			$chroma *= 0.9;
		}

		return array_map(function ($value)
		{
			$value = min(1.0, max(0.0, $value));

			return (int) round(255 * ($value <= 0.0031308 ? 12.92 * $value : 1.055 * pow($value, 1 / 2.4) - 0.055));
		}, $channels);
	}
}
