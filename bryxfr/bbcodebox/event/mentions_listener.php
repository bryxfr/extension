<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\bbcodebox\event;

use bryxfr\bbcodebox\mentions\notifier;
use bryxfr\bbcodebox\mentions\parser;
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

	/** @var array|null Notification data of the post being submitted */
	protected $submitted;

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
	 */
	public function __construct(parser $parser, notifier $notifier, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\path_helper $path_helper, \phpbb\template\template $template, $php_ext)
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
			'core.markread_before'							=> 'mark_read',
			'core.modify_submit_notification_data'			=> 'keep_post',
			'core.submit_post_end'							=> 'notify_post',
			'core.approve_posts_after'						=> 'notify_approved_posts',
			'core.approve_topics_after'						=> 'notify_approved_topics',
			'core.delete_posts_after'						=> 'forget_posts',
			'core.acp_board_config_edit_add'				=> 'add_acp_settings',
		);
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
			'ext_name'	=> 'bryxfr/bbcodebox',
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
		$permissions['u_bryxfr_mentions'] = array('lang' => 'ACL_U_BRYXFR_MENTIONS', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * Settings of the suggestions, read by the editors of posts, private messages and quick reply.
	 *
	 * @return void
	 */
	public function add_suggestions()
	{
		if (!$this->allowed())
		{
			return;
		}

		$this->language->add_lang('mentions', 'bryxfr/bbcodebox');
		$this->template->assign_vars(array(
			'S_BRYXFR_BBCB_MENTIONS'		=> true,
			'U_BRYXFR_MENTIONS_SEARCH'		=> $this->helper->route('bryxfr_bbcodebox_mentions_search'),
			'BRYXFR_MENTIONS_MIN_CHARS'		=> max(1, (int) $this->config['bryxfr_mentions_min_chars']),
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
		if (!$this->merged())
		{
			return;
		}

		/** @var \s9e\TextFormatter\Configurator $configurator */
		$configurator = $event['configurator'];

		$tag = $configurator->tags->add(parser::TAG);
		$tag->attributes->add('mention')->filterChain->append('#uint');
		$tag->template = '<a class="bryxfr-mention" href="{$U_BRYXFR_MENTION}{@mention}"><xsl:apply-templates/></a>';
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
		$event['renderer']->get_renderer()->setParameter('U_BRYXFR_MENTION', $url);
	}

	/**
	 * Marks the @name of members when the author may mention.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function link_mentions($event)
	{
		if ($this->allowed())
		{
			$event['xml'] = $this->parser->link($event['xml'], (int) $this->config['bryxfr_mentions_per_post']);
		}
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
	 * Mention notifications marked read with the topics, the forums or the whole board.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function mark_read($event)
	{
		if ($event['should_markread'] && $this->merged())
		{
			$this->notifier->mark_read((string) $event['mode'], $event['forum_id'], $event['topic_id'], (int) $event['post_time'], (int) $event['user_id']);
		}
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
		$this->notifier->submitted($post, strpos($event['mode'], 'edit') === 0);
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
		if (!$this->merged())
		{
			return;
		}

		$this->notifier->forget((array) $event['post_ids']);
	}

	/**
	 * Settings in General › Posting › Post settings.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'post' || !$this->merged())
		{
			return;
		}

		$this->language->add_lang('mentions', 'bryxfr/bbcodebox');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_mentions'			=> 'ACP_BRYXFR_MENTIONS',
			'bryxfr_mentions_enabled'			=> array('lang' => 'ACP_BRYXFR_MENTIONS_ENABLED', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			'bryxfr_mentions_min_chars'			=> array('lang' => 'ACP_BRYXFR_MENTIONS_MIN_CHARS', 'validate' => 'int:1:10', 'type' => 'number:1:10', 'explain' => true),
			'bryxfr_mentions_max_results'		=> array('lang' => 'ACP_BRYXFR_MENTIONS_MAX_RESULTS', 'validate' => 'int:1:50', 'type' => 'number:1:50', 'explain' => true),
			'bryxfr_mentions_per_post'			=> array('lang' => 'ACP_BRYXFR_MENTIONS_PER_POST', 'validate' => 'int:1:50', 'type' => 'number:1:50', 'explain' => true),
			'bryxfr_mentions_per_hour'			=> array('lang' => 'ACP_BRYXFR_MENTIONS_PER_HOUR', 'validate' => 'int:1:1000', 'type' => 'number:1:1000', 'explain' => true),
		), array('before' => 'legend3'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Whether the migrations took over the former extensions. Until then, the Mentions extension may still be enabled:
	 * its own listener does the work and this one stays out of its way.
	 *
	 * @return bool
	 */
	protected function merged()
	{
		return (bool) $this->config['bryxfr_bbcodebox_merged'];
	}

	/**
	 * Whether mentions are on.
	 *
	 * @return bool
	 */
	protected function enabled()
	{
		return $this->merged() && $this->config['bryxfr_mentions_enabled'];
	}

	/**
	 * Whether mentions are on and the current user may mention.
	 *
	 * @return bool
	 */
	protected function allowed()
	{
		return $this->enabled() && $this->auth->acl_get('u_bryxfr_mentions');
	}
}
