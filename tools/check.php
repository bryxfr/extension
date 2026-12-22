#!/usr/bin/env php
<?php
/**
 *
 * Checks for the bryxfr extensions of the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (PHP_SAPI !== 'cli')
{
	exit;
}

const EXIT_CLEAN = 0;
const EXIT_PROBLEMS = 1;
const EXIT_FAILURE = 2;

$usage = <<<'USAGE'
Usage: php tools/check.php [extension ...]

Checks the extensions of the bryxfr/ folder, or only the named ones:
  - PHP syntax of every file (php -l, with the PHP version that runs the script)
  - composer.json (composer validate)
  - EPV, the phpBB extension pre validator
  - en and fr language packs (files, keys, placeholders, plural forms, French typography)
  - files shared by the extensions (same version in each of them)

Example: php tools/check.php membertoolkit seosuite

Exit codes: 0 nothing to fix, 1 errors or warnings found, 2 the script could not run.

USAGE;

$arguments = array_slice($argv, 1);

if (array_intersect(array('-h', '--help'), $arguments))
{
	echo $usage;
	exit(EXIT_CLEAN);
}

// Composer warns when root runs it, the usual user of a cloud container
putenv('COMPOSER_ALLOW_SUPERUSER=1');
$_ENV['COMPOSER_ALLOW_SUPERUSER'] = '1';

// Install the locked dependencies on first use and after a change of the lock file
$autoload = __DIR__ . '/vendor/autoload.php';

if (!is_file($autoload) || filemtime($autoload) < filemtime(__DIR__ . '/composer.lock'))
{
	fwrite(STDERR, "Installing the dependencies of the checks...\n");
	passthru('composer install --no-interaction --no-progress --quiet --working-dir=' . escapeshellarg(__DIR__), $status);

	if ($status !== 0 || !is_file($autoload))
	{
		fwrite(STDERR, "composer install failed in tools/, no check was run.\n");
		exit(EXIT_FAILURE);
	}

	touch($autoload);
}

require $autoload;

$extensions = array();

foreach (glob(dirname(__DIR__) . '/bryxfr/*', GLOB_ONLYDIR) as $path)
{
	$extensions[basename($path)] = $path;
}

if ($arguments)
{
	$names = preg_replace('#^bryxfr/#', '', $arguments);
	$unknown = array_diff($names, array_keys($extensions));

	if ($unknown)
	{
		fwrite(STDERR, 'Unknown extension or option: ' . implode(', ', $unknown) . "\n\n" . $usage);
		exit(EXIT_FAILURE);
	}

	$extensions = array_intersect_key($extensions, array_flip($names));
}

if (!$extensions)
{
	fwrite(STDERR, "No extension found in bryxfr/.\n");
	exit(EXIT_FAILURE);
}

$pool = new \bryxfr\tools\process_pool();
$report = new \bryxfr\tools\report(array_keys($extensions));

$checks = array(
	new \bryxfr\tools\check\php_syntax($pool),
	new \bryxfr\tools\check\composer_manifest($pool),
	new \bryxfr\tools\check\epv($pool),
	new \bryxfr\tools\check\language(),
	new \bryxfr\tools\check\shared_files(),
);

try
{
	foreach ($checks as $check)
	{
		$report->start_check($check->get_name());
		$check->run($extensions, $report);
	}
}
catch (\Exception $e)
{
	fwrite(STDERR, 'The checks stopped: ' . $e->getMessage() . "\n");
	exit(EXIT_FAILURE);
}

$report->display();

exit($report->has_problems() ? EXIT_PROBLEMS : EXIT_CLEAN);
