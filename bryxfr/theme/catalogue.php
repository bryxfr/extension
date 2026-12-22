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
 * What the appearance of a theme can change: colours, fonts, text sizes and design presets,
 * with the colour arithmetic shared by the presets, the quick palette and the contrast check.
 */
class catalogue
{
	/** @var float Smallest contrast ratio of a text on its background (WCAG AA) */
	const CONTRAST_MIN = 4.5;

	/**
	 * Colours: section, prosilver value, selectors and CSS property. The backgrounds marked "flat"
	 * lose the gradient of prosilver, so that the chosen colour shows.
	 *
	 * @return array
	 */
	public static function colours()
	{
		return array(
			'page'			=> array('page', '#f5f7fa', 'html, body', 'background-color'),
			'wrap'			=> array('page', '#ffffff', '.wrap', 'background-color'),
			'text'			=> array('page', '#536482', 'html, body', 'color'),
			'link'			=> array('page', '#105289', 'a, a.forumtitle, a.topictitle, .postlink, .postlink:visited', 'color'),
			'link_hover'	=> array('page', '#d31141', 'a:hover, a.forumtitle:hover, a.topictitle:hover, .postlink:hover', 'color'),

			'header'		=> array('header', '#12a3eb', '.headerbar', 'background-color', 'flat'),
			'header_text'	=> array('header', '#ffffff', '.headerbar, .site-description h1, .site-description p', 'color'),
			'navbar'		=> array('header', '#cadceb', '.navbar', 'background-color'),

			'category'		=> array('lists', '#0076b1', '.forabg, .forumbg', 'background-color', 'flat'),
			'category_text'	=> array('lists', '#ffffff', 'li.header dt, li.header dd, li.header a, li.header a:hover', 'color'),
			'row'			=> array('lists', '#eef5f9', 'ul.forums, ul.topics', 'background-color', 'flat'),
			'row_hover'		=> array('lists', '#f6f4d0', 'li.row:hover', 'background-color'),
			'row_border'	=> array('lists', '#ffffff', 'li.row', 'border-top-color'),

			'post_one'		=> array('posts', '#ecf3f7', '.bg1', 'background-color'),
			'post_two'		=> array('posts', '#e1ebf2', '.bg2', 'background-color'),
			'post_text'		=> array('posts', '#333333', '.content', 'color'),
			'quote'			=> array('posts', '#ebeadd', 'blockquote', 'background-color'),
			'quote_border'	=> array('posts', '#dbdbce', 'blockquote', 'border-color'),
			'code'			=> array('posts', '#ffffff', '.codebox', 'background-color'),

			'panel'			=> array('forms', '#ecf1f3', '.panel', 'background-color'),
			'panel_text'	=> array('forms', '#28313f', '.panel', 'color'),
			'input'			=> array('forms', '#ffffff', '.inputbox, select', 'background-color'),
			'input_text'	=> array('forms', '#333333', '.inputbox, .message-box textarea, select', 'color'),
			'button'		=> array('forms', '#e9e9e9', '.button', 'background-color', 'flat'),
			'button_text'	=> array('forms', '#d31141', '.button', 'color'),
		);
	}

	/**
	 * Rules added when a colour is set, for the parts where prosilver has a blue of its own: headings,
	 * lines and tabs. They use the custom properties of the theme, or prosilver when it does not set them.
	 *
	 * @return array Key of the colour => CSS
	 */
	public static function rules()
	{
		return array(
			'text'			=> 'ul.topiclist li { color: var(--bryxfr-theme-text); }',
			'link'			=> 'h3, .content h2, .panel h2 { color: var(--bryxfr-theme-link); }'
				. ' .postlink { border-bottom-color: currentColor; }'
				. ' .inputbox:hover, .inputbox:focus { border-color: var(--bryxfr-theme-link); }',
			'link_hover'	=> '.postlink:hover { background-color: transparent; }',
			'header'		=> '.search-header { box-shadow: 0 0 10px rgba(0, 0, 0, 0.25); }',
			'navbar'		=> '.tabs .tab > a, .minitabs .tab > a, #navigation a { background: var(--bryxfr-theme-navbar); color: var(--bryxfr-theme-link, #333333); }'
				. ' .tabs .tab > a:hover, .minitabs .tab > a:hover, #navigation a:hover { background: var(--bryxfr-theme-row, #eef5f9); color: var(--bryxfr-theme-link-hover, #d31141); }'
				. ' .tabs .activetab > a, .tabs .activetab > a:hover, .minitabs .activetab > a, .minitabs .activetab > a:hover, #navigation .active-subsection a { border-color: var(--bryxfr-theme-navbar); background: var(--bryxfr-theme-panel, #f9f9f9); box-shadow: none; color: var(--bryxfr-theme-panel-text, #333333); }',
			'category'		=> 'li.row { border-bottom-color: var(--bryxfr-theme-category); }',
		);
	}

	/**
	 * Main colours, shown first in the editor.
	 *
	 * @return array
	 */
	public static function main_colours()
	{
		return array('page', 'header', 'link');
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
	 * Text sizes in pixels: smallest, largest and selectors. Empty: the size of prosilver.
	 *
	 * @return array
	 */
	public static function sizes()
	{
		return array(
			'text_size'		=> array(10, 24, '.navbar, .forabg, .forumbg, .panel, .postprofile'),
			'post_size'		=> array(10, 32, '.postbody .content'),
			'title_size'	=> array(16, 48, '.site-description h1'),
		);
	}

	/**
	 * Design presets: "prosilver" puts back every colour, the font and the sizes; each other preset
	 * starts from a main colour and a dark shade readable on white, and only changes the colours.
	 *
	 * @return array Key => settings
	 */
	public static function presets()
	{
		$presets = array('prosilver' => array());

		foreach (self::preset_colours() as $key => $pair)
		{
			$presets[$key] = self::preset_palette($pair[0], $pair[1]);
		}

		return $presets;
	}

	/**
	 * Main colour and dark shade of each design preset.
	 *
	 * @return array
	 */
	public static function preset_colours()
	{
		return array(
			'ocean'		=> array('#0369a1', '#075985'),
			'sky'		=> array('#0ea5e9', '#0369a1'),
			'lagoon'	=> array('#0891b2', '#155e75'),
			'turquoise'	=> array('#0d9488', '#115e59'),
			'mint'		=> array('#10b981', '#047857'),
			'forest'	=> array('#276749', '#17452f'),
			'fir'		=> array('#166534', '#14532d'),
			'olive'		=> array('#65a30d', '#3f6212'),
			'sand'		=> array('#ca8a04', '#713f12'),
			'sun'		=> array('#f59e0b', '#92400e'),
			'tangerine'	=> array('#ea580c', '#9a3412'),
			'coral'		=> array('#f43f5e', '#be123c'),
			'raspberry'	=> array('#be123c', '#881337'),
			'burgundy'	=> array('#7f1d1d', '#7f1d1d'),
			'rose'		=> array('#db2777', '#9d174d'),
			'orchid'	=> array('#c026d3', '#86198f'),
			'plum'		=> array('#75458b', '#543164'),
			'lavender'	=> array('#8b5cf6', '#5b21b6'),
			'indigo'	=> array('#4f46e5', '#3730a3'),
			'navy'		=> array('#1e3a8a', '#1e3a8a'),
			'steel'		=> array('#4b6c8a', '#2f4a63'),
			'slate'		=> array('#475569', '#334155'),
			'graphite'	=> array('#3f3f46', '#27272a'),
			'chocolate'	=> array('#92400e', '#78350f'),
		);
	}

	/**
	 * Every colour of a design preset: light mixes of the main colour for the backgrounds,
	 * the dark shade for the links, the categories and the buttons.
	 *
	 * @param string $main	#rrggbb
	 * @param string $dark	#rrggbb
	 * @return array
	 */
	public static function preset_palette($main, $dark)
	{
		$white = '#ffffff';
		$colours = array_map(function ($field)
		{
			return $field[1];
		}, self::colours());

		$header = self::readable_background($main);

		return array_merge($colours, array(
			'page'			=> self::mix($main, $white, 0.94),
			'text'			=> self::mix($dark, '#374151', 0.5),
			'link'			=> $dark,
			'link_hover'	=> self::mix($dark, '#000000', 0.3),
			'header'		=> $header,
			'header_text'	=> self::readable($header),
			'navbar'		=> self::mix($main, $white, 0.82),
			'category'		=> $dark,
			'category_text'	=> self::readable($dark),
			'row'			=> self::mix($main, $white, 0.92),
			'row_hover'		=> self::mix($main, $white, 0.84),
			'post_one'		=> self::mix($main, $white, 0.96),
			'post_two'		=> self::mix($main, $white, 0.91),
			'quote'			=> self::mix($main, $white, 0.88),
			'quote_border'	=> self::mix($main, $white, 0.65),
			'panel'			=> self::mix($main, $white, 0.92),
			'button_text'	=> $dark,
		));
	}

	/**
	 * Appearance settings kept from a form or from storage: colours, font and sizes; empty values
	 * (prosilver) are left out.
	 *
	 * @param array	$input
	 * @param bool	$strict	Throw on a wrong value instead of leaving it out
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	public static function clean_settings(array $input, $strict = false)
	{
		$settings = array();

		foreach (self::colours() as $key => $field)
		{
			$value = isset($input[$key]) ? strtolower(trim((string) $input[$key])) : '';
			if ($value === '')
			{
				continue;
			}

			if (!self::is_colour($value))
			{
				if ($strict)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_COLOUR_INVALID');
				}
				continue;
			}
			$settings[$key] = $value;
		}

		$font = isset($input['font']) ? (string) $input['font'] : '';
		if ($font !== '')
		{
			if (isset(self::fonts()[$font]))
			{
				$settings['font'] = $font;
			}
			else if ($strict)
			{
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FONT_INVALID');
			}
		}

		foreach (self::sizes() as $key => $field)
		{
			$value = isset($input[$key]) ? trim((string) $input[$key]) : '';
			if ($value === '')
			{
				continue;
			}

			if (!ctype_digit($value) || (int) $value < $field[0] || (int) $value > $field[1])
			{
				if ($strict)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SIZE_INVALID');
				}
				continue;
			}
			$settings[$key] = (int) $value;
		}

		return $settings;
	}

	/**
	 * Whether the value is a #rrggbb colour in lower case.
	 *
	 * @param string $value
	 * @return bool
	 */
	public static function is_colour($value)
	{
		return (bool) preg_match('/^#[0-9a-f]{6}$/', $value);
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
	 * Contrast ratio (WCAG) of two colours, from 1 to 21.
	 *
	 * @param string $first		#rrggbb
	 * @param string $second	#rrggbb
	 * @return float
	 */
	public static function contrast($first, $second)
	{
		$values = array(self::luminance($first), self::luminance($second));

		return (max($values) + 0.05) / (min($values) + 0.05);
	}

	/**
	 * White or very dark grey, whichever reads best on the background.
	 *
	 * @param string $background	#rrggbb
	 * @return string
	 */
	public static function readable($background)
	{
		return self::contrast('#ffffff', $background) >= self::contrast('#1f2937', $background) ? '#ffffff' : '#1f2937';
	}

	/**
	 * Background darkened, only as much as needed, when neither white nor dark grey reads on it.
	 *
	 * @param string $background	#rrggbb
	 * @return string
	 */
	public static function readable_background($background)
	{
		while (self::contrast(self::readable($background), $background) < self::CONTRAST_MIN)
		{
			$background = self::mix($background, '#000000', 0.04);
		}

		return $background;
	}

	/**
	 * Texts whose colour is not readable enough on their background, for a set of settings.
	 *
	 * @param array $settings
	 * @return array Text key => array(background key, ratio)
	 */
	public static function low_contrasts(array $settings)
	{
		$colours = self::colours();
		$low = array();

		foreach (self::contrasts() as $text => $background)
		{
			$ratio = self::contrast(
				isset($settings[$text]) ? $settings[$text] : $colours[$text][1],
				isset($settings[$background]) ? $settings[$background] : $colours[$background][1]
			);

			if ($ratio < self::CONTRAST_MIN)
			{
				$low[$text] = array($background, round($ratio, 1));
			}
		}

		return $low;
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
