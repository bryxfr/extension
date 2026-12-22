#!/usr/bin/env php
<?php
/**
 *
 * Night style sheets of Night Mode, from the style sheets of phpBB.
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
Usage: php tools/nightmode.php <phpBB folder>

Writes the two night style sheets of bryxfr/nightmode again, for a new version of phpBB:
  - styles/prosilver/theme/nightmode.css, from the style sheets of prosilver
  - adm/style/nightmode_acp.css, from the style sheet of the administration

Both end with the rules written by hand in tools/nightmode/. The colours follow bryxfr/nightmode/palette.php, the night
colours of the custom properties of Theme Editor follow the colours of bryxfr/theme/catalogue.php.

USAGE;

$phpbb = isset($argv[1]) ? rtrim($argv[1], '/') : '';

if (!is_file($phpbb . '/styles/prosilver/theme/colours.css') || !is_file($phpbb . '/adm/style/admin.css'))
{
	fwrite(STDERR, $usage);
	exit(1);
}

$repository = dirname(__DIR__);
$extension = $repository . '/bryxfr/nightmode';

require $extension . '/palette.php';
require $repository . '/bryxfr/theme/catalogue.php';
require __DIR__ . '/src/night_stylesheet.php';

use bryxfr\nightmode\palette;
use bryxfr\theme\catalogue;
use bryxfr\tools\night_stylesheet;

$board_images = $extension . '/styles/prosilver/theme/images';
$acp_images = $extension . '/adm/style/images';

// Style sheets of prosilver, in the order of its stylesheet.css, then the one of the pages that send files
$theme = $phpbb . '/styles/prosilver/theme/';
preg_match_all('#@import url\("([\w-]+\.css)#', file_get_contents($theme . 'stylesheet.css'), $imports);
$sources = array();

foreach (array_merge($imports[1], array('plupload.css')) as $name)
{
	$sources['styles/prosilver/theme/' . $name] = $theme . $name;
}

write_sheet($extension . '/styles/prosilver/theme/nightmode.css', array_merge(
	array('Colours of Theme Editor, used by the extensions' => theme_variables()),
	convert_sheets($sources, new night_stylesheet($board_images, 'images')),
	array(
		'Images shown by the pages, not by the style sheets'	=> image_rules($board_images, 'images'),
		'Rules written by hand: tools/nightmode/board.css'		=> file_get_contents(__DIR__ . '/nightmode/board.css'),
	)
));

$board_url = '../../styles/prosilver/theme/images';

// Pages of the bryxfr extensions: the style sheet that they share, then those of their own
$pages = array('bryxfr_page.css' => $extension . '/adm/style/bryxfr_page.css');

foreach (glob($repository . '/bryxfr/*/adm/style/*.css') as $file)
{
	if (!in_array(basename($file), array('bryxfr_page.css', 'nightmode_acp.css'), true))
	{
		$pages[substr($file, strlen($repository) + 1)] = $file;
	}
}

write_sheet($extension . '/adm/style/nightmode_acp.css', array_merge(
	convert_sheets(array('adm/style/admin.css' => $phpbb . '/adm/style/admin.css'), new night_stylesheet($acp_images, 'images')),
	convert_sheets($pages, new night_stylesheet($acp_images, 'images', true)),
	array(
		'Images shown by the pages, not by the style sheets'	=> image_rules($acp_images, 'images') . image_rules($board_images, $board_url),
		'Rules written by hand: tools/nightmode/acp.css'		=> file_get_contents(__DIR__ . '/nightmode/acp.css'),
	)
));

/**
 * Night version of each style sheet.
 *
 * @param array				$sources	Name => file
 * @param night_stylesheet	$converter
 * @return array Name => CSS
 */
function convert_sheets(array $sources, night_stylesheet $converter)
{
	return array_map(function ($file) use ($converter)
	{
		return $converter->convert(file_get_contents($file));
	}, $sources);
}

/**
 * Night values of the custom properties of Theme Editor, for the colours that no theme sets.
 *
 * @return string
 */
function theme_variables()
{
	$colours = array_map(function ($field)
	{
		return array($field[1], $field[3]);
	}, catalogue::colours());
	$css = 'html' . night_stylesheet::SCOPE . " {\n";

	foreach (palette::colours($colours, catalogue::contrasts()) as $name => $colour)
	{
		$css .= "\t--bryxfr-theme-" . str_replace('_', '-', $name) . ': ' . $colour . ";\n";
	}

	return $css . "}\n";
}

/**
 * Rules that show the night version of the images written in the pages: smilies, icons, avatar by default.
 *
 * @param string $folder	Folder of the night images
 * @param string $url		Address of this folder, from the style sheet written
 * @return string
 */
function image_rules($folder, $url)
{
	$css = '';
	$scope = ':where(' . night_stylesheet::SCOPE . ') ';

	foreach (glob($folder . '/{*,*/*,*/*/*}.png', GLOB_BRACE) as $file)
	{
		$name = substr($file, strlen($folder) + 1, -4);

		// At the top of the folder, the images of the style sheets, but for these ones
		if (strpos($name, '/') === false && !preg_match('/^(?:no_avatar|icon_(?:sub)?folder)/', $name))
		{
			continue;
		}

		$css .= $scope . 'img[src$="images/' . $name . '.gif"] { content: url("' . $url . '/' . $name . '.png"); }' . "\n";

		// The icons of the topics are backgrounds written in the pages
		if (strpos($name, 'icons/') === 0)
		{
			$css .= $scope . '[style*="images/' . $name . '.gif"] { background-image: url("' . $url . '/' . $name . '.png") !important; }' . "\n";
		}
	}

	return $css;
}

/**
 * Write a style sheet, each part after its name.
 *
 * @param string	$file
 * @param array		$parts	Name => CSS
 * @return void
 */
function write_sheet($file, array $parts)
{
	$css = "/* Written by tools/nightmode.php: change the tool or the files it reads, not this one. */\n";

	foreach ($parts as $name => $part)
	{
		$css .= trim($part) !== '' ? "\n/* " . $name . " */\n\n" . trim($part) . "\n" : '';
	}

	file_put_contents($file, $css);
	echo substr($file, strlen(dirname(__DIR__)) + 1), ': ', round(strlen($css) / 1024), " KiB\n";
}
