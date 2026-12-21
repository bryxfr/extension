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
	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\controller\helper $helper, \phpbb\language\language $language)
	{
		$this->auth = $auth;
		$this->helper = $helper;
		$this->language = $language;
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

		if (!empty($template_row['USER_IP']) && lookup::allowed($this->auth))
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

		if (!empty($data['U_WHOIS']))
		{
			$data['U_WHOIS'] = $this->lookup_url($event['post_info']['poster_ip']);
			$event['mcp_post_template_data'] = $data;
		}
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
