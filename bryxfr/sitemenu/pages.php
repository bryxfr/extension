<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu;

/**
 * Pages of the board that a link can lead to without typing their address.
 *
 * phpBB gives the address, the label in the language of the visitor, and who sees the page: a link to the registration
 * is for guests, a link to the private messages for members.
 */
class pages
{
	/** @var string Start of the address stored for such a link, followed by the name of the page */
	const PREFIX = 'board:';

	/**
	 * Pages by group and name:
	 *	- label	Language key of phpBB
	 *	- url	Template variable of phpBB that holds the address
	 *	- needs	Template variables of phpBB that must be on, or off after a "!"
	 *	- auth	Permission needed, in any forum
	 *	- icon	Icon offered for the link
	 */
	const PAGES = array(
		'BOARD'		=> array(
			'index'			=> array('label' => 'FORUM_INDEX', 'url' => 'U_INDEX', 'icon' => 'solid/comments'),
			'home'			=> array('label' => 'HOME', 'url' => 'U_SITE_HOME', 'icon' => 'solid/house'),
			'faq'			=> array('label' => 'FAQ', 'url' => 'U_FAQ', 'icon' => 'solid/circle-question'),
			'contact'		=> array('label' => 'CONTACT_US', 'url' => 'U_CONTACT_US', 'icon' => 'solid/envelope'),
			'terms'			=> array('label' => 'TERMS_LINK', 'url' => 'U_TERMS_USE', 'icon' => 'solid/scale-balanced'),
			'privacy'		=> array('label' => 'PRIVACY_LINK', 'url' => 'U_PRIVACY', 'icon' => 'solid/user-shield'),
		),
		'SEARCH'	=> array(
			'search'		=> array('label' => 'SEARCH', 'url' => 'U_SEARCH', 'needs' => array('S_DISPLAY_SEARCH'), 'icon' => 'solid/magnifying-glass'),
			'new'			=> array('label' => 'SEARCH_NEW', 'url' => 'U_SEARCH_NEW', 'needs' => array('S_DISPLAY_SEARCH', 'S_REGISTERED_USER'), 'icon' => 'solid/bolt'),
			'unread'		=> array('label' => 'SEARCH_UNREAD', 'url' => 'U_SEARCH_UNREAD', 'needs' => array('S_DISPLAY_SEARCH', 'S_LOAD_UNREADS'), 'icon' => 'solid/envelope-open-text'),
			'active'		=> array('label' => 'SEARCH_ACTIVE_TOPICS', 'url' => 'U_SEARCH_ACTIVE_TOPICS', 'needs' => array('S_DISPLAY_SEARCH'), 'icon' => 'solid/fire'),
			'unanswered'	=> array('label' => 'SEARCH_UNANSWERED', 'url' => 'U_SEARCH_UNANSWERED', 'needs' => array('S_DISPLAY_SEARCH'), 'icon' => 'solid/comment-slash'),
			'self'			=> array('label' => 'SEARCH_SELF', 'url' => 'U_SEARCH_SELF', 'needs' => array('S_DISPLAY_SEARCH', 'S_REGISTERED_USER'), 'icon' => 'solid/comment-dots'),
		),
		'COMMUNITY'	=> array(
			'members'		=> array('label' => 'MEMBERLIST', 'url' => 'U_MEMBERLIST', 'needs' => array('S_DISPLAY_MEMBERLIST'), 'icon' => 'solid/users'),
			'team'			=> array('label' => 'THE_TEAM', 'url' => 'U_TEAM', 'icon' => 'solid/shield-halved'),
			'online'		=> array('label' => 'WHO_IS_ONLINE', 'url' => 'U_VIEWONLINE', 'icon' => 'solid/signal'),
		),
		'ACCOUNT'	=> array(
			'account'		=> array('label' => 'PROFILE', 'url' => 'U_PROFILE', 'needs' => array('S_REGISTERED_USER'), 'icon' => 'solid/sliders'),
			'profile'		=> array('label' => 'READ_PROFILE', 'url' => 'U_USER_PROFILE', 'needs' => array('S_REGISTERED_USER'), 'icon' => 'solid/user'),
			'messages'		=> array('label' => 'PRIVATE_MESSAGES', 'url' => 'U_PRIVATEMSGS', 'needs' => array('S_DISPLAY_PM'), 'icon' => 'solid/inbox'),
			'mcp'			=> array('label' => 'MCP_SHORT', 'url' => 'U_MODCP', 'needs' => array('S_REGISTERED_USER'), 'auth' => 'm_', 'icon' => 'solid/gavel'),
			'acp'			=> array('label' => 'ACP_SHORT', 'url' => '', 'needs' => array('S_REGISTERED_USER'), 'auth' => 'a_', 'icon' => 'solid/gears'),
			'logout'		=> array('label' => 'LOGOUT', 'url' => 'U_LOGIN_LOGOUT', 'needs' => array('S_REGISTERED_USER'), 'icon' => 'solid/power-off'),
			'login'			=> array('label' => 'LOGIN', 'url' => 'U_LOGIN_LOGOUT', 'needs' => array('!S_USER_LOGGED_IN'), 'icon' => 'solid/right-to-bracket'),
			'register'		=> array('label' => 'REGISTER', 'url' => 'U_REGISTER', 'needs' => array('!S_USER_LOGGED_IN', 'S_REGISTER_ENABLED'), 'icon' => 'solid/user-plus'),
		),
	);

	/** Settings of phpBB that replace the label of a page */
	const LABEL_SETTINGS = array(
		'home'	=> 'site_home_text',
		'index'	=> 'board_index_text',
	);

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string Address of the administration, seen from the board */
	protected $u_admin;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 * @param string					$root_path
	 * @param string					$adm_relative_path
	 * @param string					$php_ext
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\template\template $template, \phpbb\user $user, $root_path, $adm_relative_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->template = $template;
		$this->user = $user;
		$this->u_admin = $root_path . $adm_relative_path . 'index.' . $php_ext;
	}

	/**
	 * Name of the page a link leads to, empty for a link with an address of its own.
	 *
	 * @param string $url Address stored for the link
	 * @return string
	 */
	public static function name($url)
	{
		return strpos($url, self::PREFIX) === 0 ? substr($url, strlen(self::PREFIX)) : '';
	}

	/**
	 * Description of a page, empty when there is no such page.
	 *
	 * @param string $name
	 * @return array
	 */
	public static function find($name)
	{
		foreach (self::PAGES as $pages)
		{
			if (isset($pages[$name]))
			{
				return $pages[$name] + array('needs' => array(), 'auth' => '');
			}
		}

		return array();
	}

	/**
	 * Label of a page, in the language of the visitor.
	 *
	 * @param string $name
	 * @return string
	 */
	public function label($name)
	{
		$setting = isset(self::LABEL_SETTINGS[$name]) ? (string) $this->config[self::LABEL_SETTINGS[$name]] : '';

		if ($setting !== '')
		{
			return htmlspecialchars_decode($setting, ENT_COMPAT);
		}

		$page = self::find($name);

		return $page ? $this->user->lang($page['label']) : '';
	}

	/**
	 * Links with the address and the label of the pages they lead to. The address of a page that the visitor cannot
	 * open is empty: the link goes away, or stays as the title of its sub-menu.
	 *
	 * To be called once phpBB has filled the header of the page.
	 *
	 * @param array $items From menu::all()
	 * @return array
	 */
	public function resolve(array $items)
	{
		foreach ($items as $id => $item)
		{
			$name = self::name($item['url']);

			if ($name !== '')
			{
				$items[$id]['url'] = $this->address($name);
				$items[$id]['label'] = $item['label'] !== '' ? $item['label'] : $this->label($name);
			}
		}

		return $items;
	}

	/**
	 * Address of a page for the visitor, empty when they cannot open it.
	 *
	 * @param string $name
	 * @return string
	 */
	protected function address($name)
	{
		$page = self::find($name);

		if (!$page || ($page['auth'] !== '' && !$this->auth->acl_get($page['auth']) && !$this->auth->acl_getf_global($page['auth'])))
		{
			return '';
		}

		foreach ($page['needs'] as $switch)
		{
			$on = $switch[0] !== '!';

			if ((bool) $this->template->retrieve_var(ltrim($switch, '!')) !== $on)
			{
				return '';
			}
		}

		$url = $name === 'acp' ? append_sid($this->u_admin, false, true, $this->user->session_id) : $this->template->retrieve_var($page['url']);

		return htmlspecialchars_decode((string) $url, ENT_COMPAT);
	}
}
