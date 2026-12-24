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

use bryxfr\posttoolkit\mentions\notifier;
use bryxfr\posttoolkit\mentions\parser;
use bryxfr\posttoolkit\visitor;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Turns @name into mentions when posting, shows them as links and notifies the members mentioned.
 */
class mentions_listener implements EventSubscriberInterface
{
	/** @var parser */
	protected $parser;

	/** @var notifier */
	protected $notifier;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\path_helper */
	protected $path_helper;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var string */
	protected $php_ext;

	/** @var \phpbb\user|null */
	protected $user;

	/** @var array|null Notification data of the post being submitted */
	protected $submitted;

	/** @var array Members mentioned in the text that an edit replaces */
	protected $mentioned = array();

	/** @var array|null Members mentioned in a stored text that phpBB is about to parse again by itself */
	protected $stored;

	/**
	 * Constructor
	 *
	 * @param parser					$parser
	 * @param notifier					$notifier
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\path_helper		$path_helper
	 * @param \phpbb\template\template	$template
	 * @param string					$php_ext
	 * @param \phpbb\user|null			$user		Null while the container was built by an earlier version
	 */
	public function __construct(parser $parser, notifier $notifier, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\path_helper $path_helper, \phpbb\template\template $template, $php_ext, ?\phpbb\user $user = null)
	{
		$this->parser = $parser;
		$this->notifier = $notifier;
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->path_helper = $path_helper;
		$this->template = $template;
		$this->php_ext = $php_ext;
		$this->user = $user;
	}

	/**
	 * Events listened to.
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup'								=> 'load_language',
			'core.permissions'								=> 'add_permission',
			'core.page_header_after'						=> 'add_suggestions',
			'core.text_formatter_s9e_configure_after'		=> 'add_tag',
			'core.text_formatter_s9e_renderer_setup'		=> 'set_profile_url',
			'core.text_formatter_s9e_parse_after'			=> 'link_mentions',
			'core.text_formatter_s9e_render_after'			=> 'refresh_mentions',
			'core.decode_message_before'					=> 'rename_mentions',
			'core.viewtopic_modify_post_data'				=> 'preload_members',
			'core.markread_before'							=> 'mark_read',
			'core.submit_post_modify_sql_data'				=> 'keep_mentioned',
			'core.modify_submit_notification_data'			=> 'keep_post',
			'core.submit_post_end'							=> 'notify_post',
			'core.approve_posts_after'						=> 'notify_approved_posts',
			'core.approve_topics_after'						=> 'notify_approved_topics',
			'core.delete_posts_after'						=> 'forget_posts',
			'core.delete_forum_content_before_query'		=> 'forget_forum',
		);
	}

	/**
	 * A forum deleted with its posts: phpBB erases them without the event of the deleted posts.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_forum($event)
	{
		$this->notifier->forget_forum((int) $event['forum_id']);
	}

	/**
	 * Notification texts, needed on every page for the notifications list.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function load_language($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = array(
			'ext_name'	=> 'bryxfr/posttoolkit',
			'lang_set'	=> 'notifications',
		);
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	 * Permission to mention, in the Misc tab of the user permissions.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['u_bryxfr_posttoolkit_mentions'] = array('lang' => 'ACL_U_BRYXFR_POSTTOOLKIT_MENTIONS', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * Settings of the suggestions, read by the editors of posts, private messages and quick reply.
	 *
	 * @return void
	 */
	public function add_suggestions()
	{
		if (!$this->allowed() || !visitor::may_list($this->auth))
		{
			return;
		}

		$this->language->add_lang('mentions', 'bryxfr/posttoolkit');
		$this->template->assign_vars(array(
			'S_BRYXFR_POSTTOOLKIT_MENTIONS'			=> true,
			'U_BRYXFR_POSTTOOLKIT_MENTIONS_SEARCH'	=> $this->helper->route('bryxfr_posttoolkit_mentions_search'),
			'BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS'	=> max(1, (int) $this->config['bryxfr_posttoolkit_mentions_min_chars']),
		));
	}

	/**
	 * The mention tag. It is never written as a BBCode: only link_mentions() adds it, after checking the name.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_tag($event)
	{
		/** @var \s9e\TextFormatter\Configurator $configurator */
		$configurator = $event['configurator'];

		$tag = isset($configurator->tags[parser::TAG]) ? $configurator->tags[parser::TAG] : $configurator->tags->add(parser::TAG);

		if (!isset($tag->attributes['mention']))
		{
			$attribute = $tag->attributes->add('mention');
			$attribute->filterChain->append('#uint');
			$attribute->required = false;
		}

		// A BBCode of the board with this name keeps its own look, even [mention={NUMBER}]: only our mentions start with an @.
		// Once it is deleted, its text is shown alone
		$link = '<a class="bryxfr-posttoolkit-mention" href="{$U_BRYXFR_POSTTOOLKIT_MENTION}{@mention}"><xsl:apply-templates/></a>';
		$other = isset($tag->template) ? (string) $tag->template : '<xsl:apply-templates/>';
		$tag->template = '<xsl:choose><xsl:when test="@mention and starts-with(., \'@\')">' . $link . '</xsl:when><xsl:otherwise>' . $other . '</xsl:otherwise></xsl:choose>';
	}

	/**
	 * Address of the profiles, from the page being shown.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function set_profile_url($event)
	{
		$url = $this->path_helper->get_web_root_path() . 'memberlist.' . $this->php_ext . '?mode=viewprofile&u=';
		$event['renderer']->get_renderer()->setParameter('U_BRYXFR_POSTTOOLKIT_MENTION', $url);
	}

	/**
	 * Marks the @name of members when the author may mention. A stored text that phpBB parses again by itself keeps its
	 * mentions, and gets no other.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function link_mentions($event)
	{
		if ($this->stored !== null)
		{
			$event['xml'] = $this->parser->link($event['xml'], count($this->stored), $this->stored);
			$this->stored = null;
		}
		else if ($this->allowed())
		{
			$event['xml'] = $this->parser->link($event['xml'], (int) $this->config['bryxfr_posttoolkit_mentions_per_post']);
		}
	}

	/**
	 * Text to edit or to quote: its mentions are written with the current names.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function rename_mentions($event)
	{
		if ($this->user !== null && visitor::is_system($this->user))
		{
			$this->stored = parser::ids($event['message_text']);
		}

		$event['message_text'] = $this->parser->rename($event['message_text']);
	}

	/**
	 * Mentions shown with the current name and colour of each member.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function refresh_mentions($event)
	{
		$event['html'] = $this->parser->refresh($event['html']);
	}

	/**
	 * Members mentioned on a topic page, read at once.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function preload_members($event)
	{
		$this->parser->preload(array_column($event['rowset'], 'post_text'));
	}

	/**
	 * Mention notifications marked read with the topics, the forums or the whole board.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function mark_read($event)
	{
		if ($event['should_markread'])
		{
			$this->notifier->mark_read((string) $event['mode'], $event['forum_id'], $event['topic_id'], (int) $event['post_time'], (int) $event['user_id']);
		}
	}

	/**
	 * Before an edit is saved, keeps the members that the post already mentions: they were told once, even if their
	 * notification is gone since.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function keep_mentioned($event)
	{
		$is_edit = strpos($event['post_mode'], 'edit') === 0 && !empty($event['data']['post_id']);
		$this->mentioned = $is_edit ? $this->notifier->mentioned((int) $event['data']['post_id']) : array();
	}

	/**
	 * Keeps the data phpBB uses for its own post notifications.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function keep_post($event)
	{
		$this->submitted = $event['notification_data'];
	}

	/**
	 * Notifies the members mentioned in a post once it is visible.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function notify_post($event)
	{
		$post = $this->submitted;
		$this->submitted = null;

		if ($post === null || !$this->enabled() || (int) $event['post_visibility'] !== ITEM_APPROVED)
		{
			return;
		}

		$post['post_id'] = (int) $event['data']['post_id'];
		$this->notifier->submitted($post, strpos($event['mode'], 'edit') === 0, $this->mentioned);
	}

	/**
	 * Posts approved from the moderation queue.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function notify_approved_posts($event)
	{
		if ($event['action'] === 'approve' && $this->enabled())
		{
			$this->notifier->approved(array_keys($event['post_info']));
		}
	}

	/**
	 * Topics approved from the moderation queue: their first post.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function notify_approved_topics($event)
	{
		if ($event['action'] !== 'approve' || !$this->enabled())
		{
			return;
		}

		$post_ids = array();
		foreach ($event['topic_info'] as $topic)
		{
			$post_ids[] = (int) $topic['topic_first_post_id'];
		}
		$this->notifier->approved($post_ids);
	}

	/**
	 * Removes the notifications of deleted posts.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function forget_posts($event)
	{
		$this->notifier->forget((array) $event['post_ids']);
	}

	/**
	 * Whether mentions are on.
	 *
	 * @return bool
	 */
	protected function enabled()
	{
		return (bool) $this->config['bryxfr_posttoolkit_mentions_enabled'];
	}

	/**
	 * Whether mentions are on and the current user may mention.
	 *
	 * @return bool
	 */
	protected function allowed()
	{
		return $this->enabled() && $this->auth->acl_get('u_bryxfr_posttoolkit_mentions');
	}
}
