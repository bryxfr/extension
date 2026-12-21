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
 * What a theme can change, and the colour arithmetic used by presets and the quick palette.
 */
class catalogue
{
	/** @var int Largest template, style sheet or script, in characters */
	const CODE_MAX = 65535;

	/** @var int Most files of each kind in a theme */
	const FILES_MAX = 50;

	/** @var array Kinds of code files of a theme, with the extension of their names */
	const CODE_KINDS = array(
		'templates'		=> 'html',
		'stylesheets'	=> 'css',
		'scripts'		=> 'js',
	);

	/** @var array Image slots: the logo of the header, the page background and the icon of the browser tab */
	const IMAGE_SLOTS = array('logo', 'background', 'icon');

	/**
	 * Colours: section, prosilver value, selectors and CSS property. Gradients of prosilver are removed by
	 * the backgrounds marked "flat", so that the chosen colour shows.
	 *
	 * @return array
	 */
	public static function colours()
	{
		return array(
			'page'			=> array('page', '#f5f7fa', 'html, body', 'background-color'),
			'wrap'			=> array('page', '#ffffff', '.wrap', 'background-color'),
			'text'			=> array('page', '#536482', 'html, body', 'color'),
			'link'			=> array('page', '#105289', 'a', 'color'),
			'link_hover'	=> array('page', '#d31141', 'a:hover', 'color'),

			'header'		=> array('header', '#12a3eb', '.headerbar', 'background-color', 'flat'),
			'header_text'	=> array('header', '#ffffff', '.headerbar, .site-description h1, .site-description p', 'color'),
			'navbar'		=> array('header', '#cadceb', '.navbar', 'background-color'),

			'category'		=> array('lists', '#0076b1', '.forabg, .forumbg', 'background-color', 'flat'),
			'category_text'	=> array('lists', '#ffffff', 'li.header dt, li.header dd, li.header a, li.header a:hover', 'color'),
			'row'			=> array('lists', '#eef5f9', 'ul.forums, ul.topics', 'background-color', 'flat'),
			'row_hover'		=> array('lists', '#f6f4d0', 'li.row:hover', 'background-color'),

			'post_one'		=> array('posts', '#ecf3f7', '.bg1', 'background-color'),
			'post_two'		=> array('posts', '#e1ebf2', '.bg2', 'background-color'),
			'post_text'		=> array('posts', '#333333', '.content', 'color'),
			'quote'			=> array('posts', '#ebeadd', 'blockquote', 'background-color'),
			'quote_border'	=> array('posts', '#dbdbce', 'blockquote', 'border-color'),
			'code'			=> array('posts', '#ffffff', '.codebox', 'background-color'),

			'panel'			=> array('forms', '#ecf1f3', '.panel', 'background-color'),
			'panel_text'	=> array('forms', '#28313f', '.panel', 'color'),
			'input'			=> array('forms', '#ffffff', '.inputbox, select', 'background-color'),
			'input_text'	=> array('forms', '#333333', '.inputbox, select', 'color'),
			'button'		=> array('forms', '#e9e9e9', '.button', 'background-color', 'flat'),
			'button_text'	=> array('forms', '#d31141', '.button', 'color'),
		);
	}

	/**
	 * Text colours and the background they must stay readable on.
	 *
	 * @return array
	 */
	public static function contrasts()
	{
		return array(
			'text'			=> 'wrap',
			'link'			=> 'wrap',
			'header_text'	=> 'header',
			'category_text'	=> 'category',
			'post_text'		=> 'post_one',
			'panel_text'	=> 'panel',
			'input_text'	=> 'input',
			'button_text'	=> 'button',
		);
	}

	/**
	 * Fonts: the key is stored, the stack is written in the style sheet.
	 *
	 * @return array
	 */
	public static function fonts()
	{
		return array(
			'system'	=> 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
			'arial'		=> 'Arial, Helvetica, sans-serif',
			'verdana'	=> 'Verdana, Geneva, sans-serif',
			'tahoma'	=> 'Tahoma, Verdana, sans-serif',
			'trebuchet'	=> '"Trebuchet MS", Arial, sans-serif',
			'georgia'	=> 'Georgia, "Times New Roman", serif',
			'palatino'	=> '"Palatino Linotype", Palatino, Georgia, serif',
		);
	}

	/**
	 * Text sizes in pixels: prosilver value, smallest, largest and selector.
	 *
	 * @return array
	 */
	public static function sizes()
	{
		return array(
			'base'	=> array(10, 9, 14, 'body'),
			'post'	=> array(13, 10, 24, '.postbody .content'),
		);
	}

	/**
	 * Presets ("ambiances"): a main colour and an accent colour, turned into a palette.
	 *
	 * @return array
	 */
	public static function presets()
	{
		return array(
			'ocean'		=> array('#1d6fa5', '#c2410c'),
			'forest'	=> array('#2f6b3a', '#b45309'),
			'sunset'	=> array('#c2410c', '#1d4ed8'),
			'berry'		=> array('#9d174d', '#0f766e'),
			'lavender'	=> array('#6d28d9', '#be185d'),
			'slate'		=> array('#334155', '#0e7490'),
			'sand'		=> array('#a16207', '#1e40af'),
			'graphite'	=> array('#27272a', '#dc2626'),
		);
	}

	/**
	 * Every colour of a theme, worked out from a main colour (header, categories, backgrounds)
	 * and an accent colour (links and buttons). Texts are kept readable on their background.
	 *
	 * @param string $main		#rrggbb
	 * @param string $accent	#rrggbb
	 * @return array
	 */
	public static function palette($main, $accent)
	{
		$white = '#ffffff';
		$category = self::mix($main, '#000000', 0.25);
		$link = self::readable_on($accent, $white);

		return array(
			'page'			=> self::mix($main, $white, 0.93),
			'wrap'			=> $white,
			'text'			=> self::readable_on(self::mix($main, '#333333', 0.75), $white),
			'link'			=> $link,
			'link_hover'	=> self::mix($link, '#000000', 0.35),

			'header'		=> $main,
			'header_text'	=> self::readable($main),
			'navbar'		=> self::mix($main, $white, 0.8),

			'category'		=> $category,
			'category_text'	=> self::readable($category),
			'row'			=> self::mix($main, $white, 0.9),
			'row_hover'		=> self::mix($accent, $white, 0.85),

			'post_one'		=> self::mix($main, $white, 0.95),
			'post_two'		=> self::mix($main, $white, 0.9),
			'post_text'		=> '#333333',
			'quote'			=> self::mix($accent, $white, 0.92),
			'quote_border'	=> self::mix($accent, $white, 0.6),
			'code'			=> $white,

			'panel'			=> self::mix($main, $white, 0.92),
			'panel_text'	=> '#28313f',
			'input'			=> $white,
			'input_text'	=> '#333333',
			'button'		=> self::mix($main, $white, 0.94),
			'button_text'	=> self::readable_on($accent, self::mix($main, $white, 0.94)),
		);
	}

	/**
	 * Mix of two colours, $weight being the share of the second one.
	 *
	 * @param string	$first	#rrggbb
	 * @param string	$second	#rrggbb
	 * @param float		$weight	From 0 to 1
	 * @return string
	 */
	public static function mix($first, $second, $weight)
	{
		$a = self::channels($first);
		$b = self::channels($second);
		$mixed = array();

		for ($i = 0; $i < 3; $i++)
		{
			$mixed[] = (int) round($a[$i] + ($b[$i] - $a[$i]) * $weight);
		}

		return vsprintf('#%02x%02x%02x', $mixed);
	}

	/**
	 * WCAG contrast ratio of two colours, from 1 to 21.
	 *
	 * @param string $first		#rrggbb
	 * @param string $second	#rrggbb
	 * @return float
	 */
	public static function contrast($first, $second)
	{
		$a = self::luminance($first);
		$b = self::luminance($second);

		return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
	}

	/**
	 * White or near black, whichever reads better on the background.
	 *
	 * @param string $background #rrggbb
	 * @return string
	 */
	public static function readable($background)
	{
		return self::contrast('#ffffff', $background) >= self::contrast('#1f2937', $background) ? '#ffffff' : '#1f2937';
	}

	/**
	 * The colour, darkened or lightened step by step until it reaches a 4.5 contrast on the background.
	 *
	 * @param string $colour		#rrggbb
	 * @param string $background	#rrggbb
	 * @return string
	 */
	public static function readable_on($colour, $background)
	{
		$target = self::readable($background) === '#ffffff' ? '#ffffff' : '#000000';

		for ($step = 0; $step <= 10 && self::contrast($colour, $background) < 4.5; $step++)
		{
			$colour = self::mix($colour, $target, 0.15);
		}

		return $colour;
	}

	/**
	 * Settings of a theme, keeping only known keys and allowed values.
	 *
	 * @param array $input
	 * @return array
	 */
	public static function clean(array $input)
	{
		$settings = self::blank();

		foreach (self::colours() as $key => $field)
		{
			$value = isset($input['colours'][$key]) ? strtolower((string) $input['colours'][$key]) : '';
			if (self::is_colour($value))
			{
				$settings['colours'][$key] = $value;
			}
		}

		if (isset($input['font']) && isset(self::fonts()[$input['font']]))
		{
			$settings['font'] = $input['font'];
		}

		foreach (self::sizes() as $key => $field)
		{
			if (isset($input['sizes'][$key]))
			{
				$settings['sizes'][$key] = max($field[1], min($field[2], (int) $input['sizes'][$key]));
			}
		}

		foreach (self::IMAGE_SLOTS as $slot)
		{
			$image = isset($input['images'][$slot]) ? $input['images'][$slot] : null;
			if (is_array($image) && isset($image['file'], $image['width'], $image['height']) && preg_match('#^[a-z0-9-]+\.(?:png|jpg|gif|webp)$#', $image['file']))
			{
				$settings['images'][$slot] = array(
					'file'		=> $image['file'],
					'width'		=> max(1, (int) $image['width']),
					'height'	=> max(1, (int) $image['height']),
				);
			}
		}

		// Extra CSS and JavaScript of 1.0.0 become the files custom.css and custom.js
		foreach (array('css' => 'stylesheets', 'js' => 'scripts') as $legacy => $kind)
		{
			if (isset($input[$legacy]) && is_string($input[$legacy]) && trim($input[$legacy]) !== '' && !isset($input[$kind]['custom.' . $legacy]))
			{
				$input[$kind]['custom.' . $legacy] = array('code' => $input[$legacy], 'enabled' => true);
			}
		}

		foreach (self::CODE_KINDS as $kind => $extension)
		{
			$files = isset($input[$kind]) && is_array($input[$kind]) ? $input[$kind] : array();

			foreach ($files as $name => $file)
			{
				if (count($settings[$kind]) < self::FILES_MAX && self::is_code_name($kind, (string) $name) && isset($file['code']) && is_string($file['code']))
				{
					$settings[$kind][(string) $name] = array(
						'code'		=> utf8_substr(str_replace("\r\n", "\n", $file['code']), 0, self::CODE_MAX),
						'enabled'	=> !empty($file['enabled']),
					);
				}
			}

			ksort($settings[$kind], SORT_STRING);
		}

		return $settings;
	}

	/**
	 * Settings of a theme that changes nothing: prosilver as it is.
	 *
	 * @return array
	 */
	public static function blank()
	{
		return array(
			'colours'		=> array(),
			'font'			=> '',
			'sizes'			=> array(),
			'images'		=> array(),
			'templates'		=> array(),
			'stylesheets'	=> array(),
			'scripts'		=> array(),
		);
	}

	/**
	 * Whether a name fits a code file of this kind: a template of prosilver, from its template folder,
	 * or a style sheet or script named in lower case letters, digits, dashes and underscores.
	 *
	 * @param string $kind
	 * @param string $name
	 * @return bool
	 */
	public static function is_code_name($kind, $name)
	{
		if ($kind === 'templates')
		{
			return (bool) preg_match('#^(?:[a-z0-9_]+/)?[a-z0-9_]+\.html$#', $name);
		}

		return isset(self::CODE_KINDS[$kind]) && (bool) preg_match('#^[a-z0-9][a-z0-9_-]{0,59}\.' . self::CODE_KINDS[$kind] . '$#', $name);
	}

	/**
	 * Code of the enabled files of a kind, by name.
	 *
	 * @param array		$settings	Cleaned settings
	 * @param string	$kind
	 * @return array
	 */
	public static function enabled_code(array $settings, $kind)
	{
		$code = array();

		foreach ($settings[$kind] as $name => $file)
		{
			if ($file['enabled'] && trim($file['code']) !== '')
			{
				$code[$name] = $file['code'];
			}
		}

		return $code;
	}

	/**
	 * Whether the value is a #rrggbb colour.
	 *
	 * @param string $value
	 * @return bool
	 */
	public static function is_colour($value)
	{
		return (bool) preg_match('/^#[0-9a-f]{6}$/', $value);
	}

	/**
	 * Red, green and blue of a #rrggbb colour.
	 *
	 * @param string $colour
	 * @return array
	 */
	protected static function channels($colour)
	{
		return array_map('hexdec', str_split(substr($colour, 1, 6), 2));
	}

	/**
	 * Relative luminance (WCAG) of a #rrggbb colour.
	 *
	 * @param string $colour
	 * @return float
	 */
	protected static function luminance($colour)
	{
		$weights = array(0.2126, 0.7152, 0.0722);
		$luminance = 0.0;

		foreach (self::channels($colour) as $i => $channel)
		{
			$channel /= 255;
			$luminance += $weights[$i] * ($channel <= 0.04045 ? $channel / 12.92 : pow(($channel + 0.055) / 1.055, 2.4));
		}

		return $luminance;
	}
}
