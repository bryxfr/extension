<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\robots;

use bryxfr\seosuite\sitemap\generator as sitemap;
use bryxfr\seosuite\urls\switcher;
use bryxfr\seosuite\urls\url;

/**
 * Builds the robots.txt file of the board and tells which crawlers are refused.
 */
class generator
{
	/** @var string Cache entry of the generated file */
	const CACHE_KEY = '_bryxfr_seosuite_robots';

	/** @var int Lifetime of the cached file, in seconds */
	const CACHE_TTL = 3600;

	/** @var int Most unwanted crawlers */
	const MAX_BLOCKED = 200;

	/** @var int Most sitemap addresses */
	const MAX_SITEMAPS = 50;

	/** @var int Longest text of custom rules */
	const MAX_CUSTOM = 10000;

	/** @var string Product token of a crawler, as used on a User-agent line */
	const TOKEN_REGEX = '#^[A-Za-z0-9._-]{1,64}$#';

	/** @var array Fields allowed in custom rules (RFC 9309 and common extensions) */
	const FIELDS = array('user-agent', 'allow', 'disallow', 'crawl-delay', 'sitemap', 'clean-param', 'host');

	/** @var array Folders of phpBB that crawlers have no reason to read */
	const PRIVATE_FOLDERS = array('adm', 'bin', 'cache', 'config', 'docs', 'files', 'includes', 'install', 'language', 'phpbb', 'store', 'vendor');

	/** @var array Scripts of phpBB with private, personal or endless pages */
	const PRIVATE_SCRIPTS = array('cron.php', 'mcp.php', 'memberlist.php', 'posting.php', 'report.php', 'search.php', 'ucp.php', 'viewonline.php');

	/** @var array Letters followed by a number in the readable addresses of the groups and the profiles */
	const PRIVATE_LETTERS = array('g', 'u');

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\config\db_text					$config_text
	 * @param \phpbb\db\driver\driver_interface		$db
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\config\db_text $config_text, \phpbb\db\driver\driver_interface $db)
	{
		$this->cache = $cache;
		$this->config = $config;
		$this->config_text = $config_text;
		$this->db = $db;
	}

	/**
	 * The robots.txt file, from the cache when possible.
	 *
	 * @return string
	 */
	public function get()
	{
		$parts = $this->cache->get(self::CACHE_KEY);

		// An older version kept the whole file
		if (!is_array($parts))
		{
			$parts = $this->parts();
			$this->cache->put(self::CACHE_KEY, $parts, self::CACHE_TTL);
		}

		return $this->write($parts);
	}

	/**
	 * Drops the cached file, after a change of the settings.
	 *
	 * @return void
	 */
	public function clear()
	{
		$this->cache->destroy(self::CACHE_KEY);
		$this->cache->destroy(self::CACHE_KEY . '_agents');
	}

	/**
	 * Builds the robots.txt file from the settings.
	 *
	 * @return string
	 */
	public function build()
	{
		return $this->write($this->parts());
	}

	/**
	 * Parts of the file read in the database: refused crawlers, custom rules and sitemap addresses typed.
	 *
	 * @return array
	 */
	protected function parts()
	{
		$texts = $this->texts();

		return array(
			'refused'	=> $this->refused_tokens($texts['bryxfr_seosuite_robots_blocked']),
			'custom'	=> self::lines($texts['bryxfr_seosuite_robots_custom']),
			'sitemaps'	=> self::lines($texts['bryxfr_seosuite_robots_sitemaps']),
		);
	}

	/**
	 * Writes the file from its parts. The path and the address of the board depend on the request: they are never kept in
	 * the cache.
	 *
	 * @param array $parts
	 * @return string
	 */
	protected function write(array $parts)
	{
		$lines = array();

		// Refused crawlers share one group, closed to the whole board
		if ($parts['refused'])
		{
			foreach ($parts['refused'] as $token)
			{
				$lines[] = 'User-agent: ' . $token;
			}
			$lines[] = 'Disallow: ' . $this->board_path();
			$lines[] = '';
		}

		$lines[] = 'User-agent: *';
		$rules = $this->config['bryxfr_seosuite_robots_phpbb_rules'] ? $this->phpbb_rules() : array();

		// An empty Disallow lets every other crawler read the whole board, and ends the group before the custom rules
		$lines = array_merge($lines, $rules ?: array('Disallow:'));

		if ($parts['custom'])
		{
			$lines[] = '';
			$lines = array_merge($lines, $parts['custom']);
		}

		$sitemaps = $this->sitemaps($parts['sitemaps']);

		if ($sitemaps)
		{
			$lines[] = '';

			foreach ($sitemaps as $url)
			{
				$lines[] = 'Sitemap: ' . $url;
			}
		}

		return implode("\n", $lines) . "\n";
	}

	/**
	 * Whether a visitor's browser string belongs to an unwanted crawler of the list.
	 *
	 * @param string $browser
	 * @return bool
	 */
	public function is_blocked_agent($browser)
	{
		if ($browser === '')
		{
			return false;
		}

		$tokens = $this->cache->get(self::CACHE_KEY . '_agents');

		if ($tokens === false)
		{
			$tokens = self::tokens($this->config_text->get('bryxfr_seosuite_robots_blocked'));
			$this->cache->put(self::CACHE_KEY . '_agents', $tokens, self::CACHE_TTL);
		}

		foreach ($tokens as $token)
		{
			if (stripos($browser, $token) !== false)
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Identifier of the special group of AI crawlers (phpBB 3.3.15 or later), 0 when the board has none.
	 *
	 * @return int
	 */
	public function ai_group_id()
	{
		$sql = 'SELECT group_id
			FROM ' . GROUPS_TABLE . "
			WHERE group_name = 'AI_CRAWLERS'
				AND group_type = " . GROUP_SPECIAL;
		$result = $this->db->sql_query($sql, self::CACHE_TTL);
		$group_id = (int) $this->db->sql_fetchfield('group_id');
		$this->db->sql_freeresult($result);

		return $group_id;
	}

	/**
	 * Product tokens of the crawlers of the AI crawlers group, as listed in ACP > Bots.
	 *
	 * @return array
	 */
	public function ai_tokens()
	{
		$group_id = $this->ai_group_id();

		if (!$group_id)
		{
			return array();
		}

		$sql = 'SELECT b.bot_agent
			FROM ' . BOTS_TABLE . ' b, ' . USERS_TABLE . ' u
			WHERE u.user_id = b.user_id
				AND u.group_id = ' . (int) $group_id . '
			ORDER BY b.bot_agent';
		$result = $this->db->sql_query($sql);
		$tokens = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			// "GPTBot/" or "facebookexternalhit/" become the tokens "GPTBot" and "facebookexternalhit"
			if (preg_match('#^[A-Za-z0-9_-]+#', $row['bot_agent'], $match))
			{
				$tokens[strtolower($match[0])] = $match[0];
			}
		}
		$this->db->sql_freeresult($result);

		return array_values($tokens);
	}

	/**
	 * Rules that close the private parts of phpBB, under the path of the board.
	 *
	 * @return array
	 */
	public function phpbb_rules()
	{
		$path = $this->board_path();
		$rules = array();

		foreach (self::PRIVATE_FOLDERS as $folder)
		{
			$rules[] = 'Disallow: ' . $path . $folder . '/';
		}

		foreach (self::PRIVATE_SCRIPTS as $script)
		{
			$rules[] = 'Disallow: ' . $path . $script;
		}

		// The same pages under their readable addresses. The word alone or with parameters: /contact must not close
		// another page of the site such as /contact-us
		if (!empty($this->config[switcher::ENABLED]))
		{
			foreach (array_keys(url::words()) as $word)
			{
				$rules[] = 'Disallow: ' . $path . $word . '$';
				$rules[] = 'Disallow: ' . $path . $word . '?';
			}

			foreach (self::PRIVATE_LETTERS as $letter)
			{
				foreach (range(1, 9) as $digit)
				{
					$rules[] = 'Disallow: ' . $path . $letter . $digit;
				}
			}
		}

		// Attachments follow forum permissions; avatars stay readable
		$rules[] = 'Disallow: ' . $path . 'download/file.php';
		$rules[] = 'Allow: ' . $path . 'download/file.php?avatar=';

		return $rules;
	}

	/**
	 * Path of the board on its domain, with a slash at both ends.
	 *
	 * @return string
	 */
	public function board_path()
	{
		return parse_url(generate_board_url(), PHP_URL_PATH) . '/';
	}

	/**
	 * Address of a file served by the board, with or without the URL rewriting of phpBB.
	 *
	 * @param string $name
	 * @return string
	 */
	public function file_url($name)
	{
		return generate_board_url() . '/' . ($this->config['enable_mod_rewrite'] ? '' : 'app.php/') . $name;
	}

	/**
	 * Address of the sitemap of the board, when it is served and asked for.
	 *
	 * @return string Empty string otherwise
	 */
	public function sitemap_url()
	{
		if (!$this->config['bryxfr_seosuite_robots_sitemap_ext'] || empty($this->config[sitemap::ENABLED]))
		{
			return '';
		}

		return $this->file_url('sitemap.xml');
	}

	/**
	 * Tokens of the crawlers closed to the whole board: unwanted crawlers, then AI crawlers when they are refused.
	 *
	 * @param string $blocked
	 * @return array
	 */
	protected function refused_tokens($blocked)
	{
		$tokens = self::tokens($blocked);

		if ($this->config['bryxfr_seosuite_robots_ai_disallow'])
		{
			$tokens = array_merge($tokens, $this->ai_tokens());
		}

		// One User-agent line per crawler, whatever the case
		return array_values(array_intersect_key($tokens, array_unique(array_map('strtolower', $tokens))));
	}

	/**
	 * Sitemap addresses: the typed ones, then the one of the board.
	 *
	 * @param array $urls Typed addresses
	 * @return array
	 */
	protected function sitemaps(array $urls)
	{
		$board_sitemap = $this->sitemap_url();

		if ($board_sitemap !== '' && !in_array($board_sitemap, $urls, true))
		{
			$urls[] = $board_sitemap;
		}

		return $urls;
	}

	/**
	 * Texts of the settings.
	 *
	 * @return array
	 */
	protected function texts()
	{
		return array_merge(array(
			'bryxfr_seosuite_robots_blocked'	=> '',
			'bryxfr_seosuite_robots_custom'		=> '',
			'bryxfr_seosuite_robots_sitemaps'	=> '',
		), array_map('utf8_decode_ncr', $this->config_text->get_array(array(
			'bryxfr_seosuite_robots_blocked',
			'bryxfr_seosuite_robots_custom',
			'bryxfr_seosuite_robots_sitemaps',
		))));
	}

	/**
	 * Lines of a text, trimmed, without the empty ones.
	 *
	 * @param string $text
	 * @return array
	 */
	public static function lines($text)
	{
		return array_values(array_filter(array_map('trim', preg_split('#\R#u', (string) $text)), 'strlen'));
	}

	/**
	 * Valid crawler tokens of a text, one per line.
	 *
	 * @param string $text
	 * @return array
	 */
	public static function tokens($text)
	{
		return array_values(array_filter(self::lines($text), function ($line) {
			return (bool) preg_match(self::TOKEN_REGEX, $line);
		}));
	}

	/**
	 * Whether a line of custom rules is a comment or a known field followed by its value.
	 *
	 * @param string $line
	 * @return bool
	 */
	public static function valid_rule($line)
	{
		if ($line[0] === '#')
		{
			return true;
		}

		if (!preg_match('#^([A-Za-z-]+)\s*:\s*[^\s\#]*(\s+[^\s\#]+)?\s*(\#.*)?$#', $line, $match))
		{
			return false;
		}
		$field = strtolower($match[1]);

		// Only Clean-param has a second value: the path after the parameters
		return in_array($field, self::FIELDS, true) && (empty($match[2]) || $field === 'clean-param');
	}

	/**
	 * Whether a sitemap address is an absolute http(s) address.
	 *
	 * @param string $url
	 * @return bool
	 */
	public static function valid_url($url)
	{
		return strlen($url) <= 255 && preg_match('#^https?://[^\s/?\#]\S*$#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
	}
}
