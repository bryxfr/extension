<?php
/**
 *
 * Tools for the bryxfr extensions of the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\tools;

use bryxfr\nightmode\palette;

/**
 * Night version of a style sheet: the same rules, in the same order, with their colours only.
 *
 * The scope of the night mode is written in :where(), which adds nothing to the weight of a selector. A night rule
 * then wins or loses against another one exactly as the original rule does.
 *
 * The style sheets of the extensions are loaded after the night one: their night rules keep the weight of the scope.
 */
class night_stylesheet
{
	/** Class set on the html element in night mode */
	const SCOPE = '.bryxfr-night';

	/** @var string Folder of the night images */
	protected $images;

	/** @var string Address of this folder, from the style sheet written */
	protected $images_url;

	/** @var bool Whether the original style sheets are loaded after the night one */
	protected $later;

	/**
	 * Constructor
	 *
	 * @param string $images		Folder of the night images, named after the original ones
	 * @param string $images_url	Address of this folder, from the style sheet written
	 * @param bool   $later			Whether the original style sheets are loaded after the night one
	 */
	public function __construct($images, $images_url, $later = false)
	{
		$this->images = $images;
		$this->images_url = $images_url;
		$this->later = $later;
	}

	/**
	 * Night version of a style sheet.
	 *
	 * @param string $css
	 * @return string
	 */
	public function convert($css)
	{
		// Characters written \"…\" in a style sheet never hold a brace in phpBB: a simple reading is enough
		$css = preg_replace('#/\*.*?\*/#s', '', $css);
		$css = preg_replace('#@(?:import|charset)[^;]*;#', '', $css);

		return $this->rules($css, '');
	}

	/**
	 * Night version of the rules of a style sheet or of a conditional group.
	 *
	 * @param string $css
	 * @param string $indent
	 * @return string
	 */
	protected function rules($css, $indent)
	{
		$night = '';

		preg_match_all('#([^{}]+)\{((?:[^{}]|\{[^{}]*\})*)\}#', $css, $rules, PREG_SET_ORDER);

		foreach ($rules as $rule)
		{
			$prelude = trim(preg_replace('/\s+/', ' ', $rule[1]));

			if ($prelude[0] === '@')
			{
				$group = preg_match('/^@(?:media|supports)\b/', $prelude) ? $this->rules($rule[2], $indent . "\t") : '';
				$night .= $group !== '' ? $indent . $prelude . " {\n" . $group . $indent . "}\n\n" : '';
				continue;
			}

			$declarations = $this->declarations($rule[2]);

			if ($declarations)
			{
				$night .= $indent . $this->selectors($prelude, $indent) . " {\n$indent\t" . implode("\n$indent\t", $declarations) . "\n$indent}\n\n";
			}
		}

		return $night;
	}

	/**
	 * Selectors limited to the night mode.
	 *
	 * @param string $selectors
	 * @param string $indent
	 * @return string
	 */
	protected function selectors($selectors, $indent)
	{
		return implode(",\n" . $indent, array_map(function ($selector)
		{
			$selector = trim($selector);

			if ($this->later)
			{
				return self::SCOPE . ' ' . $selector;
			}

			return preg_match('/^html\b/', $selector)
				? 'html:where(' . self::SCOPE . ')' . substr($selector, 4)
				: ':where(' . self::SCOPE . ') ' . $selector;
		}, explode(',', $selectors)));
	}

	/**
	 * Night version of the declarations that carry a colour, or that take one away.
	 *
	 * @param string $css
	 * @return array
	 */
	protected function declarations($css)
	{
		$night = array();

		foreach (preg_split('/;(?![^(]*\))/', $css) as $declaration)
		{
			if (!preg_match('/^\s*([a-z-]+)\s*:\s*(.*?)\s*(!important)?\s*$/is', $declaration, $match))
			{
				continue;
			}

			$property = strtolower($match[1]);
			$value = preg_replace('/\s+/', ' ', $match[2]);
			$important = isset($match[3]) ? ' !important' : '';
			$role = palette::role($property);

			// Prefixed gradients are for browsers that do not know :where()
			if ($role === '' || preg_match('/-(?:webkit|moz|ms|o)-|progid/', $value))
			{
				continue;
			}

			foreach ($this->declaration($property, $value, $role) as $name => $colour)
			{
				$night[$name] = $name . ': ' . $colour . $important . ';';
			}
		}

		return $night;
	}

	/**
	 * Night version of a declaration.
	 *
	 * @param string $property
	 * @param string $value
	 * @param string $role
	 * @return array Property => value
	 */
	protected function declaration($property, $value, $role)
	{
		if ($role === 'background')
		{
			return $this->background($property, $value);
		}

		$colour = palette::value($this->colour($value), $role);

		// border-color and border-top-color keep their values, the shorthands give theirs to the colour
		if (!preg_match('/^(?:border|outline)/', $property) || preg_match('/-color$/', $property))
		{
			return array($property => palette::value($value, $role));
		}

		return $colour !== '' ? array($property . '-color' => $colour) : array();
	}

	/**
	 * Night version of a background: the night image when there is one. An image that belongs to a light background goes
	 * away with it, any other one stays.
	 *
	 * @param string $property
	 * @param string $value
	 * @return array Property => value
	 */
	protected function background($property, $value)
	{
		$colour = $this->colour($value);

		if ($property === 'background-color' || strpos($value, 'gradient(') !== false)
		{
			return array($property => palette::value($value, 'background'));
		}

		preg_match('#([\w-]+)\.\w+(?:\?[^"\')]*)?["\']?\)#', $value, $file);
		$night = array();
		$found = $file ? glob($this->images . '/' . $file[1] . '.*') : array();

		if ($found)
		{
			$night['background-image'] = 'url("' . $this->images_url . '/' . basename($found[0]) . '")';
		}
		else if ($file ? palette::is_light($colour) : preg_match('/(?<![\w-])none(?![\w-])/', $value))
		{
			$night['background-image'] = 'none';
		}

		if ($property === 'background')
		{
			$night['background-color'] = $colour !== '' ? palette::value($colour, 'background') : 'transparent';
		}

		return $night;
	}

	/**
	 * The first colour of a value: a literal one, or a custom property.
	 *
	 * @param string $value
	 * @return string Empty without a colour
	 */
	protected function colour($value)
	{
		$value = preg_replace('/url\([^)]*\)/', '', $value);
		$names = implode('|', array_keys(palette::NAMED));

		return preg_match('/var\((?:[^()]|\([^()]*\))*\)|#[0-9a-f]{3,8}\b|rgba?\([^()]*\)|(?<![\w-])(?:' . $names . ')(?![\w-])/i', $value, $match) ? $match[0] : '';
	}
}
