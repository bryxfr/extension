<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\mentions;

/**
 * Finds the @name of members in parsed text and marks them as mentions.
 *
 * A mention is kept in the text formatter XML as <MENTION mention="user_id">@name</MENTION>. Quotes around a name
 * with spaces are ignore tags: they are not shown, but come back when the post is edited.
 */
class parser
{
	/** @var string Name of the tag in the text formatter XML */
	const TAG = 'MENTION';

	/** @var array Elements whose text is never searched for mentions */
	const SKIP = array('QUOTE', 'CODE', 'ICODE', 'KBD', 'NOPARSE', 'URL', 'EMAIL', 'IMG', 'ATTACHMENT', 'MENTION', 's', 'e', 'i');

	/** @var int Longest name looked for */
	const NAME_LENGTH = 100;

	/** @var string Characters of a name written without quotes, escaped as in the XML */
	const BARE = '(?:[^\s"@<>\[\]&]|&amp;)';

	/** @var string Characters that end a sentence after a name and are not part of it */
	const TRAILING = '.,;:!?)\'';

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var array Current name and colour of the members already read, null for a deleted member */
	protected $members = array();

	/**
	 * Constructor
	 *
	 * @param \phpbb\db\driver\driver_interface $db
	 */
	public function __construct(\phpbb\db\driver\driver_interface $db)
	{
		$this->db = $db;
	}

	/**
	 * Marks the mentions of existing members in parsed text.
	 *
	 * @param string		$xml	Text formatter XML
	 * @param int			$limit	Most members mentioned; later names stay plain text
	 * @param array|null	$only	IDs of the only members to mention, null for any member
	 * @return string
	 */
	public function link($xml, $limit, ?array $only = null)
	{
		if (strpos($xml, '@') === false || $limit < 1)
		{
			return $xml;
		}

		$tokens = preg_split('#(<[^>]*>)#', $xml, -1, PREG_SPLIT_DELIM_CAPTURE);
		$found = $this->find($tokens);
		if (!$found)
		{
			return $xml;
		}

		// A stored text also keeps the mention of a member whose account is deactivated for now
		$users = $this->users($found, $only === null ? array(USER_NORMAL, USER_FOUNDER) : array(USER_NORMAL, USER_FOUNDER, USER_INACTIVE));
		$linked = array();
		$changed = false;

		// In reading order, so that the limit keeps the first members mentioned
		foreach ($found as $index => $matches)
		{
			foreach ($matches as $key => $match)
			{
				$name = $this->pick($match, $users);
				$user_id = $name === null ? 0 : $users[self::clean($name)];

				if (!$user_id || ($only !== null && !in_array($user_id, $only, true)) || (!isset($linked[$user_id]) && count($linked) >= $limit))
				{
					unset($found[$index][$key]);
					continue;
				}

				$linked[$user_id] = true;
				$found[$index][$key] = array_merge($match, array('name' => $name, 'user_id' => $user_id));
			}
		}

		foreach ($found as $index => $matches)
		{
			$text = $tokens[$index];

			// From the end, so that the offsets of earlier matches stay right
			foreach (array_reverse($matches) as $match)
			{
				$quote = $match['quoted'] ? '<i>"</i>' : '';
				$mention = '<' . self::TAG . ' mention="' . $match['user_id'] . '">@' . $quote . $match['name'] . $quote . '</' . self::TAG . '>';
				$text = substr($text, 0, $match['offset']) . $mention . substr($text, $match['offset'] + strlen($match['text']) - strlen($match['rest']));
				$changed = true;
			}

			$tokens[$index] = $text;
		}

		if (!$changed)
		{
			return $xml;
		}

		$xml = implode('', $tokens);

		// Plain text becomes rich text once it holds a tag
		if (strpos($xml, '<t>') === 0)
		{
			$xml = '<r>' . substr($xml, 3, -4) . '</r>';
		}

		return $xml;
	}

	/**
	 * IDs of the members mentioned in parsed text, in their order. A BBCode [mention={NUMBER}] of the board is not a mention:
	 * its tag comes before its text.
	 *
	 * @param string $xml
	 * @return array
	 */
	public static function ids($xml)
	{
		if (!preg_match_all('#<' . self::TAG . ' mention="(\d+)">@#', (string) $xml, $matches))
		{
			return array();
		}

		return array_values(array_unique(array_map('intval', $matches[1])));
	}

	/**
	 * Every @name written outside quotes, code, links and markup. An invisible word joiner (U+2060) after the @ keeps a name
	 * from being a mention: the AI Assistant extension writes it in its answers.
	 *
	 * @param array $tokens	XML split into tags (odd keys) and escaped text (even keys)
	 * @return array Matches by token: offset, text, name (escaped), quoted, rest
	 */
	protected function find(array $tokens)
	{
		$pattern = '#(?<![\p{L}\p{N}_&])@(?!\x{2060})(?:"([^"<>\r\n]{1,' . self::NAME_LENGTH . '})"|(' . self::BARE . '{1,' . self::NAME_LENGTH . '}))#u';
		$skipped = 0;
		$found = array();

		foreach ($tokens as $index => $token)
		{
			if ($index % 2)
			{
				if (preg_match('#^<(/?)(\w+)[^>]*?(/?)>$#', $token, $tag) && $tag[3] === '' && in_array($tag[2], self::SKIP, true))
				{
					$skipped += $tag[1] === '' ? 1 : -1;
				}
				continue;
			}

			if ($skipped > 0 || strpos($token, '@') === false || !preg_match_all($pattern, $token, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE))
			{
				continue;
			}

			foreach ($matches as $match)
			{
				$quoted = isset($match[1]) && $match[1][1] !== -1 && $match[1][0] !== '';
				$name = $quoted ? $match[1][0] : $match[2][0];
				$short = $quoted ? $name : rtrim($name, self::TRAILING);

				$found[$index][] = array(
					'offset'	=> $match[0][1],
					'text'		=> $match[0][0],
					'name'		=> $name,
					'short'		=> $short,
					'quoted'	=> $quoted,
					'rest'		=> '',
				);
			}
		}

		return $found;
	}

	/**
	 * Members whose name was written, keyed by clean name.
	 *
	 * @param array $found
	 * @param array $types	Types of the accounts, USER_* constants
	 * @return array
	 */
	protected function users(array $found, array $types)
	{
		$names = array();
		foreach ($found as $matches)
		{
			foreach ($matches as $match)
			{
				$names[self::clean($match['name'])] = true;
				$names[self::clean($match['short'])] = true;
			}
		}
		unset($names['']);

		if (!$names)
		{
			return array();
		}

		$users = array();
		$sql = 'SELECT user_id, username_clean
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('username_clean', array_map('strval', array_keys($names))) . '
				AND ' . $this->db->sql_in_set('user_type', $types);
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$users[$row['username_clean']] = (int) $row['user_id'];
		}
		$this->db->sql_freeresult($result);

		return $users;
	}

	/**
	 * The written name that matches a member: the whole name, or the name without the punctuation that follows it.
	 *
	 * @param array $match	Updated with the text left after the name
	 * @param array $users
	 * @return string|null Escaped name, or null when no member has it
	 */
	protected function pick(array &$match, array $users)
	{
		if (isset($users[self::clean($match['name'])]))
		{
			return $match['name'];
		}

		if (!$match['quoted'] && $match['short'] !== '' && isset($users[self::clean($match['short'])]))
		{
			$match['rest'] = substr($match['name'], strlen($match['short']));
			return $match['short'];
		}

		return null;
	}

	/**
	 * Clean name, compared with the username_clean column, from a name escaped as in the XML.
	 *
	 * @param string $name
	 * @return string
	 */
	protected static function clean($name)
	{
		return utf8_clean_string(utf8_htmlspecialchars(htmlspecialchars_decode($name, ENT_NOQUOTES)));
	}

	/**
	 * Mentions of rendered text shown with the current name and colour of each member: the link follows the member
	 * even after a change of name. Members are read once per request; a deleted member keeps the written name.
	 *
	 * @param string $html Rendered text
	 * @return string
	 */
	public function refresh($html)
	{
		$pattern = '#<a class="bryxfr-posttoolkit-mention" href="([^"]*)">(.*?)</a>#s';

		if (strpos($html, 'bryxfr-posttoolkit-mention') === false || !preg_match_all($pattern, $html, $matches))
		{
			return $html;
		}

		$ids = array();

		foreach ($matches[1] as $href)
		{
			if (preg_match('#u=(\d+)\z#', $href, $id))
			{
				$ids[] = (int) $id[1];
			}
		}

		$members = $this->members($ids);

		return (string) preg_replace_callback($pattern, function ($match) use ($members) {
			if (!preg_match('#u=(\d+)\z#', $match[1], $id) || !isset($members[(int) $id[1]]))
			{
				return $match[0];
			}

			$member = $members[(int) $id[1]];
			$style = ($member['user_colour'] !== '') ? ' style="color: #' . $member['user_colour'] . ';"' : '';

			return '<a class="bryxfr-posttoolkit-mention" href="' . $match[1] . '"' . $style . '>@' . $member['username'] . '</a>';
		}, $html);
	}

	/**
	 * Text to edit or to quote whose mentions are written with the current name of each member: with the former one, saving
	 * the text again would lose the mention, or give it to another member who took this name. A deleted member keeps the
	 * written name.
	 *
	 * @param string $xml Text formatter XML
	 * @return string
	 */
	public function rename($xml)
	{
		$ids = self::ids($xml);

		if (!$ids)
		{
			return $xml;
		}

		$members = $this->members($ids);

		return (string) preg_replace_callback('#(<' . self::TAG . ' mention="(\d+)">@).*?(</' . self::TAG . '>)#s', function ($match) use ($members) {
			$name = isset($members[(int) $match[2]]) ? $members[(int) $match[2]]['username'] : '';

			// A name with quotation marks cannot be written in a mention
			if ($name === '' || strpos($name, '&quot;') !== false)
			{
				return $match[0];
			}

			$is_bare = preg_match('#^' . self::BARE . '+$#uD', $name) && rtrim($name, self::TRAILING) === $name;
			$quote = $is_bare ? '' : '<i>"</i>';

			return $match[1] . $quote . $name . $quote . $match[3];
		}, $xml);
	}

	/**
	 * Reads in one query the members mentioned in several texts about to be shown.
	 *
	 * @param array $texts Text formatter XML
	 * @return void
	 */
	public function preload(array $texts)
	{
		$ids = self::ids(implode('', $texts));

		if ($ids)
		{
			$this->members($ids);
		}
	}

	/**
	 * Current name and colour of members, kept for the rest of the request.
	 *
	 * @param array $ids User IDs
	 * @return array Rows by user ID
	 */
	protected function members(array $ids)
	{
		$missing = array_diff(array_unique($ids), array_keys($this->members));

		if ($missing)
		{
			foreach ($missing as $user_id)
			{
				$this->members[$user_id] = null;
			}

			$sql = 'SELECT user_id, username, user_colour
				FROM ' . USERS_TABLE . '
				WHERE ' . $this->db->sql_in_set('user_id', array_values($missing));
			$result = $this->db->sql_query($sql);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->members[(int) $row['user_id']] = $row;
			}
			$this->db->sql_freeresult($result);
		}

		return array_filter(array_intersect_key($this->members, array_flip($ids)));
	}
}
