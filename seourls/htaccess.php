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
 * Web server rules (contrib/htaccess.txt) in the .htaccess file of the board, right after "RewriteEngine on".
 *
 * Enabled extension: the rules are between the BEGIN and END markers.
 * Disabled or removed extension: the same addresses are sent by a 301 redirection to their phpBB page, between the
 * KEPT_BEGIN and KEPT_END markers, so readable addresses already shared or indexed keep working. The phpBB address
 * carries KEPT_PARAM: browsers keep in cache the 301 of the extension from the plain phpBB address to the readable
 * one, which would bring them back here in a loop.
 *
 * Writing also takes out what is left of earlier rules: a marker alone, or lines of contrib/htaccess.txt pasted
 * by hand. Nothing happens when the file is missing or cannot be written.
 */
class htaccess
{
	const BEGIN = '# BEGIN bryxfr/seourls';
	const END = '# END bryxfr/seourls';
	const KEPT_BEGIN = '# BEGIN bryxfr/seourls readable addresses redirected';
	const KEPT_END = '# END bryxfr/seourls readable addresses redirected';

	/** Parameter of the phpBB addresses reached by a readable address of the disabled extension. */
	const KEPT_PARAM = 'seourls';

	/** Markers of version 1.0.2, internal rewrite instead of redirection. */
	const OLD_BEGIN = '# BEGIN bryxfr/seourls readable addresses kept';
	const OLD_END = '# END bryxfr/seourls readable addresses kept';

	/** Result of add(). */
	const FAILED = 0;
	const PRESENT = 1;
	const WRITTEN = 2;

	private $root_path;
	private $ext_path;
	private $script_path;

	/**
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

	/** Rules of the enabled extension: FAILED, PRESENT (already in the file) or WRITTEN. */
	public function add(): int
	{
		return $this->write(self::BEGIN, self::END, false);
	}

	/** Redirections of the readable addresses of the disabled or removed extension. */
	public function keep(): void
	{
		$this->write(self::KEPT_BEGIN, self::KEPT_END, true);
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
		$written = $redirect ? array_map(array($this, 'redirection'), $rules) : $rules;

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

		if (!is_writable($file) || file_put_contents($file, $cleaned, LOCK_EX) === false)
		{
			// Rules pasted by hand in a file that cannot be written are still in use.
			return $this->present($content, $written) ? self::PRESENT : self::FAILED;
		}

		return self::WRITTEN;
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
			array(self::OLD_BEGIN, self::OLD_END),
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

	/** Lines of contrib/htaccess.txt, without blank lines. */
	private function lines(): array
	{
		$lines = @file($this->ext_path . 'contrib/htaccess.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

		return is_array($lines) ? array_values(array_filter(array_map('trim', $lines), 'strlen')) : array();
	}
}
