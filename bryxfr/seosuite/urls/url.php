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

/**
 * Readable addresses, shared by the links written by phpBB (append_sid()) and the addresses received, with no side
 * effect. The number is what counts, the title is only for reading:
 * /f3-forum-name, /f3p25-forum-name, /t12-topic-title, /t12p20-topic-title, /p45, /u5, /g7-group-name, and fixed words
 * for other pages (/memberlist, /staff, /contact, /viewonline, /search, /login, /register, /terms, /privacy, /profile,
 * /privmsg, /post, /report, /modcp).
 *
 * Attachments keep phpBB's download/file.php address: "download" is a real folder of phpBB, which the web server
 * answers with a trailing slash redirection before any rewrite rule.
 */
class url
{
	/**
	 * Fixed words received: phpBB page and forced parameters.
	 *
	 * @return array
	 */
	public static function words(): array
	{
		return array(
			'memberlist'	=> array('memberlist.php', array()),
			'staff'			=> array('memberlist.php', array('mode' => 'team')),
			'contact'		=> array('memberlist.php', array('mode' => 'contactadmin')),
			'viewonline'	=> array('viewonline.php', array()),
			'search'		=> array('search.php', array()),
			'login'			=> array('ucp.php', array('mode' => 'login')),
			'register'		=> array('ucp.php', array('mode' => 'register')),
			'terms'			=> array('ucp.php', array('mode' => 'terms')),
			'privacy'		=> array('ucp.php', array('mode' => 'privacy')),
			'profile'		=> array('ucp.php', array()),
			'privmsg'		=> array('ucp.php', array('i' => 'pm')),
			'post'			=> array('posting.php', array()),
			'report'		=> array('report.php', array()),
			'modcp'			=> array('mcp.php', array()),
		);
	}

	/**
	 * Profile links already written by get_username_string(): phpBB builds memberlist.php?mode=viewprofile&u={USER_ID}
	 * once, then replaces the number outside append_sid(). Each link becomes u5 (prefix and other parameters kept).
	 *
	 * @param string $html	Username string
	 * @return string
	 */
	public static function profile_links(string $html): string
	{
		return (string) preg_replace_callback('~memberlist\.php\?mode=viewprofile&(?:amp;)?u=([0-9]{1,10})(&(?:amp;)?)?~',
			static function (array $match): string
			{
				return 'u' . (int) $match[1] . (isset($match[2]) && $match[2] !== '' ? '?' : '');
			}, $html);
	}

	/**
	 * phpBB pages whose links are rewritten.
	 *
	 * @return array
	 */
	public static function scripts(): array
	{
		return array('index.php', 'viewforum.php', 'viewtopic.php', 'memberlist.php', 'viewonline.php', 'search.php', 'ucp.php',
			'posting.php', 'report.php', 'mcp.php');
	}

	/**
	 * Title reduced for the address: HTML entities decoded (phpBB stores titles escaped), accents removed, lower case,
	 * any other character replaced by a dash, 80 characters at most. Empty for a title without Latin letter or digit.
	 *
	 * @param string $title	Raw title
	 * @return string
	 */
	public static function slug(string $title): string
	{
		$title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$title = strtr($title, array('ß' => 'ss', 'ẞ' => 'SS', 'æ' => 'ae', 'Æ' => 'AE', 'œ' => 'oe', 'Œ' => 'OE', 'ø' => 'o',
			'Ø' => 'O', 'đ' => 'd', 'Đ' => 'D', 'ł' => 'l', 'Ł' => 'L', 'þ' => 'th', 'Þ' => 'TH', 'ð' => 'd', 'Ð' => 'D', 'ı' => 'i'));

		if (class_exists('Normalizer'))
		{
			$normalized = \Normalizer::normalize($title, \Normalizer::FORM_D);
			$title = is_string($normalized) ? (string) preg_replace('/\p{Mn}+/u', '', $normalized) : $title;
		}
		$slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');

		if (strlen($slug) > 80)
		{
			$slug = rtrim(substr($slug, 0, 80), '-');
		}

		return $slug;
	}

	/**
	 * Number and reduced title: f3-forum-name, or f3 alone when the title gives nothing.
	 *
	 * @param string $prefix	Letter and number (f3, t12p20)
	 * @param string $title		Raw title
	 * @return string
	 */
	public static function named(string $prefix, string $title): string
	{
		$slug = self::slug($title);

		return $slug === '' ? $prefix : $prefix . '-' . $slug;
	}

	/**
	 * Parameters of a phpBB link ("a=1&amp;b=2" or array) as an ordered list of pairs array(name, value|null). Values are
	 * kept as they are (already encoded by the caller); null for a parameter without value ("logout").
	 *
	 * @param string|array $params
	 * @return array
	 */
	public static function params($params): array
	{
		$list = array();

		if (is_array($params))
		{
			foreach ($params as $key => $value)
			{
				$list[] = array((string) $key, $value === null ? null : (is_scalar($value) ? (string) $value : $value));
			}

			return $list;
		}

		foreach (explode('&', str_replace('&amp;', '&', (string) $params)) as $piece)
		{
			if ($piece === '')
			{
				continue;
			}
			$pair = explode('=', $piece, 2);
			$list[] = array($pair[0], $pair[1] ?? null);
		}

		return $list;
	}

	/**
	 * Value of a parameter of the list (the last one, like PHP), or null.
	 *
	 * @param array $params		List of pairs
	 * @param string $name		Parameter name
	 * @return mixed
	 */
	public static function param(array $params, string $name)
	{
		$found = null;

		foreach ($params as $pair)
		{
			if ($pair[0] === $name)
			{
				$found = $pair[1];
			}
		}

		return $found;
	}

	/**
	 * Text of a parameter of the list, empty when it is missing or is an array (mode[]=team).
	 *
	 * @param array $params		List of pairs
	 * @param string $name		Parameter name
	 * @return string
	 */
	public static function text(array $params, string $name): string
	{
		$value = self::param($params, $name);

		return is_string($value) ? $value : '';
	}

	/**
	 * List without the named parameters.
	 *
	 * @param array $params		List of pairs
	 * @param array $names		Parameter names to remove
	 * @return array
	 */
	public static function without(array $params, array $names): array
	{
		return array_values(array_filter($params, static function (array $pair) use ($names): bool
		{
			return !in_array($pair[0], $names, true);
		}));
	}

	/**
	 * Valid positive number (id or offset), or null.
	 *
	 * @param mixed $value
	 * @return int|null
	 */
	public static function number($value): ?int
	{
		return is_string($value) && preg_match('/\A[0-9]{1,10}\z/', $value) && (int) $value <= 2147483647 ? (int) $value : null;
	}

	/**
	 * Readable address of a phpBB link.
	 *
	 * $names(type, id) gives the raw title of a forum, topic or group ('forum', 'topic', 'group'), or for a post
	 * array('topic' => id, 'start' => offset) when it is known ('post'), otherwise '' or null.
	 *
	 * @param string $script		phpBB page (viewtopic.php)
	 * @param array $params			List of pairs
	 * @param callable $names		Title provider
	 * @return array|null array('path' => path without prefix, 'rest' => remaining parameters), or null to keep the
	 *                    phpBB address
	 */
	public static function build(string $script, array $params, callable $names): ?array
	{
		$start = self::param($params, 'start');
		$offset = $start === null ? 0 : self::number($start);

		if ($offset === null)
		{
			return null;
		}
		$page = $offset > 0 ? 'p' . $offset : '';

		switch ($script)
		{
			case 'index.php':
				// Board index: the board root, served by the web server's DirectoryIndex (no rule needed).
				return array('path' => '', 'rest' => $params);

			case 'viewforum.php':
				$forum = self::number(self::param($params, 'f'));

				return $forum === null || $forum === 0 ? null : array('path' => self::named('f' . $forum . $page, (string) $names('forum', $forum)),
					'rest' => self::without($params, array('f', 'start')));

			case 'viewtopic.php':
				$post = self::param($params, 'p');

				if ($post !== null)
				{
					$post = self::number($post);

					if ($post === null || $post === 0)
					{
						return null;
					}
					$rest = self::without($params, array('f', 't', 'p', 'start'));

					// "Show this post" of an ignored member: phpBB only shows it when p is its number.
					if (self::param($params, 'view') === 'show')
					{
						return array('path' => 'p' . $post, 'rest' => $rest);
					}
					$known = $names('post', $post);

					if (is_array($known) && isset($known['topic']))
					{
						$topic = (int) $known['topic'];
						$known_page = (int) ($known['start'] ?? 0) > 0 ? 'p' . (int) $known['start'] : '';

						// Page of the topic. phpBB adds the #p anchor itself, after append_sid().
						return array(
							'path'	=> self::named('t' . $topic . $known_page, (string) $names('topic', $topic)),
							'rest'	=> $rest,
						);
					}

					return array('path' => 'p' . $post, 'rest' => $rest);
				}
				$topic = self::number(self::param($params, 't'));

				return $topic === null || $topic === 0 ? null : array('path' => self::named('t' . $topic . $page, (string) $names('topic', $topic)),
					'rest' => self::without($params, array('f', 't', 'start')));

			case 'memberlist.php':
				$mode = self::text($params, 'mode');

				if ($mode === 'viewprofile')
				{
					$user = self::number(self::param($params, 'u'));

					return $user === null || $user === 0 || $start !== null ? null : array('path' => 'u' . $user,
						'rest' => self::without($params, array('mode', 'u')));
				}

				if ($mode === 'group')
				{
					$group = self::number(self::param($params, 'g'));

					return $group === null || $group === 0 ? null : array('path' => self::named('g' . $group . $page, (string) $names('group', $group)),
						'rest' => self::without($params, array('mode', 'g', 'start')));
				}

				if ($mode === 'team' || $mode === 'contactadmin')
				{
					return array('path' => $mode === 'team' ? 'staff' : 'contact', 'rest' => self::without($params, array('mode')));
				}

				return array('path' => 'memberlist', 'rest' => $mode === '' ? self::without($params, array('mode')) : $params);

			case 'ucp.php':
				$module = self::text($params, 'i');
				$mode = self::text($params, 'mode');

				if ($module === 'pm' || $module === 'ucp_pm')
				{
					return array('path' => 'privmsg', 'rest' => self::without($params, array('i')));
				}

				if ($module === '')
				{
					$rest = self::without($params, array('i', 'mode'));

					if ($mode === 'logout')
					{
						return array('path' => 'login', 'rest' => array_merge(array(array('logout', null)), $rest));
					}

					if (in_array($mode, array('login', 'register', 'terms', 'privacy'), true))
					{
						return array('path' => $mode, 'rest' => $rest);
					}
				}

				return array('path' => 'profile', 'rest' => $params);

			case 'viewonline.php':
				return array('path' => 'viewonline', 'rest' => $params);

			case 'search.php':
				return array('path' => 'search', 'rest' => $params);

			case 'posting.php':
				return array('path' => 'post', 'rest' => $params);

			case 'report.php':
				return array('path' => 'report', 'rest' => $params);

			case 'mcp.php':
				return array('path' => 'modcp', 'rest' => $params);
		}

		return null;
	}

	/**
	 * Link where phpBB appended parameters to the result of append_sid() ($url . '&amp;view=print'): when the readable
	 * address has no query string (no sid, no remaining parameter), the first separator becomes "?", otherwise the
	 * parameters would be read as part of the path (page not found). The same is done in an encoded redirect parameter.
	 *
	 * @param string $url		Link
	 * @param string $board		Board address (generate_board_url())
	 * @return string
	 */
	public static function glue(string $url, string $board): string
	{
		if (strpos($url, '&') === false && strpos($url, '%26') === false)
		{
			return $url;
		}
		$readable = '(?:[ftg][0-9]+(?:p[0-9]+)?(?:-[a-z0-9-]+)?|[pu][0-9]+|' . implode('|', array_keys(self::words())) . ')';
		$bases = '(?:\.{1,2}/)+';

		if ($board !== '')
		{
			$bases .= '|' . preg_quote(rtrim($board, '/') . '/', '~') . '|' . preg_quote(rtrim((string) parse_url($board, PHP_URL_PATH), '/') . '/', '~');
		}
		$url = (string) preg_replace('~\A(' . $bases . ')(' . $readable . ')&(?:amp;)?~D', '$1$2?', $url);

		return (string) preg_replace('~([?&;]redirect=(?:\.{1,2}%2F)+)(' . $readable . ')%26~i', '$1$2%3F', $url);
	}

	/**
	 * Received address (path after the board root).
	 *
	 * @param string $tail		Path after the board root
	 * @param array $query		Received parameters (only "logout" counts, /login?logout)
	 * @return array|null array('entry' => phpBB page, 'params' => forced parameters), or null for an address that is
	 *                    not a readable one
	 */
	public static function parse(string $tail, array $query = array()): ?array
	{
		if (preg_match('~\A([ftg])([0-9]{1,10})(?:p([0-9]{1,10}))?(?:-[^/]*)?/?\z~iD', $tail, $match))
		{
			$id = (string) (int) $match[2];
			$params = array('viewforum.php' => array('f' => $id), 'viewtopic.php' => array('t' => $id),
				'memberlist.php' => array('mode' => 'group', 'g' => $id));
			$entry = array('f' => 'viewforum.php', 't' => 'viewtopic.php', 'g' => 'memberlist.php')[strtolower($match[1])];
			$params = $params[$entry];

			if (isset($match[3]) && $match[3] !== '')
			{
				$params['start'] = (string) (int) $match[3];
			}

			return array('entry' => $entry, 'params' => $params);
		}

		if (preg_match('~\Au([0-9]{1,10})(?:-[^/]*)?/?\z~iD', $tail, $match))
		{
			return array('entry' => 'memberlist.php', 'params' => array('mode' => 'viewprofile', 'u' => (string) (int) $match[1]));
		}

		if (preg_match('~\Ap([0-9]{1,10})/?\z~iD', $tail, $match))
		{
			return array('entry' => 'viewtopic.php', 'params' => array('p' => (string) (int) $match[1]));
		}
		$words = self::words();

		if (!preg_match('~\A([a-z]+)/?\z~iD', $tail, $match) || !isset($words[strtolower($match[1])]))
		{
			return null;
		}
		$word = $words[strtolower($match[1])];

		if (strtolower($match[1]) === 'login' && array_key_exists('logout', $query))
		{
			$word[1]['mode'] = 'logout';
		}

		return array('entry' => $word[0], 'params' => $word[1]);
	}

	/**
	 * Parameters of the list put back into a query string, separated by & or &amp;.
	 *
	 * @param array $params		List of pairs
	 * @param bool $is_amp		Use &amp; as separator
	 * @return string
	 */
	public static function query(array $params, bool $is_amp): string
	{
		$pieces = array();

		foreach ($params as $pair)
		{
			if (is_array($pair[1]))
			{
				$pieces[] = http_build_query(array($pair[0] => $pair[1]), '', '&');
				continue;
			}
			$pieces[] = $pair[1] === null ? $pair[0] : $pair[0] . '=' . $pair[1];
		}

		return implode($is_amp ? '&amp;' : '&', $pieces);
	}

	/**
	 * phpBB link split into its parts.
	 *
	 * @param string $url			Link given to append_sid()
	 * @param mixed $params			Parameters given to append_sid()
	 * @param string $board			Board address (generate_board_url()): the only absolute address accepted, with its path alone
	 * @return array|null array('prefix' => relative root (./, ../), board address or its path (/forum/), 'script' => page,
	 *                    'params' => list, 'anchor' => #...), or null when it is not a rewritten page of this board
	 */
	public static function split(string $url, $params, string $board): ?array
	{
		$anchor = '';

		if (strpos($url, '#') !== false)
		{
			[$url, $anchor] = explode('#', $url, 2);
			$anchor = '#' . $anchor;
		}
		$query = '';

		if (strpos($url, '?') !== false)
		{
			[$url, $query] = explode('?', $url, 2);
		}

		if (!is_array($params) && is_string($params) && strpos($params, '#') !== false)
		{
			[$params, $extra] = explode('#', $params, 2);
			$anchor = '#' . $extra;
		}
		$scripts = implode('|', array_map(static function (string $script): string
		{
			return preg_quote($script, '~');
		}, self::scripts()));

		$bases = array();

		if ($board !== '')
		{
			$bases[] = preg_quote(rtrim($board, '/') . '/', '~');
			$bases[] = preg_quote(rtrim((string) parse_url($board, PHP_URL_PATH), '/') . '/', '~');
		}

		if (!preg_match('~\A((?:\.{1,2}/)*)(' . $scripts . ')\z~D', $url, $match)
			&& (!$bases || !preg_match('~\A(' . implode('|', $bases) . ')(' . $scripts . ')\z~D', $url, $match)))
		{
			return null;
		}
		$list = self::params($query);

		if ($params !== false && $params !== null)
		{
			$list = array_merge($list, self::params($params));
		}

		return array('prefix' => $match[1], 'script' => $match[2], 'params' => $list, 'anchor' => $anchor);
	}
}
