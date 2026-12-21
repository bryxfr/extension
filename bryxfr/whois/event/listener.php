<?php
/**
 *
 * Whois. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\whois\event;

use bryxfr\whois\lookup;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Permission, settings and the links that lead to the lookup page.
 */
class listener implements EventSubscriberInterface
{
	/** Modules of the ACP that show IP addresses with a Whois link of phpBB. */
	public const ACP_IP_MODULES = array('acp_logs', 'acp_users');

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

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var bool|null Whether the user may look up, computed once per request */
	protected $allowed;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\path_helper				$path_helper
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\path_helper $path_helper, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->path_helper = $path_helper;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'					=> 'add_permission',
			'core.acp_board_config_edit_add'	=> 'add_acp_settings',
			'core.viewonline_modify_user_row'	=> 'link_viewonline',
			'core.mcp_post_template_data'		=> 'link_mcp_post',
			'core.get_logs_modify_entry_data'	=> 'link_log_entry',
			'core.page_header_after'			=> 'assign_links',
			'core.adm_page_header_after'		=> 'assign_acp_links',
		);
	}

	/**
	 * Permission to use the lookup page, in the "Misc" category of the user permissions.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['u_bryxfr_whois'] = array('lang' => 'ACL_U_BRYXFR_WHOIS', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * ACP › Server configuration › Security settings: lookup limits.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'security')
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/whois');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_whois'						=> 'ACP_BRYXFR_WHOIS',
			lookup::CONFIG_PREFIX . 'user_limit'		=> array('lang' => 'ACP_BRYXFR_WHOIS_USER_LIMIT', 'validate' => 'int:1:1000', 'type' => 'number:1:1000', 'explain' => true),
			lookup::CONFIG_PREFIX . 'board_limit'		=> array('lang' => 'ACP_BRYXFR_WHOIS_BOARD_LIMIT', 'validate' => 'int:1:10000', 'type' => 'number:1:10000', 'explain' => true),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Who is online: the Whois link of an IP address opens the lookup page.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function link_viewonline($event)
	{
		$row = $event['row'];
		$template_row = $event['template_row'];

		if (!empty($template_row['USER_IP']) && $this->can_lookup())
		{
			$template_row['U_WHOIS'] = $this->lookup_url($row['session_ip']);
			$event['template_row'] = $template_row;
		}
	}

	/**
	 * Post details of the MCP: the IP address of the post opens the lookup page.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function link_mcp_post($event)
	{
		$data = $event['mcp_post_template_data'];

		if (!empty($data['U_WHOIS']) && $this->can_lookup())
		{
			$data['U_WHOIS'] = $this->lookup_url($event['post_info']['poster_ip']);
			$event['mcp_post_template_data'] = $data;
		}
	}

	/**
	 * Logs of the ACP and the MCP: the IP address of an entry opens the lookup page.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function link_log_entry($event)
	{
		$entry = $event['log_entry_data'];

		if (!empty($entry['ip']) && filter_var($entry['ip'], FILTER_VALIDATE_IP) && $this->can_lookup())
		{
			$entry['ip'] = '<a href="' . $this->lookup_url($entry['ip']) . '">' . utf8_htmlspecialchars($entry['ip']) . '</a>';
			$event['log_entry_data'] = $entry;
		}
	}

	/**
	 * Board pages: link to the lookup page in the quick links, and script that sends the Whois links of phpBB to
	 * the lookup page (used on the moderation and Who is online pages).
	 *
	 * @return void
	 */
	public function assign_links()
	{
		if (!$this->can_lookup())
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/whois');

		$this->template->assign_vars(array(
			'U_BRYXFR_WHOIS'		=> $this->helper->route('bryxfr_whois_lookup'),
			'U_BRYXFR_WHOIS_JS'		=> $this->script_url(),
			'S_DISPLAY_QUICK_LINKS'	=> true,
		));
	}

	/**
	 * ACP: script that sends the Whois links of phpBB to the lookup page, on the modules that show IP addresses.
	 *
	 * @return void
	 */
	public function assign_acp_links()
	{
		$module = strtolower($this->request->variable('i', ''));
		$module = (strpos($module, 'acp_') === 0) ? $module : 'acp_' . $module;

		if (!in_array($module, self::ACP_IP_MODULES, true) || !$this->can_lookup())
		{
			return;
		}

		$this->template->assign_vars(array(
			'U_BRYXFR_WHOIS'		=> $this->helper->route('bryxfr_whois_lookup'),
			'U_BRYXFR_WHOIS_JS'		=> $this->script_url(),
		));
	}

	/**
	 * Whether the current user may look up: a registered member, not a bot, with the rights of the lookup page.
	 *
	 * @return bool
	 */
	protected function can_lookup()
	{
		if ($this->allowed === null)
		{
			$this->allowed = !empty($this->user->data['is_registered']) && empty($this->user->data['is_bot']) && lookup::allowed($this->auth);
		}

		return $this->allowed;
	}

	/**
	 * Address of the script of the extension, from the board or from the ACP.
	 *
	 * @return string
	 */
	protected function script_url()
	{
		return $this->path_helper->get_web_root_path() . 'ext/bryxfr/whois/styles/all/template/whois.js?assets_version=' . (int) $this->config['assets_version'];
	}

	/**
	 * Address of the lookup page for an IP address.
	 *
	 * @param string $ip
	 * @return string
	 */
	protected function lookup_url($ip)
	{
		return $this->helper->route('bryxfr_whois_lookup', array('q' => $ip));
	}
}
