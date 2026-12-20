<?php
/**
 *
 * SEO Urls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Web server rules (contrib/htaccess.txt) in the .htaccess file of the board, right after "RewriteEngine on".
 *
 * Enabled extension: the rules are between the BEGIN and END markers.
 * Disabled or removed extension: the same addresses are sent by a 301 redirection to their phpBB page, between the
 * KEPT_BEGIN and KEPT_END markers, so readable addresses already shared or indexed keep working. The phpBB address
 * carries KEPT_PARAM: browsers keep in cache the 301 of the extension from the plain phpBB address to the readable
 * one, which would bring them back here in a loop.
 *
 * Writing also takes out what is left of earlier rules: a marker alone, or lines of contrib/htaccess.txt pasted
 * by hand. The file is read and written under an exclusive lock, copied first to BACKUP, then read again: a write that
 * cannot be checked puts the file back as it was. Nothing happens when the file is missing or cannot be written, or
 * when the board path cannot be written safely in a redirection rule.
 */
class htaccess
{
	const BEGIN = '# BEGIN bryxfr/seourls';
	const END = '# END bryxfr/seourls';
	const KEPT_BEGIN = '# BEGIN bryxfr/seourls readable addresses redirected';
	const KEPT_END = '# END bryxfr/seourls readable addresses redirected';

	/** Parameter of the phpBB addresses reached by a readable address of the disabled extension. */
	const KEPT_PARAM = 'seourls';

	/** Copy of the .htaccess file before the last change, in the board root. */
	const BACKUP = '.htaccess.bryxfr-seourls.bak';

	/** Results of add() and keep(). */
	const FAILED = 0;
	const PRESENT = 1;
	const WRITTEN = 2;

	/** @var string */
	private $root_path;

	/** @var string */
	private $ext_path;

	/** @var string */
	private $script_path;

	/**
	 * Constructor
	 *
	 * @param string $root_path		phpBB root path
	 * @param string $ext_path		Path of this extension
	 * @param string $script_path	Path of the board in its address (config script_path)
	 */
	public function __construct(string $root_path, string $ext_path, string $script_path)
	{
		$this->root_path = $root_path;
		$this->ext_path = $ext_path;
		$this->script_path = rtrim($script_path, '/') . '/';
	}

	/**
	 * Rules of the enabled extension.
	 *
	 * @return int FAILED, PRESENT (already in the file) or WRITTEN
	 */
	public function add(): int
	{
		return $this->write(self::BEGIN, self::END, false);
	}

	/**
	 * Redirections of the readable addresses of the disabled or removed extension.
	 *
	 * @return int FAILED, PRESENT or WRITTEN
	 */
	public function keep(): int
	{
		return $this->write(self::KEPT_BEGIN, self::KEPT_END, true);
	}

	/**
	 * Rules written between two markers.
	 *
	 * @param string $begin		First marker
	 * @param string $end		Last marker
	 * @param bool $redirect	301 redirections to the phpBB addresses instead of internal rewrites
	 * @return int FAILED, PRESENT or WRITTEN
	 */
	private function write(string $begin, string $end, bool $redirect): int
	{
		$file = $this->root_path . '.htaccess';

		if (!is_file($file) || !is_readable($file) || is_link($file) || is_link($this->root_path . self::BACKUP))
		{
			return self::FAILED;
		}

		// Spaces, quotes, backslashes, $ and % have a meaning in a rewrite rule: a broken rule would stop the whole board.
		if ($redirect && preg_match('~[\s"\'\\\\$%]~', $this->script_path))
		{
			return self::FAILED;
		}
		$lines = $this->lines();
		$rules = array_values(array_filter($lines, static function ($line)
		{
			return strpos($line, 'Rewrite') === 0;
		}));
		$written = $redirect ? array_map(array($this, 'redirection'), $rules) : $rules;
		$handle = is_writable($file) ? @fopen($file, 'r+') : false;

		if ($handle === false)
		{
			// Rules pasted by hand in a file that cannot be written are still in use.
			return $this->present((string) file_get_contents($file), $written) ? self::PRESENT : self::FAILED;
		}

		// Read, change and write under one lock: a concurrent writer (another extension, the host) cannot be overwritten.
		if (!flock($handle, LOCK_EX))
		{
			fclose($handle);

			return self::FAILED;
		}

		try
		{
			$content = (string) stream_get_contents($handle);
			$eol = strpos($content, "\r\n") !== false ? "\r\n" : "\n";
			$cleaned = $this->clean($content, $lines);

			if ($rules === array() || !preg_match('~^[ \t]*RewriteEngine[ \t]+on[ \t]*\R~mi', $cleaned, $match, PREG_OFFSET_CAPTURE))
			{
				return self::FAILED;
			}
			$at = $match[0][1] + strlen($match[0][0]);
			$cleaned = substr($cleaned, 0, $at) . $begin . $eol . implode($eol, $written) . $eol . $end . $eol . substr($cleaned, $at);

			if ($cleaned === $content)
			{
				return self::PRESENT;
			}

			// Copy of the file as it was, kept next to it (.ht* files are never served by Apache).
			if (@file_put_contents($this->root_path . self::BACKUP, $content) !== strlen($content))
			{
				return self::FAILED;
			}

			if (!$this->replace($handle, $cleaned))
			{
				// Partial write: the file as it was is put back.
				$this->replace($handle, $content);

				return self::FAILED;
			}

			return self::WRITTEN;
		}
		finally
		{
			flock($handle, LOCK_UN);
			fclose($handle);
		}
	}

	/**
	 * Content of the open file replaced by $content, then read again to check it.
	 *
	 * @param resource $handle	File opened in r+ mode and locked
	 * @param string $content	New content
	 * @return bool
	 */
	private function replace($handle, string $content): bool
	{
		if (!rewind($handle) || !ftruncate($handle, 0) || fwrite($handle, $content) !== strlen($content) || !fflush($handle) || !rewind($handle))
		{
			return false;
		}

		return stream_get_contents($handle) === $content;
	}

	/**
	 * Rewrite rule turned into a 301 redirection to its phpBB address, with KEPT_PARAM; conditions stay the same.
	 *
	 * @param string $rule	Rewrite line of contrib/htaccess.txt
	 * @return string
	 */
	private function redirection(string $rule): string
	{
		if (!preg_match('~^RewriteRule[ \t]+(\S+)[ \t]+(\S+)[ \t]+\[([^\]]*)\]$~', $rule, $match))
		{
			return $rule;
		}
		$target = $this->script_path . $match[2] . (strpos($match[2], '?') === false ? '?' : '&') . self::KEPT_PARAM . '=0';

		return 'RewriteRule ' . $match[1] . ' ' . $target . ' [' . $match[3] . ',R=301]';
	}

	/**
	 * Content without the rules: blocks between markers, markers left alone, and lines of contrib/htaccess.txt.
	 *
	 * @param string $content	Content of the .htaccess file
	 * @param array $lines		Lines of contrib/htaccess.txt
	 * @return string
	 */
	private function clean(string $content, array $lines): string
	{
		$markers = array(
			array(self::BEGIN, self::END),
			array(self::KEPT_BEGIN, self::KEPT_END),
		);

		foreach ($markers as $pair)
		{
			$begin = preg_quote($pair[0], '~');
			$end = preg_quote($pair[1], '~');
			$content = (string) preg_replace('~^[ \t]*' . $begin . '[ \t]*\R.*?^[ \t]*' . $end . '[ \t]*(?:\R|$)~ms', '', $content);
		}
		$lines = array_merge(array_merge(...$markers), $lines);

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

	/**
	 * Lines of contrib/htaccess.txt, without blank lines.
	 *
	 * @return array
	 */
	private function lines(): array
	{
		$lines = @file($this->ext_path . 'contrib/htaccess.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

		return is_array($lines) ? array_values(array_filter(array_map('trim', $lines), 'strlen')) : array();
	}
}
