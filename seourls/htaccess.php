<?php
/**
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace bryxfr\seourls;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Web server rules (contrib/htaccess.txt) in the .htaccess file of the board, between two markers, right after
 * "RewriteEngine on". Removing them also takes out what is left of them: a marker alone, or lines of
 * contrib/htaccess.txt pasted by hand. Nothing happens when the file is missing or cannot be written.
 */
class htaccess
{
	const BEGIN = '# BEGIN bryxfr/seourls';
	const END = '# END bryxfr/seourls';

	/** Result of add(). */
	const FAILED = 0;
	const PRESENT = 1;
	const WRITTEN = 2;

	private $root_path;
	private $ext_path;

	/**
	 * @param string $root_path	phpBB root path
	 * @param string $ext_path	Path of this extension
	 */
	public function __construct(string $root_path, string $ext_path)
	{
		$this->root_path = $root_path;
		$this->ext_path = $ext_path;
	}

	/** Rules added: FAILED, PRESENT (already in the file) or WRITTEN. */
	public function add(): int
	{
		return $this->write(true);
	}

	/** Rules removed. */
	public function remove(): void
	{
		$this->write(false);
	}

	private function write(bool $add): int
	{
		$file = $this->root_path . '.htaccess';

		if (!is_file($file) || !is_readable($file))
		{
			return self::FAILED;
		}
		$content = (string) file_get_contents($file);
		$eol = strpos($content, "\r\n") !== false ? "\r\n" : "\n";
		$lines = $this->lines();
		$rules = array_values(array_filter($lines, static function ($line)
		{
			return strpos($line, 'Rewrite') === 0;
		}));
		$cleaned = $this->clean($content, $lines);

		if ($add)
		{
			if ($rules === array() || !preg_match('~^[ \t]*RewriteEngine[ \t]+on[ \t]*\R~mi', $cleaned, $match, PREG_OFFSET_CAPTURE))
			{
				return self::FAILED;
			}
			$at = $match[0][1] + strlen($match[0][0]);
			$cleaned = substr($cleaned, 0, $at) . self::BEGIN . $eol . implode($eol, $rules) . $eol . self::END . $eol . substr($cleaned, $at);
		}

		if ($cleaned === $content)
		{
			return $add ? self::PRESENT : self::FAILED;
		}

		if (!is_writable($file) || file_put_contents($file, $cleaned, LOCK_EX) === false)
		{
			// Rules pasted by hand in a file that cannot be written are still in use.
			return $add && $this->present($content, $rules) ? self::PRESENT : self::FAILED;
		}

		return $add ? self::WRITTEN : self::FAILED;
	}

	/**
	 * Content without the rules: blocks between the markers, markers left alone, and lines of contrib/htaccess.txt.
	 *
	 * @param string $content	Content of the .htaccess file
	 * @param array $lines		Lines of contrib/htaccess.txt
	 * @return string
	 */
	private function clean(string $content, array $lines): string
	{
		$begin = preg_quote(self::BEGIN, '~');
		$end = preg_quote(self::END, '~');
		$content = (string) preg_replace('~^[ \t]*' . $begin . '.*?' . $end . '[ \t]*(?:\R|$)~ms', '', $content);
		$content = (string) preg_replace('~^[ \t]*(?:' . $begin . '|' . $end . ')[ \t]*(?:\R|$)~m', '', $content);

		foreach ($lines as $line)
		{
			$content = (string) preg_replace('~^[ \t]*' . preg_quote($line, '~') . '[ \t]*(?:\R|$)~m', '', $content);
		}

		return $content;
	}

	/**
	 * Every rule is in the file, in the order of contrib/htaccess.txt.
	 *
	 * @param string $content	Content of the .htaccess file
	 * @param array $rules		Rewrite lines of contrib/htaccess.txt
	 * @return bool
	 */
	private function present(string $content, array $rules): bool
	{
		$offset = 0;

		foreach ($rules as $rule)
		{
			if (!preg_match('~^[ \t]*' . preg_quote($rule, '~') . '[ \t]*\r?$~m', $content, $match, PREG_OFFSET_CAPTURE, $offset))
			{
				return false;
			}
			$offset = $match[0][1] + strlen($match[0][0]);
		}

		return $rules !== array();
	}

	/** Lines of contrib/htaccess.txt, without blank lines. */
	private function lines(): array
	{
		$lines = @file($this->ext_path . 'contrib/htaccess.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

		return is_array($lines) ? array_values(array_filter(array_map('trim', $lines), 'strlen')) : array();
	}
}
