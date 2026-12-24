<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\event;

use bryxfr\seosuite\urls\htaccess;
use bryxfr\seosuite\urls\switcher;
use bryxfr\seosuite\urls\url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Readable addresses: links written by phpBB (core.append_sid, pagination), then a 301 redirection of any other address
 * of a public page (former phpBB address, wrong or old title, upper case, trailing slash) to the expected one. Forums
 * and topics are checked after phpBB's permission checks (no title revealed), never for a form submission or an AJAX
 * request. Private pages: readable address in the links, the phpBB address is still served.
 */
class urls_listener implements EventSubscriberInterface
{
	/** @var bool Link being rewritten (append_sid() called again for the readable address) */
	protected $busy = false;

	/** @var string|null Board address, generate_board_url() */
	protected $board;

	/** @var \bryxfr\seosuite\urls\names */
	protected $names;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var \bryxfr\seosuite\urls\watcher */
	protected $watcher;

	/** @var \phpbb\user|null */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param \bryxfr\seosuite\urls\names			$names		Titles of the readable addresses
	 * @param \phpbb\request\request_interface	$request	Request
	 * @param \phpbb\config\config				$config		Configuration
	 * @param \phpbb\template\template			$template	Template
	 * @param string							$root_path	phpBB root path
	 * @param string							$php_ext	PHP file extension
	 * @param \bryxfr\seosuite\urls\watcher		$watcher	Rules of the .htaccess file watched
	 * @param \phpbb\user|null					$user		User; null until the cache is purged after an update from 1.0.14
	 */
	public function __construct(
		\bryxfr\seosuite\urls\names $names,
		\phpbb\request\request_interface $request,
		\phpbb\config\config $config,
		\phpbb\template\template $template,
		string $root_path,
		string $php_ext,
		\bryxfr\seosuite\urls\watcher $watcher,
		?\phpbb\user $user = null
	)
	{
		$this->names = $names;
		$this->request = $request;
		$this->config = $config;
		$this->template = $template;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
		$this->watcher = $watcher;
		$this->user = $user;
	}

	/**
	 * Readable URLs only when they are switched on and the web server sends them to phpBB (rules written and still in
	 * the .htaccess file); otherwise phpBB URLs.
	 *
	 * @return bool
	 */
	protected function active(): bool
	{
		return !empty($this->config[switcher::ENABLED]) && !empty($this->config[switcher::RULES]) && $this->watcher->in_place();
	}

	/**
	 * Readable path received (t12-topic-title, login..., empty for the board root), or null when a phpBB URL was requested.
	 *
	 * @return string|null
	 */
	protected function received(): ?string
	{
		$path = rawurldecode((string) parse_url($this->uri(), PHP_URL_PATH));
		$base = $this->base_path() . '/';
		$tail = strpos($path, $base) === 0 ? substr($path, strlen($base)) : '';

		// Board root: readable address of the board index.
		if ($path === $base)
		{
			return '';
		}

		return $tail !== '' && url::parse($tail) !== null ? $tail : null;
	}

	/**
	 * Received URL, as sent by the browser (the web server rewrites it to the phpBB page).
	 *
	 * @return string
	 */
	protected function uri(): string
	{
		return htmlspecialchars_decode((string) $this->request->server('REQUEST_URI', '/'), ENT_COMPAT);
	}

	/**
	 * Assign functions defined in this class to event listeners in the core
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.common'								=> 'common',
			'core.user_setup'							=> 'page_name',
			'core.append_sid'							=> 'append_sid',
			'core.pagination_generate_page_link'		=> 'pagination',
			'core.make_jumpbox_modify_tpl_ary'			=> 'jumpbox',
			'core.memberlist_modify_template_vars'		=> 'memberlist_sort',
			'core.modify_username_string'				=> 'username_string',
			'core.viewforum_modify_topics_data'			=> 'viewforum_topics',
			'core.search_modify_rowset'					=> 'search_rowset',
			'core.ucp_main_front_modify_topic_data'		=> 'search_rowset',
			'core.ucp_main_topiclist_modify_topic_data'	=> 'search_rowset',
			'core.viewtopic_modify_post_data'			=> 'viewtopic_posts',
			'core.viewtopic_modify_post_row'			=> 'viewtopic_post_row',
			'core.viewforum_get_topic_data'				=> 'viewforum_check',
			'core.viewtopic_assign_template_vars_before'	=> 'viewtopic_check',
			'core.page_header'							=> 'group_check',
			'core.page_header_after'					=> array(array('plupload_url'), array('post_url')),
			'core.twig_environment_render_template_before'	=> 'template_urls',
		);
	}

	/**
	 * Link to a rewritten page: readable address, then sid and parameters added by append_sid() itself.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function append_sid($event): void
	{
		if (!$this->active())
		{
			return;
		}

		if ($this->busy || $event['append_sid_overwrite'] || $event['is_route'] || !is_string($event['url']))
		{
			return;
		}
		$parts = url::split($event['url'], $event['params'], $this->board());

		// ACP: ./index.php is the ACP itself, and redirect() reads ./../ (board index) as the ACP folder, an endless loop.
		if ($parts !== null && $parts['script'] === 'index.php' && defined('ADMIN_START'))
		{
			return;
		}
		$pretty = $parts === null ? null : url::build($parts['script'], $parts['params'], array($this->names, 'get'));

		if ($pretty === null)
		{
			return;
		}
		$rest = url::query($pretty['rest'], (bool) $event['is_amp']);
		$path = $parts['prefix'] . $pretty['path'];
		$this->busy = true;

		try
		{
			// Board index without relative root ("index.php" alone): "./".
			$event['append_sid_overwrite'] = append_sid(($path === '' ? './' : $path) . $parts['anchor'], $rest === '' ? false : $rest,
				$event['is_amp'], $event['session_id']);
		}
		finally
		{
			$this->busy = false;
		}
	}

	/**
	 * Links of the page being rendered: phpBB appends parameters to some results of append_sid() ($viewtopic_url .
	 * '&amp;view=print', bookmark, poll results, private message folders...). A readable address without query string
	 * gets "?" as its first separator (url::glue()). Only link variables are read (U_*, S_*_ACTION, S_*_URL): user
	 * text such as a topic title or a message is never changed, even when it looks like a link.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function template_urls($event): void
	{
		if (!$this->active())
		{
			return;
		}
		$context = $event['context'];
		$board = $this->board();

		array_walk_recursive($context, static function (&$value, $key) use ($board)
		{
			$link = is_string($key) && preg_match('~\A(?:U_[A-Z0-9_]+|S_[A-Z0-9_]*(?:ACTION|URL))\z~D', $key);

			if ($link && is_string($value) && $value !== '')
			{
				$value = url::glue($value, $board);
			}
		});
		$event['context'] = $context;
	}

	/**
	 * "Show this post" link of an ignored member: phpBB appends "&amp;view=show" to the post link, which became the
	 * page of the topic. The link is built again with view=show, so the post number is kept (/p45?view=show#p45).
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function viewtopic_post_row($event): void
	{
		if (!$this->active())
		{
			return;
		}
		$post_row = $event['post_row'];

		if (empty($post_row['U_MINI_POST_VIEW']))
		{
			return;
		}
		$post_id = (int) $event['row']['post_id'];
		$post_row['U_MINI_POST_VIEW'] = append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 'p=' . $post_id . '&amp;view=show') . '#p' . $post_id;
		$event['post_row'] = $post_row;
	}

	/**
	 * Attachment upload address (plupload::configure(), posting.php and ucp_pm_compose.php): ./post or ./privmsg made
	 * absolute. Plupload reads a relative address from a page without a file extension (/post) as a folder and sent
	 * the files to /post/post (404, no attachment uploaded).
	 *
	 * @return void
	 */
	public function plupload_url(): void
	{
		if (!$this->active())
		{
			return;
		}
		$url = $this->template->retrieve_var('S_PLUPLOAD_URL');

		if (!is_string($url) || strpos($url, './') !== 0)
		{
			return;
		}
		$this->template->assign_var('S_PLUPLOAD_URL', $this->base_path() . '/' . substr($url, 2));
	}

	/**
	 * Start of the address of a message, on the page of a topic or on the one that says that the topic no longer exists: a
	 * link copied some time ago leads to the message where it is now (post_link.js).
	 *
	 * @return void
	 */
	public function post_url(): void
	{
		if ($this->active() && $this->script() === 'viewtopic.php')
		{
			$this->template->assign_var('U_BRYXFR_SEOSUITE_POST', $this->base_path() . '/viewtopic.' . $this->php_ext . '?p=');
		}
	}

	/**
	 * Sort links of the member list (and of a group): phpBB appends "&amp;sk=..." to the sort address, which became
	 * readable without parameter (/memberlist, /g7-name); the first separator becomes "?", otherwise the page is not found.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function memberlist_sort($event): void
	{
		$base = (string) $event['sort_url'];

		if (!$this->active() || $base === '' || strpos($base, '?') !== false)
		{
			return;
		}
		$vars = $event['template_vars'];

		foreach ($vars as $name => $value)
		{
			if (is_string($value) && strpos($value, $base . '&amp;') === 0)
			{
				$vars[$name] = $base . '?' . substr($value, strlen($base) + 5);
			}
		}
		$event['template_vars'] = $vars;
	}

	/**
	 * Next pages of a forum, topic or group: offset in the path (/f3p25-forum-name).
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function pagination($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$base = $event['base_url'];

		if (!is_string($base) || $event['start_name'] !== 'start' || $event['generate_page_link_override'])
		{
			return;
		}
		$pieces = explode('?', $base, 2);

		if (!preg_match('~\A((?:\.{1,2}/)*|' . preg_quote(rtrim($this->board(), '/') . '/', '~') . ')([ftg][0-9]+)(-[a-z0-9-]+)?\z~D', $pieces[0], $match))
		{
			return;
		}
		$start = ((int) $event['on_page'] - 1) * (int) $event['per_page'];
		$event['generate_page_link_override'] = $match[1] . $match[2] . ($start > 0 ? 'p' . $start : '') . ($match[3] ?? '')
			. (isset($pieces[1]) && $pieces[1] !== '' ? '?' . $pieces[1] : '');
	}

	/**
	 * Links of the "Jump to" menu: phpBB adds f= to the viewforum.php address without append_sid()
	 * (path_helper::append_url_params()); the complete link (sid included) is rewritten as it is.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function jumpbox($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$rows = $event['tpl_ary'];

		foreach ($rows as &$row)
		{
			if (isset($row['LINK']) && is_string($row['LINK']))
			{
				$row['LINK'] = $this->rewrite($row['LINK']);
			}
		}
		unset($row);
		$event['tpl_ary'] = $rows;
	}

	/**
	 * Linked usernames (who is online, statistics, posts...): profile as /u5.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function username_string($event): void
	{
		if (!$this->active())
		{
			return;
		}

		if (in_array($event['mode'], array('full', 'no_profile', 'profile'), true) && is_string($event['username_string']))
		{
			$event['username_string'] = url::profile_links($event['username_string']);
		}
	}

	/**
	 * Complete address (parameters separated by &amp;) turned into a readable address, or unchanged.
	 *
	 * @param string $url
	 * @return string
	 */
	protected function rewrite(string $url): string
	{
		$parts = url::split(str_replace('&amp;', '&', $url), false, $this->board());
		$pretty = $parts === null ? null : url::build($parts['script'], $parts['params'], array($this->names, 'get'));

		if ($pretty === null)
		{
			return $url;
		}
		$query = url::query($pretty['rest'], true);

		return $parts['prefix'] . $pretty['path'] . ($query !== '' ? '?' . $query : '') . $parts['anchor'];
	}

	/**
	 * Topics listed in a forum.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function viewforum_topics($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$this->names->register_topics((array) $event['rowset']);
	}

	/**
	 * Topics listed in search results, on the front page of the user control panel, in the bookmarks or the subscriptions.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function search_rowset($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$this->names->register_topics((array) $event['rowset']);
	}

	/**
	 * Topic shown, after phpBB's permission checks.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	protected function viewtopic_topic($event): void
	{
		$this->names->register_topics(array($event['topic_data']));
	}

	/**
	 * Posts of the topic page: links to them lead to this page, unless another reader would find other posts on it.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function viewtopic_posts($event): void
	{
		if (!$this->active())
		{
			return;
		}
		$topic_data = $event['topic_data'];

		// Posts sorted or filtered by the reader, or some of them only shown to moderators: the link keeps the post
		// number (/p45), whose page is worked out for each reader
		if ($event['sort_days'] || $event['sort_key'] !== 't' || $event['sort_dir'] !== 'a'
			|| $topic_data['topic_posts_unapproved'] || $topic_data['topic_posts_softdeleted'])
		{
			return;
		}

		$this->names->register_posts((array) $event['post_list'], (int) $event['topic_id'], (int) $event['start']);
	}

	/**
	 * Pages without title to read: a badly written readable address (/Login/, /U5/) goes to its exact address; the phpBB
	 * address of public pages (board index, profile, team, members, who is online, search, contact, login, register,
	 * terms, privacy) goes to the readable address.
	 *
	 * @return void
	 */
	public function common(): void
	{
		if (!$this->active())
		{
			return;
		}

		$script = $this->script();

		if ($script === '' || in_array($script, array('viewforum.php', 'viewtopic.php'), true) || !$this->redirectable())
		{
			return;
		}
		$get = $this->get();
		$mode = is_string($get['mode'] ?? null) ? $get['mode'] : '';

		if ($script === 'memberlist.php' && $mode === 'group')
		{
			return;
		}

		if ($this->received() === null && !($script === 'index.php' || $script === 'viewonline.php' || $script === 'search.php'
			|| ($script === 'memberlist.php' && in_array($mode, array('', 'viewprofile', 'team', 'contactadmin'), true))
			|| ($script === 'ucp.php' && !isset($get['i']) && in_array($mode, array('login', 'register', 'terms', 'privacy'), true))))
		{
			return;
		}
		$this->check($script, $get);
	}

	/**
	 * Name of the page served: phpBB adds the readable address to it (viewtopic.php/t12-title), which its own checks
	 * (ucp.php when the password must be changed), its templates (SCRIPT_NAME) and the other extensions do not expect.
	 *
	 * @return void
	 */
	public function page_name(): void
	{
		$script = $this->script();

		if ($script === '' || !$this->active())
		{
			return;
		}
		$page = $this->user->page;
		$page['page_name'] = $script;
		$page['page'] = $script . ($page['query_string'] !== '' ? '?' . $page['query_string'] : '');
		$this->user->page = $page;
	}

	/**
	 * Forum: expected address after phpBB's permission checks, offset validated by phpBB.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function viewforum_check($event): void
	{
		if (!$this->active())
		{
			return;
		}

		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();
		$get['f'] = (string) (int) $event['forum_id'];
		unset($get['start']);
		// Offset already brought within bounds by viewforum.php ($start, global scope of the page, not in the event).
		$start = $this->aligned(isset($GLOBALS['start']) ? (int) $GLOBALS['start'] : 0, 'topics_per_page');

		if ($start > 0)
		{
			$get['start'] = (string) $start;
		}
		$this->check('viewforum.php', $get);
	}

	/**
	 * Topic; a requested post (/p45, viewtopic.php?p=45) leads to its page, anchor #p45.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function viewtopic_check($event): void
	{
		if (!$this->active())
		{
			return;
		}

		// Topic title registered only after the permission checks (f_read) of viewtopic.php.
		$this->viewtopic_topic($event);

		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();

		// "Show this post" of an ignored member: phpBB only shows it when p is its number. No redirection.
		if ($this->ignored_message($get))
		{
			return;
		}
		$anchor = isset($get['p']) && (int) $event['post_id'] > 0 ? '#p' . (int) $event['post_id'] : '';
		unset($get['f'], $get['p'], $get['start']);

		// view=next|previous already applied by viewtopic.php (next topic): never sent again, it would apply twice.
		if (in_array($get['view'] ?? '', array('next', 'previous'), true))
		{
			unset($get['view']);
		}
		$get['t'] = (string) (int) $event['topic_id'];

		$start = $this->aligned((int) $event['start'], 'posts_per_page');

		if ($start > 0)
		{
			$get['start'] = (string) $start;
		}
		$this->check('viewtopic.php', $get, $anchor);
	}

	/**
	 * Group visible to everyone: title checked (hidden and missing groups keep the requested address).
	 *
	 * @return void
	 */
	public function group_check(): void
	{
		if (!$this->active())
		{
			return;
		}

		if ($this->script() !== 'memberlist.php')
		{
			return;
		}
		$group = $this->group_form();

		// Group chosen in the form of the profile page (sent by POST): readable address of the group (303).
		if ($group !== null)
		{
			$pretty = url::build('memberlist.php', array(array('mode', 'group'), array('g', (string) $group)), array($this->names, 'get'));

			if (function_exists('garbage_collection'))
			{
				garbage_collection();
			}
			header('Location: ' . $this->base_path() . '/' . $pretty['path'], true, 303);
			exit_handler();
		}

		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();

		if (($get['mode'] ?? '') !== 'group' || !is_string($get['g'] ?? null) || !$this->names->group_public((int) $get['g']))
		{
			return;
		}
		$this->check('memberlist.php', $get);
	}

	/**
	 * view=show with a post number: the requested address is kept (post of an ignored member).
	 *
	 * @param array $get	GET parameters
	 * @return bool
	 */
	protected function ignored_message(array $get): bool
	{
		return ($get['view'] ?? '') === 'show' && isset($get['p']) && (int) $get['p'] > 0;
	}

	/**
	 * Offset brought back to the start of its page (no duplicate pages, /t5p7 to /t5).
	 *
	 * @param int $start			Offset
	 * @param string $per_page		Config key of the number of items per page
	 * @return int
	 */
	protected function aligned(int $start, string $per_page): int
	{
		$per_page = (int) $this->config[$per_page];

		return $per_page > 0 ? intdiv($start, $per_page) * $per_page : $start;
	}

	/**
	 * 301 redirection to the expected readable address, unless it is already the received address.
	 *
	 * @param string $script	phpBB page
	 * @param array $get		Parameters
	 * @param string $anchor	Anchor (#p45)
	 * @return void
	 */
	protected function check(string $script, array $get, string $anchor = ''): void
	{
		$params = array();

		foreach ($get as $name => $value)
		{
			$params[] = array((string) $name, is_array($value) ? $value : (string) $value);
		}
		$pretty = url::build($script, $params, array($this->names, 'get'));

		if ($pretty === null || ($this->received() === $pretty['path'] && !$this->repeated()))
		{
			return;
		}
		$query = array();

		foreach ($pretty['rest'] as $pair)
		{
			$query[] = is_array($pair[1]) ? http_build_query(array($pair[0] => $pair[1]), '', '&', PHP_QUERY_RFC3986)
				: rawurlencode($pair[0]) . ($pair[1] === null ? '' : '=' . rawurlencode($pair[1]));
		}

		if (function_exists('garbage_collection'))
		{
			garbage_collection();
		}
		// The page of a post or of the unread posts depends on the reader, a title changes: a browser that kept the
		// redirection would go round in circles
		header('Cache-Control: private, no-cache');
		header('Location: ' . $this->base_path() . '/' . $pretty['path'] . ($query ? '?' . implode('&', $query) : '') . $anchor, true, 301);
		exit_handler();
	}

	/**
	 * Readable address received with a parameter already given by its path (/u2?mode=viewprofile&u=2): to clean up.
	 *
	 * @return bool
	 */
	protected function repeated(): bool
	{
		$query = array();
		parse_str((string) parse_url($this->uri(), PHP_URL_QUERY), $query);
		$tail = url::parse((string) $this->received());

		return $tail !== null && array_intersect_key($query, $tail['params']) !== array();
	}

	/**
	 * Group chosen in the form of the profile page (sent to memberlist.php?mode=group).
	 *
	 * @return int|null Group id, or null
	 */
	protected function group_form(): ?int
	{
		if ($this->request->server('REQUEST_METHOD', 'GET') !== 'POST' || $this->request->is_ajax())
		{
			return null;
		}
		$get = $this->get();
		$post = $this->request->get_super_global(\phpbb\request\request_interface::POST);

		if (($get['mode'] ?? '') !== 'group' || isset($get['g']) || !isset($post['g']) || !is_string($post['g'])
			|| array_diff(array_keys($post), array('g', 'submit', 'sid')) !== array())
		{
			return null;
		}
		$group = (int) $post['g'];

		return $group > 0 && $this->names->group_public($group) ? $group : null;
	}

	/**
	 * Only pages read (GET, HEAD) outside AJAX are redirected, except those reached by a redirection written while the
	 * readable addresses were off (htaccess::KEPT_PARAM): a browser may have kept it in cache, which would loop.
	 *
	 * @return bool
	 */
	protected function redirectable(): bool
	{
		return in_array($this->request->server('REQUEST_METHOD', 'GET'), array('GET', 'HEAD'), true) && !$this->request->is_ajax()
			&& !$this->request->is_set_post('submit')
			&& !$this->request->is_set(htaccess::KEPT_PARAM, \phpbb\request\request_interface::GET);
	}

	/**
	 * Received GET parameters, as they are.
	 *
	 * @return array
	 */
	protected function get(): array
	{
		return $this->request->get_super_global(\phpbb\request\request_interface::GET);
	}

	/**
	 * Rewritten phpBB page served, or ''. The ACP is never one: its index.php is not the board index.
	 *
	 * @return string
	 */
	protected function script(): string
	{
		if (defined('ADMIN_START'))
		{
			return '';
		}

		$name = basename(str_replace('\\', '/', (string) $this->request->server('SCRIPT_NAME')));

		return in_array($name, url::scripts(), true) ? $name : '';
	}

	/**
	 * Board root in the address (/forum, or empty at the root of a domain), from the page served.
	 *
	 * Repeated slashes are merged: a request such as //viewtopic.php must never give a protocol-relative Location
	 * header (//t1-title), which a browser would read as another host.
	 *
	 * @return string
	 */
	protected function base_path(): string
	{
		$name = (string) preg_replace('~/{2,}~', '/', str_replace('\\', '/', (string) $this->request->server('SCRIPT_NAME')));
		$script = '/' . $this->script();

		return substr($name, -strlen($script)) === $script ? substr($name, 0, -strlen($script)) : rtrim(dirname($name), '/');
	}

	/**
	 * Board address, generate_board_url().
	 *
	 * @return string
	 */
	protected function board(): string
	{
		if ($this->board === null)
		{
			$this->board = generate_board_url();
		}

		return $this->board;
	}
}
