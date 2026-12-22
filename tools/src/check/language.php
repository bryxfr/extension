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
use Symfony\Component\Finder\Finder;

/**
 * Compares the en and fr language packs, and checks the typography of the French texts
 */
class language implements check_interface
{
	const LANGUAGES = array('en', 'fr');

	/** Conversions of sprintf(), with their optional argument number */
	const SPRINTF_PATTERN = '#%(?:(\d+)\$)?[-+0]*\d*(?:\.\d+)?([bcdeEfFgGosuxX])#';

	/** Template variables, such as {U_TOPIC} */
	const VARIABLE_PATTERN = '#\{[A-Z][A-Z0-9_.]*\}#';

	/**
	 * Mistakes of French typography, as phpBB's own French pack avoids them. A closing
	 * guillemet without an opening one is an arrow of the admin log.
	 */
	const FRENCH_PATTERNS = array(
		'ordinary space before : ; ? ! or %, use a no-break space'	=> '# (?:[;?!]|%%|%(?=[\s.,;<]|$)|:(?=[\s<\[]|$))#',
		'ordinary space inside « », use a no-break space'			=> '#« |«[^»]* »#',
		'straight apostrophe, use ’'								=> "#\\p{L}'\\p{L}#u",
	);

	/**
	 * {@inheritdoc}
	 */
	public function get_name()
	{
		return 'language';
	}

	/**
	 * {@inheritdoc}
	 */
	public function run(array $extensions, report $report)
	{
		// The language files stop when phpBB does not load them
		if (!defined('IN_PHPBB'))
		{
			define('IN_PHPBB', true);
		}

		foreach ($extensions as $name => $path)
		{
			$files = array();

			foreach (self::LANGUAGES as $language)
			{
				$files[$language] = $this->find_files("$path/language/$language");
			}

			if (!array_filter($files))
			{
				$report->add($name, report::NOTICE, 'No en or fr language file');
				continue;
			}

			foreach ($this->only_in_one($files) as list($present, $missing, $file))
			{
				$report->add($name, report::ERROR, "language/$missing/$file is missing, language/$present/$file exists");
			}

			foreach (array_intersect($files['en'], $files['fr']) as $file)
			{
				$this->compare_file($name, $path, $file, $report);
			}
		}
	}

	/**
	 * List the files of a language pack
	 *
	 * @param string $path Path of the language pack
	 * @return array Paths of the files in the pack
	 */
	protected function find_files($path)
	{
		$files = array();

		if (is_dir($path))
		{
			foreach (Finder::create()->files()->in($path)->sortByName() as $file)
			{
				$files[] = $file->getRelativePathname();
			}
		}

		return $files;
	}

	/**
	 * Compare the en and fr versions of a file
	 *
	 * @param string $name   Name of the extension
	 * @param string $path   Path of the extension
	 * @param string $file   Path of the file in the language packs
	 * @param report $report Report that receives the messages
	 */
	protected function compare_file($name, $path, $file, report $report)
	{
		$entries = array();

		foreach (self::LANGUAGES as $language)
		{
			$full_path = "$path/language/$language/$file";

			try
			{
				// E-mail templates are compared as a single entry
				$entries[$language] = (substr($file, -4) === '.php') ? $this->load($full_path) : array('' => file_get_contents($full_path));
			}
			catch (\Throwable $e)
			{
				$report->add($name, report::ERROR, "language/$language/$file cannot be loaded: " . $e->getMessage());
				return;
			}
		}

		$this->compare_entries($name, $file, $entries, $report);
	}

	/**
	 * Load the entries of a language file
	 *
	 * @param string $path Path of the file
	 * @return array
	 */
	protected function load($path)
	{
		$lang = array();

		include $path;

		return $lang;
	}

	/**
	 * Compare the en and fr entries of a file or of an array
	 *
	 * @param string $name    Name of the extension
	 * @param string $context File, then key of the array, displayed in the messages
	 * @param array  $entries Entries by language
	 * @param report $report  Report that receives the messages
	 */
	protected function compare_entries($name, $context, array $entries, report $report)
	{
		foreach ($this->only_in_one(array_map('array_keys', $entries)) as list($present, $missing, $key))
		{
			$report->add($name, report::ERROR, "$context: $key is missing in $missing, exists in $present");
		}

		foreach (array_intersect_key($entries['en'], $entries['fr']) as $key => $en)
		{
			$fr = $entries['fr'][$key];
			$label = ($key === '') ? $context : "$context: $key";

			if (is_array($en) !== is_array($fr))
			{
				$report->add($name, report::ERROR, "$label is an array in only one language");
			}
			else if (is_array($en) && !($this->is_plural($en) && $this->is_plural($fr)))
			{
				$this->compare_entries($name, $label, array('en' => $en, 'fr' => $fr), $report);
			}
			else
			{
				$this->compare_text($name, $label, (array) $en, (array) $fr, $report);
			}
		}
	}

	/**
	 * Compare a text, or its plural forms, and check the typography of the French one
	 *
	 * @param string $name   Name of the extension
	 * @param string $label  File and key displayed in the messages
	 * @param array  $en     English text, by plural form
	 * @param array  $fr     French text, by plural form
	 * @param report $report Report that receives the messages
	 */
	protected function compare_text($name, $label, array $en, array $fr, report $report)
	{
		// The form for 0 is optional, en and fr share the two others
		$forms = array(
			'en'	=> array_diff(array_keys($en), array(0)),
			'fr'	=> array_diff(array_keys($fr), array(0)),
		);

		foreach ($this->only_in_one($forms) as list($present, $missing, $form))
		{
			$report->add($name, report::WARNING, "$label: plural form $form is missing in $missing, exists in $present");
		}

		foreach (array('en' => $en, 'fr' => $fr) as $language => $texts)
		{
			if (in_array('', array_map('trim', $texts), true))
			{
				$report->add($name, report::WARNING, "$label is empty in $language");
			}
		}

		foreach (self::FRENCH_PATTERNS as $mistake => $pattern)
		{
			if (preg_grep($pattern, $fr))
			{
				$report->add($name, report::WARNING, "$label in fr: $mistake");
			}
		}

		$placeholders = array(
			'en'	=> $this->get_placeholders($en),
			'fr'	=> $this->get_placeholders($fr),
		);

		foreach ($this->only_in_one($placeholders) as list($present, $missing, $placeholder))
		{
			$report->add($name, report::ERROR, "$label: placeholder $placeholder is missing in $missing, exists in $present");
		}
	}

	/**
	 * Whether an array holds the plural forms of a text
	 *
	 * @param array $entry Language entry
	 * @return bool
	 */
	protected function is_plural(array $entry)
	{
		return $entry && $entry === array_filter($entry, 'is_string') && !array_filter(array_keys($entry), 'is_string');
	}

	/**
	 * List the placeholders of a text; a plural form may leave out the number,
	 * so the forms are read together
	 *
	 * @param array $texts Text, by plural form
	 * @return array Conversions of sprintf() as %1$s, and template variables
	 */
	protected function get_placeholders(array $texts)
	{
		$placeholders = array();

		foreach ($texts as $text)
		{
			$position = 0;
			preg_match_all(self::SPRINTF_PATTERN, str_replace('%%', '', $text), $matches, PREG_SET_ORDER);

			foreach ($matches as $match)
			{
				$argument = ($match[1] !== '') ? $match[1] : ++$position;
				$placeholders[] = '%' . $argument . '$' . $match[2];
			}

			preg_match_all(self::VARIABLE_PATTERN, $text, $matches);
			$placeholders = array_merge($placeholders, $matches[0]);
		}

		return array_unique($placeholders);
	}

	/**
	 * List the values that only one language has
	 *
	 * @param array $values Values by language
	 * @return array Rows of (language that has the value, language that misses it, value)
	 */
	protected function only_in_one(array $values)
	{
		$rows = array();

		foreach (array(array('en', 'fr'), array('fr', 'en')) as list($present, $missing))
		{
			foreach (array_diff($values[$present], $values[$missing]) as $value)
			{
				$rows[] = array($present, $missing, $value);
			}
		}

		return $rows;
	}
}
