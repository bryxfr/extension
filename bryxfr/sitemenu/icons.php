<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu;

/**
 * Icons of Font Awesome Free 7, drawn in the page as SVG: phpBB only ships the font of Font Awesome 4.
 *
 * An icon is stored as style/name: solid/house, regular/star, brands/github. The files of icons/ are written by
 * tools/fontawesome.php and only read when the menu goes into the cache and in the ACP.
 */
class icons
{
	/** Styles, in the order they are searched for a name given without style */
	const STYLES = array('solid', 'brands', 'regular');

	/** Style classes of Font Awesome 5 and later */
	const STYLE_CLASSES = array(
		'fa-solid'		=> 'solid',
		'fas'			=> 'solid',
		'fa-regular'	=> 'regular',
		'far'			=> 'regular',
		'fa-brands'		=> 'brands',
		'fab'			=> 'brands',
	);

	/** @var array Content of the files of icons/ already read, by name */
	protected static $files = array();

	/**
	 * Stored name of an icon, empty when there is no such icon.
	 *
	 * @param string $icon Stored name, name or classes of any version of Font Awesome, or <i> tag copied from its site
	 * @return string
	 */
	public static function name($icon)
	{
		$icon = strtolower(trim($icon));

		if (preg_match('#^([a-z]+)/([a-z0-9-]+)$#D', $icon, $match))
		{
			return self::exists($match[1], $match[2]) ? $icon : '';
		}

		$classes = preg_split('#\s+#', preg_replace('#^<i\s[^>]*?class\s*=\s*["\']?([^"\'>]*).*$#s', '$1', $icon));
		$style = '';

		foreach ($classes as $class)
		{
			if (isset(self::STYLE_CLASSES[$class]))
			{
				$style = self::STYLE_CLASSES[$class];
			}
		}

		// The other classes give the size or the movement: they are not names of icons
		foreach (array_diff($classes, array('fa'), array_keys(self::STYLE_CLASSES)) as $class)
		{
			$name = self::find(preg_replace('#^fa-#', '', $class), $style);

			if ($name !== '')
			{
				return $name;
			}
		}

		return '';
	}

	/**
	 * Drawing of an icon, in the colour of the text; empty when there is no such icon.
	 *
	 * @param string $icon Stored name
	 * @return string HTML
	 */
	public static function svg($icon)
	{
		list($style, $name) = array_pad(explode('/', $icon, 2), 2, '');

		if (!self::exists($style, $name))
		{
			return '';
		}

		list($box, $path) = self::file($style)['icons'][$name];

		return '<svg class="bryxfr-sitemenu-icon" viewBox="' . $box . '" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $path . '"/></svg>';
	}

	/**
	 * Stored names of all icons, sorted by name.
	 *
	 * @return array
	 */
	public static function names()
	{
		$names = array();

		foreach (self::STYLES as $style)
		{
			foreach (array_keys(self::file($style)['icons']) as $name)
			{
				$names[$name . ' ' . $style] = $style . '/' . $name;
			}
		}

		ksort($names, SORT_STRING);

		return array_values($names);
	}

	/**
	 * Icon of a name without style, or of a given style.
	 *
	 * @param string $name
	 * @param string $style Empty when unknown
	 * @return string Stored name, empty when there is no such icon
	 */
	protected static function find($name, $style)
	{
		$names = self::file('names');
		$styles = $style !== '' ? array($style) : self::STYLES;

		if ($style === '')
		{
			// Names of Font Awesome 4: those that changed, then the outlined icons, "star-o" being the regular "star"
			if (isset($names['renamed'][$name]))
			{
				return $names['renamed'][$name];
			}

			if (substr($name, -2) === '-o')
			{
				$name = substr($name, 0, -2);
				$styles = array('regular');
			}
		}

		$name = isset($names['aliases'][$name]) ? $names['aliases'][$name] : $name;

		foreach ($styles as $style)
		{
			if (self::exists($style, $name))
			{
				return $style . '/' . $name;
			}
		}

		return '';
	}

	/**
	 * Whether an icon exists.
	 *
	 * @param string $style
	 * @param string $name
	 * @return bool
	 */
	protected static function exists($style, $name)
	{
		return in_array($style, self::STYLES, true) && isset(self::file($style)['icons'][$name]);
	}

	/**
	 * Content of a file of icons/.
	 *
	 * @param string $name A style, or "names"
	 * @return array
	 */
	protected static function file($name)
	{
		if (!isset(self::$files[$name]))
		{
			self::$files[$name] = json_decode(file_get_contents(__DIR__ . '/icons/' . $name . '.json'), true);
		}

		return self::$files[$name];
	}
}
