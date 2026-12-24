<?php
/**
 *
 * Automatic Polls. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\autopolls\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Automatic poll for the new topics of the chosen forums.
 *
 * The poll is a setting of the forum, chosen by an administrator (a_board): it is created for every new topic of these
 * forums, guests included and whatever the author's f_poll permission, which only applies to manual polls. The poll
 * fields of the posting form are removed in these forums (protect_poll_request()), so nobody, moderators included, can
 * add, change or delete a poll there. Voting (f_vote), changing a vote (f_votechg and the template option) and
 * moderation of the topic stay phpBB's. Editing the first post keeps the stored poll as it is, votes included.
 */
class listener implements EventSubscriberInterface
{
	/** Prefix of the configuration keys of the extension. */
	public const CONFIG_PREFIX = 'bryxfr_autopolls_';

	/** Largest compiled poll title phpBB accepts (message_parser::parse_poll), with a margin for the parser. */
	public const TITLE_MAX_BYTES = 248;

	/** Largest poll title phpBB accepts, in characters. */
	public const TITLE_MAX_CHARS = 100;

	/** Seconds before another refused poll of the same forum goes to the administration log. */
	public const LOG_INTERVAL = 3600;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var \phpbb\cache\driver\driver_interface|null */
	protected $cache;

	/** @var int[]|null Forums with an automatic poll, read once per request */
	protected $forum_ids;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config              $config
	 * @param \phpbb\config\db_text             $config_text
	 * @param \phpbb\db\driver\driver_interface $db
	 * @param \phpbb\language\language          $language
	 * @param \phpbb\log\log_interface          $log
	 * @param \phpbb\request\request_interface  $request
	 * @param \phpbb\user                       $user
	 * @param string                            $root_path
	 * @param string                            $php_ext
	 * @param \phpbb\cache\driver\driver_interface|null $cache null until the cache is purged after an update from 1.0.28
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\config\db_text $config_text, \phpbb\db\driver\driver_interface $db,
		\phpbb\language\language $language, \phpbb\log\log_interface $log, \phpbb\request\request_interface $request, \phpbb\user $user,
		$root_path, $php_ext, ?\phpbb\cache\driver\driver_interface $cache = null)
	{
		$this->config = $config;
		$this->config_text = $config_text;
		$this->db = $db;
		$this->language = $language;
		$this->log = $log;
		$this->request = $request;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
		$this->cache = $cache;
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.posting_modify_post_data'				=> 'protect_poll_request',
			// After the other extensions, which check the message: phpBB parses the question of the poll here
			'core.posting_modify_submission_errors'		=> array('validate_automatic_poll', -1),
			'core.modify_submit_post_data'				=> 'protect_automatic_poll',
			'core.posting_modify_template_vars'			=> 'hide_poll_editor',
		);
	}

	/**
	 * Choices of a text: one per line, empty lines ignored.
	 *
	 * @param string $text
	 * @return array
	 */
	public static function lines(string $text): array
	{
		return array_values(array_filter(array_map('trim', preg_split('/\R/u', trim($text))), static function (string $line): bool
		{
			return $line !== '';
		}));
	}

	/**
	 * Choices per forum, as saved by the ACP: forum id => choices, one per line.
	 *
	 * @param \phpbb\config\db_text $config_text
	 * @return array
	 */
	public static function forum_options(\phpbb\config\db_text $config_text): array
	{
		return (array) json_decode((string) $config_text->get(self::CONFIG_PREFIX . 'forum_options'), true);
	}

	/**
	 * Forums with an automatic poll, as saved by the ACP.
	 *
	 * @param \phpbb\config\db_text $config_text
	 * @return int[]
	 */
	public static function forum_ids(\phpbb\config\db_text $config_text): array
	{
		return array_values(array_filter(array_map('intval', explode(',', (string) $config_text->get(self::CONFIG_PREFIX . 'forum_ids')))));
	}

	/**
	 * Remove the poll input of the posting form in the forums with an automatic poll.
	 *
	 * posting.php can delete a poll and its votes before submit_post() runs: the poll input is discarded before that
	 * deletion and before phpBB's own poll checks.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function protect_poll_request($event)
	{
		if (!in_array($event['mode'], array('post', 'edit'), true) || !$this->is_enabled_for_forum((int) $event['forum_id']))
		{
			return;
		}

		foreach (array('poll_delete', 'poll_title', 'poll_option_text', 'poll_length', 'poll_max_options', 'poll_vote_change') as $field)
		{
			$this->request->overwrite($field, null, \phpbb\request\request_interface::POST);
			$this->request->overwrite($field, null, \phpbb\request\request_interface::REQUEST);
		}
	}

	/**
	 * Hide the poll editor and show the automatic poll's choices on the posting page.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function hide_poll_editor($event)
	{
		if (!in_array($event['mode'], array('post', 'edit'), true) || !$this->is_protected($event['mode'], (int) $event['forum_id']))
		{
			return;
		}

		$page_data = $event['page_data'];
		$page_data['S_SHOW_POLL_BOX'] = false;
		$page_data['S_POLL_DELETE'] = false;

		if ($event['mode'] === 'post')
		{
			$this->language->add_lang('posting', 'bryxfr/autopolls');

			$page_data['BRYXFR_AUTOPOLLS_CHOICES'] = array_map(static function (string $choice): string
			{
				return html_entity_decode($choice, ENT_QUOTES, 'UTF-8');
			}, $this->options((int) $event['forum_id']));
		}

		$event['page_data'] = $page_data;
	}

	/**
	 * New topic of a forum with an automatic poll: a poll phpBB would refuse (title, number of choices...) stops the
	 * posting with an explicit message, instead of a topic posted without its poll. Each refused submission is written
	 * to the admin log, so that administrators notice a template that no longer fits the board's settings.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function validate_automatic_poll($event)
	{
		if ($event['mode'] !== 'post' || !$this->is_enabled_for_forum((int) $event['forum_id']))
		{
			return;
		}

		$post_data = $event['post_data'];
		$subject = (string) ($post_data['post_subject'] ?? '');

		// phpBB reports a missing title itself, when the topic is submitted only: the template is not at fault.
		if (utf8_clean_string($subject) === '')
		{
			return;
		}

		[$poll, $warnings] = $this->build_poll((int) $event['forum_id'], $subject, $post_data);

		if ($poll === null || !$warnings)
		{
			return;
		}

		$this->language->add_lang('posting', 'bryxfr/autopolls');

		if ($event['submit'] && $this->first_refusal((int) $event['forum_id']))
		{
			$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_AUTOPOLLS_REFUSED', false, array(
				(string) ($post_data['forum_name'] ?? $event['forum_id']),
				strip_tags(implode(' ', $warnings)),
			));
		}

		$event['error'] = array_merge($event['error'], array($this->language->lang('BRYXFR_AUTOPOLLS_POLL_REFUSED')), $warnings);
	}

	/**
	 * Give the poll to submit_post(): the automatic poll for a new topic, the stored poll when the first post is edited.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function protect_automatic_poll($event)
	{
		$data = $event['data'];

		if (!in_array($event['mode'], array('post', 'edit'), true) || !$this->is_protected($event['mode'], (int) $data['forum_id']))
		{
			return;
		}

		if ($event['mode'] === 'edit')
		{
			// Restore the stored poll (or the absence of one), so that a forged request cannot add, change or delete it.
			$poll = $this->get_stored_poll($data);
			$event['poll'] = $poll !== null ? $poll : array();

			return;
		}

		[$poll, $warnings] = $this->build_poll((int) $data['forum_id'], (string) $event['subject'], $data);

		// A poll refused by phpBB has already stopped the posting (validate_automatic_poll()): never store it.
		if ($poll === null || $warnings)
		{
			return;
		}

		$event['poll'] = $poll;
	}

	/**
	 * Whether no refused poll of the forum went to the log lately: a member who tries again does not fill it.
	 *
	 * @param int $forum_id
	 * @return bool
	 */
	protected function first_refusal(int $forum_id): bool
	{
		if ($this->cache === null)
		{
			return true;
		}

		$key = '_' . self::CONFIG_PREFIX . 'refused_' . $forum_id;
		$first = $this->cache->get($key) === false;

		if ($first)
		{
			$this->cache->put($key, time(), self::LOG_INTERVAL);
		}

		return $first;
	}

	/**
	 * Poll question: the topic title, cut to phpBB's limits (100 characters, 255 bytes once compiled).
	 *
	 * @param string $subject Topic title, as escaped by phpBB
	 * @return string
	 */
	public static function poll_title(string $subject): string
	{
		// An emoji counts as one character, and takes the bytes of its entity once compiled
		$subject = utf8_decode_ncr($subject);

		// The names of members stay plain text, as in the title of the topic: the link of a mention would lengthen the question.
		// Post Toolkit leaves a name alone when a word joiner, which nobody sees, follows its @.
		$subject = preg_replace('/(?<![\p{L}\p{N}_])@(?=\S)/u', "@\u{2060}", $subject) ?? $subject;
		$title = $subject;

		for ($max = self::TITLE_MAX_CHARS; $max > 0 && (utf8_strlen($title) > self::TITLE_MAX_CHARS || strlen(utf8_encode_ucr($title)) > self::TITLE_MAX_BYTES); $max--)
		{
			$title = truncate_string($subject, $max, 255, false, '');
		}

		// phpBB takes "0" for an empty question.
		return $title === '0' ? '0 ' : $title;
	}

	/**
	 * Poll checked by phpBB (parse_message::parse_poll), the single rule of the posting page and of the ACP (shared
	 * template and per-forum templates).
	 *
	 * @param array  $options      Choices
	 * @param string $title        Poll question
	 * @param int    $length       Duration in days, 0 for unlimited
	 * @param int    $max_options  Choices per voter
	 * @param bool   $vote_change  Whether voters can change their vote
	 * @param string $root_path
	 * @param string $php_ext
	 * @param array  $data         Post data (BBCode uid and bitfield)
	 * @return array array(poll, phpBB's warnings)
	 */
	public static function parse_poll(array $options, string $title, int $length, int $max_options, bool $vote_change, string $root_path,
		string $php_ext, array $data = array()): array
	{
		if (!class_exists('parse_message'))
		{
			include_once $root_path . 'includes/message_parser.' . $php_ext;
		}

		$parser = new \parse_message(implode("\n", $options));
		$parser->bbcode_uid = $data['bbcode_uid'] ?? '';
		$parser->bbcode_bitfield = $data['bbcode_bitfield'] ?? '';

		$poll = array(
			'poll_title'		=> $title,
			'poll_length'		=> $length,
			'poll_max_options'	=> $max_options,
			'poll_option_text'	=> implode("\n", $options),
			'poll_start'		=> 0,
			'poll_last_vote'	=> 0,
			'poll_vote_change'	=> $vote_change,
			'enable_bbcode'		=> false,
			'enable_urls'		=> false,
			'enable_smilies'	=> false,
			'img_status'		=> false,
		);
		$parser->parse_poll($poll);

		return array($poll, (array) $parser->warn_msg);
	}

	/**
	 * Choices of a forum: its own template, or the shared one.
	 *
	 * @param int $forum_id
	 * @return array
	 */
	protected function options(int $forum_id): array
	{
		$options = self::forum_options($this->config_text);

		return self::lines((string) ($options[$forum_id] ?? $this->config_text->get(self::CONFIG_PREFIX . 'options')));
	}

	/**
	 * Automatic poll of a forum, checked by phpBB.
	 *
	 * @param int    $forum_id
	 * @param string $subject  Topic title
	 * @param array  $data     Post data
	 * @return array array(poll, phpBB's warnings), or array(null, array()) when the forum has fewer than two choices
	 */
	protected function build_poll(int $forum_id, string $subject, array $data): array
	{
		$options = $this->options($forum_id);

		if (count($options) < 2)
		{
			return array(null, array());
		}

		if (!function_exists('truncate_string'))
		{
			include_once $this->root_path . 'includes/functions_content.' . $this->php_ext;
		}

		return self::parse_poll(
			$options,
			self::poll_title($subject),
			max(0, (int) $this->config[self::CONFIG_PREFIX . 'poll_length']),
			max(1, min(count($options), (int) $this->config[self::CONFIG_PREFIX . 'poll_max_options'])),
			!empty($this->config[self::CONFIG_PREFIX . 'poll_vote_change']),
			$this->root_path,
			$this->php_ext,
			$data
		);
	}

	/**
	 * Stored poll of the topic, in the format of submit_post(), when the edited post is the first one.
	 *
	 * @param array $data Post data
	 * @return array|null
	 */
	protected function get_stored_poll(array $data)
	{
		if (empty($data['topic_id']) || empty($data['post_id']) || empty($data['topic_first_post_id'])
			|| (int) $data['post_id'] !== (int) $data['topic_first_post_id'])
		{
			return null;
		}

		$sql = 'SELECT poll_title, poll_start, poll_length, poll_max_options, poll_vote_change
			FROM ' . TOPICS_TABLE . '
			WHERE topic_id = ' . (int) $data['topic_id'];
		$result = $this->db->sql_query($sql);
		$topic = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$topic || $topic['poll_title'] === '')
		{
			return null;
		}

		$options = array();
		$sql = 'SELECT poll_option_text
			FROM ' . POLL_OPTIONS_TABLE . '
			WHERE topic_id = ' . (int) $data['topic_id'] . '
			ORDER BY poll_option_id ASC';
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$options[] = $row['poll_option_text'];
		}
		$this->db->sql_freeresult($result);

		return array(
			'poll_title'		=> $topic['poll_title'],
			'poll_start'		=> (int) $topic['poll_start'],
			'poll_length'		=> $topic['poll_length'] ? (int) $topic['poll_length'] / 86400 : 0,
			'poll_max_options'	=> (int) $topic['poll_max_options'],
			'poll_vote_change'	=> !empty($topic['poll_vote_change']),
			'poll_options'		=> $options,
		);
	}

	/**
	 * Whether the poll of the topic is not the one of the posting form.
	 *
	 * An edit form opened before the forum left the selection, or before the topic left the forum, has no poll field:
	 * phpBB would take it for the removal of the poll, votes included.
	 *
	 * @param string $mode Posting mode
	 * @param int    $forum_id
	 * @return bool
	 */
	protected function is_protected(string $mode, int $forum_id): bool
	{
		$outdated = $mode === 'edit' && $this->request->is_set_post('message') && !$this->request->is_set_post('poll_title');

		return $outdated || $this->is_enabled_for_forum($forum_id);
	}

	/**
	 * Whether the automatic poll is enabled in a forum.
	 *
	 * @param int $forum_id
	 * @return bool
	 */
	protected function is_enabled_for_forum(int $forum_id): bool
	{
		if (empty($this->config[self::CONFIG_PREFIX . 'enabled']))
		{
			return false;
		}

		if ($this->forum_ids === null)
		{
			$this->forum_ids = self::forum_ids($this->config_text);
		}

		return in_array($forum_id, $this->forum_ids, true);
	}
}
