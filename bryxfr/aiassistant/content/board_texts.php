<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\content;

/**
 * Texts of the board the assistant can help to write: rules and descriptions of the forums, and those that other
 * extensions add with two events.
 */
class board_texts
{
	/** Longest rules or description phpBB accepts, in characters */
	const FORUM_LIMIT = 4000;

	/** Permission of the page of the forums, where these texts are usually changed */
	const FORUM_AUTH = 'a_forum';

	/** Texts of a forum: columns of the table of the forums, and language key of their name */
	const FORUM_TEXTS = array(
		'rules'	=> array('column' => 'forum_rules', 'lang' => 'ACP_BRYXFR_AIASSISTANT_TEXT_RULES'),
		'desc'	=> array('column' => 'forum_desc', 'lang' => 'ACP_BRYXFR_AIASSISTANT_TEXT_DESCRIPTION'),
	);

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\event\dispatcher_interface */
	protected $dispatcher;

	/** @var \phpbb\language\language */
	protected $language;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\event\dispatcher_interface		$dispatcher
	 * @param \phpbb\language\language				$language
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\db\driver\driver_interface $db, \phpbb\event\dispatcher_interface $dispatcher, \phpbb\language\language $language)
	{
		$this->cache = $cache;
		$this->db = $db;
		$this->dispatcher = $dispatcher;
		$this->language = $language;
	}

	/**
	 * Texts by key.
	 *
	 * @return array group, label, text (source with its BBCodes, not escaped), limit (in characters) and auth (permission it
	 *				takes to change it) of each text
	 */
	public function all()
	{
		$texts = array();

		$sql = 'SELECT forum_id, forum_name, forum_type, forum_rules, forum_rules_uid, forum_rules_options, forum_desc, forum_desc_uid, forum_desc_options
			FROM ' . FORUMS_TABLE . '
			WHERE ' . $this->db->sql_in_set('forum_type', array(FORUM_CAT, FORUM_POST)) . '
			ORDER BY left_id ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			foreach (self::FORUM_TEXTS as $name => $settings)
			{
				$column = $settings['column'];

				$texts[$name . '_' . (int) $row['forum_id']] = array(
					'group'	=> $this->language->lang($settings['lang']),
					'label'	=> html_entity_decode($row['forum_name'], ENT_QUOTES, 'UTF-8'),
					'text'	=> $this->source($row[$column], $row[$column . '_uid'], (int) $row[$column . '_options']),
					'limit'	=> self::FORUM_LIMIT,
					'auth'	=> self::FORUM_AUTH,
				);
			}
		}
		$this->db->sql_freeresult($result);

		/**
		 * Adds texts that the assistant can help to write
		 *
		 * @event bryxfr.aiassistant.board_texts
		 * @var array texts Texts by key: group (language string), label (language string), text (source with its BBCodes,
		 *				not escaped), limit (in characters) and auth (permission of the page where the text is usually
		 *				changed). The key starts with the name of the extension
		 * @since 1.0.0
		 * @changed 1.0.4 Added auth
		 */
		$vars = array('texts');
		extract($this->dispatcher->trigger_event('bryxfr.aiassistant.board_texts', compact($vars)));

		return $texts;
	}

	/**
	 * Replaces a text of the board.
	 *
	 * @param string	$key
	 * @param string	$text	Source with its BBCodes, not escaped
	 * @return bool False when the text no longer exists
	 */
	public function save($key, $text)
	{
		if (preg_match('/^(rules|desc)_(\d+)$/', $key, $match))
		{
			return $this->save_forum_text(self::FORUM_TEXTS[$match[1]]['column'], (int) $match[2], $text);
		}

		$saved = false;

		/**
		 * Saves a text added by bryxfr.aiassistant.board_texts
		 *
		 * @event bryxfr.aiassistant.save_board_text
		 * @var string	key		Key of the text
		 * @var string	text	New source with its BBCodes, not escaped
		 * @var bool	saved	To set to true by the extension that saved the text
		 * @since 1.0.0
		 */
		$vars = array('key', 'text', 'saved');
		extract($this->dispatcher->trigger_event('bryxfr.aiassistant.save_board_text', compact($vars)));

		return $saved;
	}

	/**
	 * Length of a text, as the page where it is usually changed counts it: phpBB counts the rules and the description of a
	 * forum as it stores them, with the marks of their BBCodes.
	 *
	 * @param string	$key
	 * @param string	$text	Source with its BBCodes, not escaped
	 * @return int In characters
	 */
	public function length($key, $text)
	{
		return utf8_strlen(preg_match('/^(?:rules|desc)_\d+$/D', $key) ? $this->parse($text)['text'] : $text);
	}

	/**
	 * Text of a forum, as phpBB stores it.
	 *
	 * @param string $text Source with its BBCodes, not escaped
	 * @return array text, uid, bitfield and options
	 */
	protected function parse($text)
	{
		$text = utf8_htmlspecialchars($text);
		$uid = $bitfield = '';
		$options = OPTION_FLAG_BBCODE + OPTION_FLAG_SMILIES + OPTION_FLAG_LINKS;

		// The last argument keeps the limits of the messages of the members out: phpBB would show the BBCodes of a short text
		if ($text !== '')
		{
			generate_text_for_storage($text, $uid, $bitfield, $options, true, true, true, true, true, true, true, 'forum');
		}

		return array('text' => $text, 'uid' => $uid, 'bitfield' => $bitfield, 'options' => $options);
	}

	/**
	 * Replaces the rules or the description of a forum.
	 *
	 * @param string	$column
	 * @param int		$forum_id
	 * @param string	$text		Source with its BBCodes, not escaped
	 * @return bool
	 */
	protected function save_forum_text($column, $forum_id, $text)
	{
		$parsed = $this->parse($text);

		$sql = 'UPDATE ' . FORUMS_TABLE . '
			SET ' . $this->db->sql_build_array('UPDATE', array(
				$column					=> $parsed['text'],
				$column . '_uid'		=> $parsed['uid'],
				$column . '_bitfield'	=> $parsed['bitfield'],
				$column . '_options'	=> $parsed['options'],
			)) . '
			WHERE forum_id = ' . (int) $forum_id;
		$this->db->sql_query($sql);
		$saved = (bool) $this->db->sql_affectedrows();

		$this->cache->destroy('sql', FORUMS_TABLE);

		return $saved;
	}

	/**
	 * Source of a text, with its BBCodes.
	 *
	 * @param string	$text		As phpBB keeps it
	 * @param string	$uid
	 * @param int		$options
	 * @return string
	 */
	protected function source($text, $uid, $options)
	{
		return html_entity_decode(generate_text_for_edit($text, $uid, $options)['text'], ENT_QUOTES, 'UTF-8');
	}
}
