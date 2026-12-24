<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\event;

use bryxfr\posttoolkit\blocks;
use bryxfr\posttoolkit\definitions;
use bryxfr\posttoolkit\editor;
use bryxfr\posttoolkit\members;
use bryxfr\posttoolkit\settings;
use bryxfr\posttoolkit\visitor;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds the BBCodes to the text formatter, applies the settings when posting, shows the toolbar, and keeps hidden
 * content away from guests and bots.
 */
class listener implements EventSubscriberInterface
{
	/** @var settings */
	protected $settings;

	/** @var editor */
	protected $editor;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var EventDispatcherInterface */
	protected $dispatcher;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var array|null Groups of the current user */
	protected $group_ids;

	/** @var array|null BBCodes that the current user may not use */
	protected $refused;

	/** @var string|null Stored text that phpBB is about to parse again by itself */
	protected $stored;

	/** @var bool Whether the texts read are those of other members, to quote */
	protected $quotes = false;

	/** @var bool Whether the text read is written by the member of this page: a draft, or a message sent and shown again */
	protected $own = false;

	/** @var array Stored texts being edited: the message, then the title and the options of its poll */
	protected $edited = array();

	/** @var array|null By BBCode the current user may not use, its blocks in the text being edited */
	protected $kept;

	/** @var string Text being parsed */
	protected $text = '';

	/** @var bool Whether the text is parsed with the BBCodes turned on and off as they are */
	protected $as_is = false;

	/** @var bool Whether a [hidden] stayed as text in the message sent */
	protected $shown_hidden = false;

	/**
	 * Constructor
	 *
	 * @param settings							$settings
	 * @param editor							$editor
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param EventDispatcherInterface			$dispatcher
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(settings $settings, editor $editor, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\db\driver\driver_interface $db, EventDispatcherInterface $dispatcher, \phpbb\template\template $template, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->settings = $settings;
		$this->editor = $editor;
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->db = $db;
		$this->dispatcher = $dispatcher;
		$this->template = $template;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Events listened to.
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup'										=> 'load_language',
			'core.text_formatter_s9e_configure_after'				=> 'add_bbcodes',
			'core.text_formatter_s9e_parser_setup'					=> 'apply_settings',
			'core.posting_modify_row_data'							=> 'read_post',
			'core.ucp_pm_compose_compose_pm_basic_info_query_after'	=> 'read_message',
			'core.posting_modify_post_data'							=> 'read_poll',
			'core.posting_modify_submission_errors'					=> 'check_message',
			'core.text_formatter_s9e_parse_before'					=> 'keep_bbcodes',
			'core.text_formatter_s9e_parse_after'					=> 'check_bbcodes',
			'core.text_formatter_s9e_render_before'					=> 'clean_text',
			'core.delete_group_after'								=> 'forget_group',
			'core.posting_modify_template_vars'						=> 'show_toolbar',
			'core.ucp_pm_compose_template'							=> 'show_toolbar',
			'core.decode_message_before'							=> 'strip_hidden_from_text',
			'core.search_native_index_before'						=> 'strip_hidden_from_index',
			'core.search_modify_post_row'							=> 'strip_hidden_from_result',
			'core.feed_modify_feed_row'								=> 'strip_hidden_from_feed',
			'core.topic_review_modify_post_list'					=> 'strip_hidden_attachments',
			'core.viewtopic_modify_post_data'						=> 'strip_hidden_attachments',
			'core.download_file_send_to_browser_before'				=> 'refuse_hidden_file',
		);
	}

	/**
	 * Texts of the BBCodes, used by the renderer on every page that shows posts.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function load_language($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = array(
			'ext_name'	=> 'bryxfr/posttoolkit',
			'lang_set'	=> 'common',
		);
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	 * Adds the BBCodes, except those the board already has under the same name.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_bbcodes($event)
	{
		/** @var \s9e\TextFormatter\Configurator $configurator */
		$configurator = $event['configurator'];

		foreach (definitions::all() as $name => $definition)
		{
			$tag = strtoupper($name);
			if (isset($configurator->BBCodes[$tag]) || isset($configurator->tags[$tag]))
			{
				continue;
			}

			$configurator->BBCodes->addCustom($definition[1], $definition[2]);

			if (!empty($definition[4]))
			{
				$configurator->tags[$tag]->rules->ignoreTags();
			}
		}

		// Rows only in tables, cells only in rows, and no stray text between them
		$parents = array('TR' => 'TABLE', 'TH' => 'TR', 'TD' => 'TR');
		foreach ($parents as $tag => $parent)
		{
			if (isset($configurator->tags[$tag]) && isset($configurator->tags[$parent]))
			{
				$configurator->tags[$tag]->rules->requireParent($parent);
				$configurator->tags[$tag]->rules->ignoreSurroundingWhitespace();
			}
		}

		foreach (array('TABLE', 'TR') as $tag)
		{
			if (isset($configurator->tags[$tag]))
			{
				$configurator->tags[$tag]->rules->ignoreText();
			}
		}
	}

	/**
	 * Turns off, for the current user, the BBCodes hidden in the ACP or kept for other groups.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function apply_settings($event)
	{
		foreach ($this->refused_bbcodes() as $name)
		{
			$event['parser']->disable_bbcode($name);
		}
	}

	/**
	 * Post that is being quoted, answered or edited.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function read_post($event)
	{
		$this->read($event['mode'], $event['post_data'], 'post_text');

		// Before the review of the topic, the only text read is the draft loaded in the reply
		$this->own = $event['mode'] === 'reply';
	}

	/**
	 * Poll of the topic whose first post is being edited: phpBB parses its texts again with the message.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function read_poll($event)
	{
		$post_data = $event['post_data'];

		if ($this->edited && $post_data['poll_options'] && (int) $event['post_id'] === (int) $post_data['topic_first_post_id'])
		{
			$this->edited = array_merge($this->edited, array($post_data['poll_title']), $post_data['poll_options']);
		}
	}

	/**
	 * The message sent is refused when everybody would read what it hides: phpBB leaves [hidden] as text when BBCode is
	 * disabled, or inside a BBCode that cannot hold it. It also comes back in the text area: preview, error or new posts in
	 * the topic.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function check_message($event)
	{
		$this->own = true;

		// phpBB already refuses a [hidden] that the member may not use
		if ($this->shown_hidden && !$event['error'])
		{
			$event['error'] = array($this->user->lang('BRYXFR_POSTTOOLKIT_HIDDEN_SHOWN'));
		}
	}

	/**
	 * Private message, or post, that is being quoted, answered or edited in a private message.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function read_message($event)
	{
		$this->read($event['action'], $event['post'], 'message_text');
		$this->own = $event['action'] === 'reply';
	}

	/**
	 * Remembers why the stored texts of this page are read.
	 *
	 * @param string		$action
	 * @param array|bool	$row
	 * @param string		$column
	 * @return void
	 */
	protected function read($action, $row, $column)
	{
		$this->quotes = in_array($action, array('reply', 'quote', 'quotepost', 'forward'), true);
		$this->edited = ($action === 'edit' && isset($row[$column])) ? array($row[$column]) : array();
		$this->kept = null;
	}

	/**
	 * The BBCodes that a stored text uses stay in it when phpBB parses it again by itself, as their author was allowed to use
	 * them, and when a member who may not use them edits it, like a post in which a moderator left a note.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function keep_bbcodes($event)
	{
		$event['text'] = self::clean($event['text']);

		if (visitor::is_system($this->user))
		{
			$this->allow_bbcodes_of((string) $this->stored, $event['parser']);
			$this->stored = null;
		}
		else if (!$this->as_is && $this->refused_bbcodes())
		{
			$this->text = $event['text'];

			if ($this->kept === null)
			{
				$names = $this->allow_bbcodes_of(implode('', $this->edited), $event['parser']);
				$this->kept = array_fill_keys($this->refused_bbcodes(), array());

				foreach ($names ? $this->edited : array() as $xml)
				{
					$this->kept = array_merge_recursive($this->kept, $this->blocks_of($xml, $names, $event['parser']));
				}
			}

			// phpBB refuses a BBCode turned off even when it is only shown in a [code]: check_bbcodes() turns off those really used
			foreach (array_keys($this->kept) as $name)
			{
				$event['parser']->enable_bbcode($name);
			}
		}
	}

	/**
	 * A member who edits a text leaves in it the blocks of the BBCodes kept for others as they are. When one of them is changed
	 * or added, the text is parsed again without the BBCodes that this member may not use, and phpBB refuses it.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function check_bbcodes($event)
	{
		if ($this->as_is)
		{
			return;
		}

		// Again until nothing changes: what [noparse] shows as written is read once [noparse] is turned off
		while ($changed = $this->changed_bbcodes($event['xml']))
		{
			foreach ($this->kept as $name => $blocks)
			{
				if (!$blocks || in_array($name, $changed, true))
				{
					$event['parser']->disable_bbcode($name);
				}
			}

			$event['xml'] = $this->parse_as_is($this->text, $event['parser']);
		}

		// A BBCode of the board with this name is not ours to check
		if (blocks::is_text($event['xml'], 'hidden') && !in_array('hidden', $this->board_bbcodes(), true))
		{
			$this->shown_hidden = true;
		}
	}

	/**
	 * BBCodes of a parsed text that the current user may not use, and that are not those of the text being edited.
	 *
	 * @param string $xml
	 * @return array
	 */
	protected function changed_bbcodes($xml)
	{
		return array_filter($this->refused_in($xml), function ($name) use ($xml) {
			return isset($this->kept[$name]) && array_diff(blocks::find($xml, $name), $this->kept[$name]);
		});
	}

	/**
	 * Stored text about to be shown.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function clean_text($event)
	{
		$event['xml'] = self::clean($event['xml']);
	}

	/**
	 * Text without two characters that XML does not allow, although phpBB keeps them: next to a mention or a hidden text, they
	 * would stop the topic page.
	 *
	 * @param string $text
	 * @return string
	 */
	protected static function clean($text)
	{
		return str_replace(array("\xEF\xBF\xBE", "\xEF\xBF\xBF"), '', $text);
	}

	/**
	 * Of the BBCodes that the current user may not use, turns on those of a stored text, and only them.
	 *
	 * @param string								$xml
	 * @param \phpbb\textformatter\parser_interface	$parser
	 * @return array Names of the BBCodes turned on
	 */
	protected function allow_bbcodes_of($xml, \phpbb\textformatter\parser_interface $parser)
	{
		$names = $this->refused_in($xml);

		foreach ($this->refused_bbcodes() as $name)
		{
			if (in_array($name, $names, true))
			{
				$parser->enable_bbcode($name);
			}
			else
			{
				$parser->disable_bbcode($name);
			}
		}

		return $names;
	}

	/**
	 * BBCodes of a parsed text that the current user may not use.
	 *
	 * @param string $xml
	 * @return array
	 */
	protected function refused_in($xml)
	{
		return array_filter($this->refused_bbcodes(), function ($name) use ($xml) {
			return (bool) preg_match('#<' . strtoupper($name) . '[ >]#', $xml);
		});
	}

	/**
	 * Blocks of some BBCodes in the text being edited. The text is parsed again as its editor received it, so that nothing but
	 * a change made by hand tells them from those of the text sent.
	 *
	 * @param string								$xml
	 * @param array									$names
	 * @param \phpbb\textformatter\parser_interface	$parser
	 * @return array Blocks by BBCode
	 */
	protected function blocks_of($xml, array $names, \phpbb\textformatter\parser_interface $parser)
	{
		decode_message($xml);
		$xml = $this->parse_as_is(htmlspecialchars_decode($xml, ENT_COMPAT), $parser);
		$blocks = array();

		foreach ($names as $name)
		{
			$blocks[$name] = blocks::find($xml, $name);
		}

		return $blocks;
	}

	/**
	 * Parses a text with the BBCodes turned on and off as they are.
	 *
	 * @param string								$text
	 * @param \phpbb\textformatter\parser_interface	$parser
	 * @return string
	 */
	protected function parse_as_is($text, \phpbb\textformatter\parser_interface $parser)
	{
		$this->as_is = true;
		$xml = $parser->parse($text);
		$this->as_is = false;

		return $xml;
	}

	/**
	 * A deleted group no longer has BBCodes of its own.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_group($event)
	{
		$this->settings->forget_group((int) $event['group_id']);
	}

	/**
	 * Toolbar, WYSIWYG editor and live preview in the editor of posts and private messages.
	 *
	 * @return void
	 */
	public function show_toolbar()
	{
		// The text area is read: what follows are the messages of the others, shown under it
		$this->own = false;

		$taken = $this->board_bbcodes();
		$group_ids = $this->group_ids();
		$codes = array();

		foreach (definitions::GROUPS as $group)
		{
			$this->template->assign_block_vars('bryxfr_posttoolkit_groups', array(
				'NAME'	=> $group,
			));

			foreach (definitions::main() as $name => $definition)
			{
				if ($definition[0] === $group && !in_array($name, $taken, true) && $this->settings->allowed($name, $group_ids))
				{
					$this->template->assign_block_vars('bryxfr_posttoolkit_groups.codes', array(
						'NAME'	=> $name,
						'OPEN'	=> $definition[3][0],
						'CLOSE'	=> $definition[3][1],
					));

					$codes[] = array(
						'name'	=> $name,
						'group'	=> $group,
						'label'	=> $this->user->lang('BRYXFR_POSTTOOLKIT_LABEL_' . strtoupper($name)),
						'open'	=> $definition[3][0],
						'close'	=> $definition[3][1],
					);
				}
			}
		}

		$editor = '';
		if ($this->config['bryxfr_posttoolkit_editor'])
		{
			$known = array_diff(array_keys(definitions::all()), $taken);
			$editor = json_encode($this->editor->settings($codes, $known, $this->board_bbcodes(true)));
		}

		// The live preview also shows the BBCodes kept for others that the text being edited already has
		$kept = implode(',', $this->refused_in(implode('', $this->edited)));

		$this->template->assign_vars(array(
			'S_BRYXFR_POSTTOOLKIT'			=> true,
			'S_BRYXFR_POSTTOOLKIT_PREVIEW'	=> $this->config['bryxfr_posttoolkit_preview'] && members::is_member($this->user),
			'BRYXFR_POSTTOOLKIT_EDITOR'		=> $editor,
			'U_BRYXFR_POSTTOOLKIT_PREVIEW'	=> $this->helper->route('bryxfr_posttoolkit_preview', array_filter(array(
				'kept'	=> $kept,
				'hash'	=> generate_link_hash('bryxfr_posttoolkit_preview' . $kept),
			))),
		));
	}

	/**
	 * Guests and bots never get hidden content in a text to edit or to quote, and nobody gets in a quote a BBCode that phpBB
	 * would then refuse. A text that phpBB parses again by itself is read the same way, but stays whole: it is saved, not
	 * shown.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function strip_hidden_from_text($event)
	{
		if (visitor::is_system($this->user))
		{
			$this->stored = $event['message_text'];
			return;
		}

		if ($this->own)
		{
			return;
		}

		$text = $event['message_text'];

		if (!$this->sees_hidden() && strpos($text, '<HIDDEN>') !== false)
		{
			$text = self::strip_hidden($text);
		}

		$event['message_text'] = $this->quotes ? $this->quotable($text) : $text;
	}

	/**
	 * Text to quote without the BBCodes that the current user may not use. The note of a moderator keeps its title, so that its
	 * words are not taken for those of the member quoted.
	 *
	 * @param string $xml
	 * @return string
	 */
	protected function quotable($xml)
	{
		$refused = $this->refused_bbcodes();

		if (in_array('mod', $refused, true))
		{
			$xml = preg_replace_callback('#<MOD(?: mod="([^"]*)")?>#', function ($match) {
				$name = isset($match[1]) ? ' – ' . blocks::plain($match[1]) : '';

				return $this->user->lang('BRYXFR_POSTTOOLKIT_MOD') . $name . $this->user->lang('COLON') . ' ' . $match[0];
			}, $xml);
		}

		return blocks::without($xml, $refused);
	}

	/**
	 * The search index of phpBB never holds words that only appear in hidden content.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function strip_hidden_from_index($event)
	{
		if (strpos($event['message'], '<HIDDEN>') === false)
		{
			return;
		}

		$error = false;
		$search = new \phpbb\search\fulltext_native($error, $this->root_path, $this->php_ext, $this->auth, $this->config, $this->db, $this->user, $this->dispatcher);
		$split = $search->split_message(self::strip_hidden($event['message']));

		$words = $event['words'];
		if ($event['mode'] === 'edit')
		{
			$current = array_keys($event['cur_words']['post']);
			$words['add']['post'] = array_diff($split, $current);
			$words['del']['post'] = array_diff($current, $split);
		}
		else
		{
			$words['add']['post'] = $split;
		}
		$event['words'] = $words;
	}

	/**
	 * Guests and bots never get hidden content in the text of a search result, which phpBB shows without its BBCodes.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function strip_hidden_from_result($event)
	{
		$row = $event['row'];

		if ($this->sees_hidden() || strpos($row['post_text'], '<HIDDEN>') === false)
		{
			return;
		}

		if (self::hides_attachment($row['post_text']))
		{
			$row['post_attachment'] = 0;
		}

		// An empty block, so that a result shown in full still has the message for guests
		$row['post_text'] = self::strip_hidden($row['post_text'], '<HIDDEN></HIDDEN>');
		$event['row'] = $row;
	}

	/**
	 * For guests and bots, posts whose hidden content holds attachments show none of their attachments in the feeds.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function strip_hidden_from_feed($event)
	{
		$row = $event['row'];

		if (!$this->sees_hidden() && !empty($row['post_attachment']) && isset($row['post_text']) && self::hides_attachment($row['post_text']))
		{
			$row['post_attachment'] = 0;
			$event['row'] = $row;
		}
	}

	/**
	 * For guests and bots, posts whose hidden content holds attachments show none of their attachments: in the topic
	 * and in its review under the editor.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function strip_hidden_attachments($event)
	{
		$this->own = false;

		if ($this->sees_hidden() || !$event['attachments'])
		{
			return;
		}

		$attachments = $event['attachments'];
		$rowset = $event['rowset'];

		foreach (array_keys($attachments) as $post_id)
		{
			if (isset($rowset[$post_id]) && self::hides_attachment($rowset[$post_id]['post_text']))
			{
				unset($attachments[$post_id]);
				$rowset[$post_id]['post_attachment'] = 0;
			}
		}

		$event['attachments'] = $attachments;
		$event['rowset'] = $rowset;
	}

	/**
	 * Guests and bots do not get the files these posts do not show them, even with their address.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function refuse_hidden_file($event)
	{
		$attachment = $event['attachment'];

		if ($this->sees_hidden() || $attachment['in_message'] || $attachment['is_orphan'])
		{
			return;
		}

		$sql = 'SELECT post_text
			FROM ' . POSTS_TABLE . '
			WHERE post_id = ' . (int) $attachment['post_msg_id'];
		$result = $this->db->sql_query($sql);
		$text = (string) $this->db->sql_fetchfield('post_text');
		$this->db->sql_freeresult($result);

		if (self::hides_attachment($text))
		{
			send_status_line(403, 'Forbidden');
			trigger_error('SORRY_AUTH_VIEW_ATTACH');
		}
	}

	/**
	 * Removes hidden content from text formatter XML. The text is read tag by tag: a regular expression over whole
	 * blocks fails on long ones.
	 *
	 * @param string $xml
	 * @param string $replacement Text put in the place of each block
	 * @return string
	 */
	public static function strip_hidden($xml, $replacement = '')
	{
		$text = '';
		$depth = 0;

		foreach (preg_split('#(</?HIDDEN>)#', $xml, -1, PREG_SPLIT_DELIM_CAPTURE) as $part)
		{
			if ($part === '<HIDDEN>')
			{
				$text .= $depth ? '' : $replacement;
				$depth++;
			}
			else if ($part === '</HIDDEN>')
			{
				$depth--;
			}
			else if (!$depth)
			{
				$text .= $part;
			}
		}

		return $text;
	}

	/**
	 * Whether the hidden content of a post holds an attachment.
	 *
	 * @param string $xml
	 * @return bool
	 */
	protected static function hides_attachment($xml)
	{
		return strpos($xml, '<HIDDEN>') !== false
			&& substr_count($xml, '<ATTACHMENT ') > substr_count(self::strip_hidden($xml), '<ATTACHMENT ');
	}

	/**
	 * Whether the current user may see hidden content: registered members who are not bots.
	 *
	 * @return bool
	 */
	protected function sees_hidden()
	{
		return members::is_member($this->user);
	}

	/**
	 * BBCodes hidden in the ACP or kept for groups the current user is not in. A BBCode of the board with the same name is
	 * not ours to turn off.
	 *
	 * @return array
	 */
	protected function refused_bbcodes()
	{
		if ($this->refused === null)
		{
			$refused = array();

			foreach (array_keys(definitions::all()) as $name)
			{
				if (!$this->settings->allowed($name, $this->group_ids()))
				{
					$refused[] = $name;
				}
			}

			$this->refused = $refused ? array_diff($refused, $this->board_bbcodes()) : array();
		}

		return $this->refused;
	}

	/**
	 * Groups of the current user.
	 *
	 * @return array
	 */
	protected function group_ids()
	{
		if ($this->group_ids === null)
		{
			// The command line has no user.
			$this->group_ids = isset($this->user->data['group_id']) ? array((int) $this->user->data['group_id']) : array();

			if ($this->group_ids && $this->user->data['user_id'] != ANONYMOUS)
			{
				$sql = 'SELECT group_id
					FROM ' . USER_GROUP_TABLE . '
					WHERE user_id = ' . (int) $this->user->data['user_id'] . '
						AND user_pending = 0';
				$result = $this->db->sql_query($sql);
				while ($row = $this->db->sql_fetchrow($result))
				{
					$this->group_ids[] = (int) $row['group_id'];
				}
				$this->db->sql_freeresult($result);
			}
		}

		return $this->group_ids;
	}

	/**
	 * Names of the custom BBCodes of the board, which take precedence over those of the box.
	 *
	 * @param bool $valued Only those that take a value, such as [table=...]
	 * @return array
	 */
	protected function board_bbcodes($valued = false)
	{
		$names = array();

		$sql = 'SELECT bbcode_tag, bbcode_match
			FROM ' . BBCODES_TABLE;
		$result = $this->db->sql_query($sql, 3600);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$name = strtolower(rtrim($row['bbcode_tag'], '='));

			if (!$valued || stripos($row['bbcode_match'], '[' . $name . ']') === false)
			{
				$names[] = $name;
			}
		}
		$this->db->sql_freeresult($result);

		return $names;
	}
}
