<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\urls;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Web server rules (contrib/htaccess.txt) in the .htaccess file of the board, right after the "RewriteEngine on" of
 * phpBB: the last one before the phpBB rule that sends other requests to app.php, so a "RewriteEngine On" added above
 * by the host (HTTPS redirection, cache) is never used.
 *
 * Readable addresses on: the rules are between the BEGIN and END markers.
 * Readable addresses off, extension disabled or its data deleted: the same addresses are sent by a 301 redirection to
 * their phpBB page, between the KEPT_BEGIN and KEPT_END markers, so readable addresses already shared or indexed keep
 * working. The phpBB address carries KEPT_PARAM: browsers keep in cache the 301 of the extension from the plain phpBB
 * address to the readable one, which would bring them back here in a loop.
 *
 * Writing also takes out what is left of earlier rules: a marker alone, lines of contrib/htaccess.txt pasted by hand,
 * or redirections written for another path of the board. Lines that the host panel added inside a block of the extension
 * are kept, right above the new block.
 * A block left by the former SEO Urls extension (FORMER markers) is replaced in the same way, so it is never doubled.
 * KEPT_PARAM keeps the name it had there: it is part of addresses that browsers may still have in cache.
 *
 * The file is read and written under an exclusive lock, copied first to BACKUP, then read again: a write that
 * cannot be checked puts the file back as it was. Nothing happens when the file is missing or cannot be written, or
 * when the board path cannot be written safely in a redirection rule.
 */
class htaccess
{
	const BEGIN = '# BEGIN bryxfr/seosuite';
	const END = '# END bryxfr/seosuite';
	const KEPT_BEGIN = '# BEGIN bryxfr/seosuite readable addresses redirected';
	const KEPT_END = '# END bryxfr/seosuite readable addresses redirected';

	/** First and last markers of the blocks left by the former SEO Urls extension. */
	const FORMER = array(
		array('# BEGIN bryxfr/seourls', '# END bryxfr/seourls'),
		array('# BEGIN bryxfr/seourls readable addresses redirected', '# END bryxfr/seourls readable addresses redirected'),
	);

	/** Parameter of the phpBB addresses reached by a readable address of the disabled extension. */
	const KEPT_PARAM = 'seourls';

	/** Copy of the .htaccess file before the last change, in the board root. */
	const BACKUP = '.htaccess.bryxfr-seosuite.bak';

	/** Results of add() and keep(). */
	const FAILED = 0;
	const PRESENT = 1;
	const WRITTEN = 2;

	/** States of the rules of the enabled extension, given by state(). */
	const STATE_INTACT = 'INTACT';
	const STATE_MISSING = 'MISSING';
	const STATE_ALTERED = 'ALTERED';
	const STATE_UNREADABLE = 'UNREADABLE';

	/** phpBB rule that sends the other requests to app.php: the rules of the extension must come before it. */
	const PHPBB_RULE = '~^[ \t]*RewriteRule[ \t]+.*\bapp\.php\b~mi';

	/** Redirections of the disabled extension, whatever the path of the board when they were written. */
	const REDIRECTIONS = '~^[ \t]*RewriteRule[ \t]+\S+[ \t]+\S*[?&]' . self::KEPT_PARAM . '=0[ \t]+\[[^\]\r\n]*R=301\][ \t]*(?:\R|$)~m';

	/** Place of the removed block in the cleaned content, while it is written. */
	const PLACE = "\0bryxfr/seosuite\0\n";

	/** "RewriteEngine on" line. */
	const ENGINE = '~^[ \t]*RewriteEngine[ \t]+on[ \t]*\R~mi';

	/** @var string */
	private $root_path;

	/** @var string */
	private $ext_path;

	/** @var string Path of the board in its address, with a slash at both ends; read when the file is written */
	private $script_path;

	/**
	 * Constructor
	 *
	 * @param string $root_path		phpBB root path
	 * @param string $ext_path		Path of this extension
	 */
	public function __construct(string $root_path, string $ext_path)
	{
		$this->root_path = $root_path;
		$this->ext_path = $ext_path;
	}

	/**
	 * Object for this board.
	 *
	 * @param \phpbb\config\config $config	Not used any more; the services compiled before an update still give it
	 * @param string $root_path				phpBB root path
	 * @return self
	 */
	public static function create(\phpbb\config\config $config, string $root_path): self
	{
		return new self($root_path, dirname(__DIR__) . '/');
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
	 * State of the rules of the enabled extension in the .htaccess file.
	 *
	 * INTACT: one block, as in contrib/htaccess.txt, after "RewriteEngine on" and before the phpBB rule (or the
	 * lines pasted by hand without markers); MISSING: no rule and no marker; ALTERED: anything else (lines changed,
	 * added or taken out, marker alone, block moved, redirections of the disabled extension); UNREADABLE: no file.
	 *
	 * @return string STATE_INTACT, STATE_MISSING, STATE_ALTERED or STATE_UNREADABLE
	 */
	public function state(): string
	{
		$file = $this->root_path . '.htaccess';
		$rules = $this->rules($this->lines());

		if ($rules === array() || !is_file($file) || !is_readable($file))
		{
			return self::STATE_UNREADABLE;
		}
		$content = (string) @file_get_contents($file);

		if (preg_match(self::REDIRECTIONS, $content))
		{
			return self::STATE_ALTERED;
		}
		$counts = array_map(function ($marker) use ($content)
		{
			return preg_match_all($this->marker($marker), $content);
		}, array_merge(...self::markers()));

		if (!array_filter($counts))
		{
			return $this->present($content, $rules) ? self::STATE_INTACT : self::STATE_MISSING;
		}

		// One block, the one of the enabled extension: the first pair of markers
		if (array_filter($counts) !== array(1, 1) || !preg_match($this->block(self::BEGIN, self::END), $content, $match, PREG_OFFSET_CAPTURE))
		{
			return self::STATE_ALTERED;
		}
		$block = array_values(array_filter(array_map('trim', preg_split('~[\r\n]+~', $match[1][0])), 'strlen'));
		$at = $match[0][1];
		$engine = preg_match(self::ENGINE, substr($content, 0, $at));
		$phpbb = preg_match(self::PHPBB_RULE, $content, $rule, PREG_OFFSET_CAPTURE) ? $rule[0][1] : PHP_INT_MAX;

		return $block === $rules && $engine && $at < $phpbb ? self::STATE_INTACT : self::STATE_ALTERED;
	}

	/**
	 * Lines to paste by hand when the file cannot be written: the block of the enabled extension.
	 *
	 * @return string
	 */
	public function expected(): string
	{
		$rules = $this->rules($this->lines());

		return $rules === array() ? '' : implode("\n", array_merge(array(self::BEGIN), $rules, array(self::END)));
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

		// Path of the request: phpBB ignores a wrong "Script path" setting. On the command line, path of the setting.
		$this->script_path = parse_url(generate_board_url(), PHP_URL_PATH) . '/';

		// Spaces, quotes, backslashes, $ and % have a meaning in a rewrite rule: a broken rule would stop the whole board.
		if ($redirect && preg_match('~[\s"\'\\\\$%]~', $this->script_path))
		{
			return self::FAILED;
		}
		$lines = $this->lines();
		$rules = $this->rules($lines);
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
			$host = array();
			$cleaned = $this->clean($content, $lines, $host);
			$place = strpos($cleaned, self::PLACE);
			$cleaned = str_replace(self::PLACE, '', $cleaned);
			$at = $this->anchor($cleaned, $place === false ? null : $place);

			if ($rules === array() || $at === null)
			{
				return self::FAILED;
			}

			// Lines of the host found inside a block stay above the new block.
			$added = array_merge($host, array($begin), $written, array($end));
			$cleaned = substr($cleaned, 0, $at) . implode($eol, $added) . $eol . substr($cleaned, $at);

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
	 * Content without the rules: redirections, blocks between markers, markers left alone, and lines of
	 * contrib/htaccess.txt.
	 *
	 * The other lines found inside a block (added by the host panel or by hand) are taken out with the block and
	 * given back in $host, so they are never lost. The first block of the enabled or disabled extension is replaced by
	 * PLACE, so the new block can be written at the same place.
	 *
	 * @param string $content	Content of the .htaccess file
	 * @param array $lines		Lines of contrib/htaccess.txt
	 * @param array $host		Lines of the host found inside the blocks (output)
	 * @return string
	 */
	private function clean(string $content, array $lines, array &$host): string
	{
		$markers = self::markers();
		$own = array_merge($lines, array_merge(...$markers));
		$place = self::PLACE;
		$content = (string) preg_replace(self::REDIRECTIONS, '', $content);

		foreach ($markers as $pair)
		{
			$content = (string) preg_replace_callback($this->block($pair[0], $pair[1]), function ($match) use ($own, &$host, &$place)
			{
				// Not \R: without the u modifier it also cuts the characters that hold the byte 85, such as a check mark
				foreach (preg_split('~[\r\n]+~', $match[1]) as $line)
				{
					if (trim($line) !== '' && !in_array(trim($line), $own, true))
					{
						$host[] = rtrim($line);
					}
				}
				$replaced = $place;
				$place = '';

				return $replaced;
			}, $content);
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
	 * Position of the block: right after the "RewriteEngine on" line of phpBB (the last one before the phpBB rule that
	 * sends other requests to app.php, or the first one of the file when there is no such rule), or the place of the
	 * former block when it is between that line and the phpBB rule.
	 *
	 * @param string $content	Content of the .htaccess file, without the blocks
	 * @param int|null $place	Place of the former block
	 * @return int|null Offset, null without "RewriteEngine on"
	 */
	private function anchor(string $content, ?int $place): ?int
	{
		$phpbb = preg_match(self::PHPBB_RULE, $content, $rule, PREG_OFFSET_CAPTURE) ? $rule[0][1] : null;

		if (!preg_match_all(self::ENGINE, $content, $matches, PREG_OFFSET_CAPTURE))
		{
			return null;
		}
		$at = null;

		foreach ($matches[0] as $match)
		{
			if ($at === null || ($phpbb !== null && $match[1] < $phpbb))
			{
				$at = $match[1] + strlen($match[0]);
			}
		}

		return $place !== null && $place >= $at && ($phpbb === null || $place <= $phpbb) ? $place : $at;
	}

	/**
	 * First and last markers of every block the extension may find, its own ones first.
	 *
	 * @return array
	 */
	private static function markers(): array
	{
		return array_merge(array(
			array(self::BEGIN, self::END),
			array(self::KEPT_BEGIN, self::KEPT_END),
		), self::FORMER);
	}

	/**
	 * Pattern of a block between two markers; the lines inside are in the first group.
	 *
	 * @param string $begin	First marker
	 * @param string $end	Last marker
	 * @return string
	 */
	private function block(string $begin, string $end): string
	{
		return '~^[ \t]*' . preg_quote($begin, '~') . '[ \t]*\R(.*?)^[ \t]*' . preg_quote($end, '~') . '[ \t]*(?:\R|$)~ms';
	}

	/**
	 * Pattern of a marker alone on its line.
	 *
	 * @param string $marker	Marker
	 * @return string
	 */
	private function marker(string $marker): string
	{
		return '~^[ \t]*' . preg_quote($marker, '~') . '[ \t]*\r?$~m';
	}

	/**
	 * Rewrite lines (RewriteCond, RewriteRule) of contrib/htaccess.txt.
	 *
	 * @param array $lines	Lines of contrib/htaccess.txt
	 * @return array
	 */
	private function rules(array $lines): array
	{
		return array_values(array_filter($lines, static function ($line)
		{
			return strpos($line, 'Rewrite') === 0;
		}));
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
