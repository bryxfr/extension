<?php
/**
 *
 * Checks for the bryxfr extensions of the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\tools\check;

use bryxfr\tools\report;

/**
 * Compares the files that several extensions carry in the same version: the extensions stay independent of each
 * other, so each one has its own copy
 */
class shared_files implements check_interface
{
	/** Paths of the files in the extensions; an extension may leave out those it does not use */
	const FILES = array(
		'acp/settings_page.php',
		'acp/tabs.php',
		'adm/style/bryxfr_footer.html',
		'adm/style/bryxfr_header.html',
		'adm/style/bryxfr_macros.html',
		'adm/style/bryxfr_page.css',
		'adm/style/bryxfr_settings.html',
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_name()
	{
		return 'shared';
	}

	/**
	 * {@inheritdoc}
	 */
	public function run(array $extensions, report $report)
	{
		foreach (self::FILES as $file)
		{
			$versions = $this->read_versions(dirname(reset($extensions)), $file);
			$names = array_keys(array_intersect_key($versions, $extensions));

			if (count(array_unique($versions)) < 2)
			{
				continue;
			}

			$counts = array_count_values($versions);
			arsort($counts);
			$common = key($counts);

			foreach ($names as $name)
			{
				if ($versions[$name] !== $common)
				{
					$report->add($name, report::ERROR, "$file is not the same file as in the other extensions");
				}
			}
		}
	}

	/**
	 * Read a file in every extension, whatever the extensions being checked
	 *
	 * @param string $root Folder of the extensions
	 * @param string $file Path of the file in the extensions
	 * @return array Hash of the file, without the name of the extension, by extension
	 */
	protected function read_versions($root, $file)
	{
		$versions = array();

		foreach (glob("$root/*/$file") as $path)
		{
			$folder = substr($path, 0, -strlen("/$file"));
			$name = basename($folder);
			$manifest = json_decode(file_get_contents("$folder/composer.json"), true);

			$versions[$name] = sha1(str_replace(
				array_filter(array($manifest['extra']['display-name'] ?? '', $name, strtoupper($name))),
				'*',
				file_get_contents($path)
			));
		}

		return $versions;
	}
}
