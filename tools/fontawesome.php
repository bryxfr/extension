#!/usr/bin/env php
<?php
/**
 *
 * Icons of Site Menu, from the package of Font Awesome Free.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (PHP_SAPI !== 'cli')
{
	exit;
}

$usage = <<<'USAGE'
Usage: php tools/fontawesome.php <package folder>

Writes bryxfr/sitemenu/icons/ again from the npm package of Font Awesome Free, for a new version:

  npm pack @fortawesome/fontawesome-free
  tar xzf fortawesome-fontawesome-free-*.tgz
  php tools/fontawesome.php package

USAGE;

// Longest name kept, style included: the size of the column item_icon of Site Menu
const NAME_MAX = 40;

$package = isset($argv[1]) ? rtrim($argv[1], '/') : '';
$target = dirname(__DIR__) . '/bryxfr/sitemenu/icons/';

if (!is_file($package . '/metadata/icon-families.json') || !is_file($package . '/metadata/shims.yml'))
{
	fwrite(STDERR, $usage);
	exit(1);
}

$version = json_decode(file_get_contents($package . '/package.json'), true)['version'];
$licence = "Font Awesome Free $version by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free (Icons: CC BY 4.0)";
$icons = array('solid' => array(), 'brands' => array(), 'regular' => array());
$aliases = array();

foreach (json_decode(file_get_contents($package . '/metadata/icon-families.json'), true) as $name => $icon)
{
	foreach ($icon['svgs']['classic'] as $style => $svg)
	{
		if (strlen($style . '/' . $name) <= NAME_MAX)
		{
			$icons[$style][$name] = array(implode(' ', $svg['viewBox']), $svg['path']);
		}
	}

	foreach (isset($icon['aliases']['names']) ? $icon['aliases']['names'] : array() as $alias)
	{
		$aliases[$alias] = (string) $name;
	}
}

// Names of Font Awesome 4 that changed: "name:", then "  prefix: far" (solid when missing) and "  name: new-name"
$renamed = array();
$styles = array('far' => 'regular', 'fab' => 'brands');
preg_match_all('#^([a-z0-9-]+):\n(?:  prefix: (\w+)\n)?(?:  name: (\S+)\n)?#m', file_get_contents($package . '/metadata/shims.yml'), $shims, PREG_SET_ORDER);

foreach ($shims as $shim)
{
	$style = isset($shim[2], $styles[$shim[2]]) ? $styles[$shim[2]] : 'solid';
	$name = isset($shim[3]) ? $shim[3] : $shim[1];

	if (isset($icons[$style][$name]))
	{
		$renamed[$shim[1]] = $style . '/' . $name;
	}
}

foreach ($icons as $style => $list)
{
	ksort($list, SORT_STRING);
	write_json($target . $style . '.json', array('licence' => $licence, 'icons' => $list));
	echo $style, ': ', count($list), " icons\n";
}

ksort($aliases, SORT_STRING);
ksort($renamed, SORT_STRING);
write_json($target . 'names.json', array('licence' => $licence, 'renamed' => $renamed, 'aliases' => $aliases));
echo count($renamed), ' names of Font Awesome 4, ', count($aliases), " aliases\n";

copy($package . '/LICENSE.txt', $target . 'font-awesome.txt');

/**
 * Write a list as JSON, one entry per line so that two versions can be compared
 *
 * @param string	$file
 * @param array		$sections	Text, or list of entries by name
 * @return void
 */
function write_json($file, array $sections)
{
	$parts = array();

	foreach ($sections as $section => $entries)
	{
		if (is_array($entries))
		{
			$lines = array();

			foreach ($entries as $name => $entry)
			{
				$lines[] = json_encode((string) $name) . ':' . json_encode($entry, JSON_UNESCAPED_SLASHES);
			}

			$parts[] = json_encode($section) . ":{\n" . implode(",\n", $lines) . "\n}";
		}
		else
		{
			$parts[] = json_encode($section) . ':' . json_encode($entries, JSON_UNESCAPED_SLASHES);
		}
	}

	file_put_contents($file, "{\n" . implode(",\n", $parts) . "\n}\n");
}
