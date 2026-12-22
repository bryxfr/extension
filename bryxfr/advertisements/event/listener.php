<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\event;

use bryxfr\advertisements\images;
use bryxfr\advertisements\slots;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Puts the advertisements of the current page in the template, never on login pages, in AJAX answers or in
 * printed topics, and never to the members or groups the administrator keeps them from.
 */
class listener implements EventSubscriberInterface
{
	/** @var slots */
	protected $slots;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var bool Whether the page is a login form */
	protected $login = false;

	/** @var string Page that may show advertisements: index, viewforum or viewtopic */
	protected $page = '';

	/**
	 * Constructor
	 *
	 * @param slots								$slots
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(slots $slots, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->slots = $slots;
		$this->config = $config;
		$this->helper = $helper;
		$this->db = $db;
		$this->language = $language;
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
			'core.index_modify_page_title'		=> 'mark_index',
			'core.viewforum_modify_page_title'	=> 'mark_forum',
			'core.viewtopic_modify_page_title'	=> 'mark_topic',
			'core.login_box_before'				=> 'mark_login',
			'core.login_forum_box'				=> 'mark_login',
			'core.page_header'					=> 'show_advertisements',
		);
	}

	/**
	 * Remembers that the page is the board index.
	 *
	 * @return void
	 */
	public function mark_index()
	{
		$this->page = 'index';
	}

	/**
	 * Remembers that the page is a forum.
	 *
	 * @return void
	 */
	public function mark_forum()
	{
		$this->page = 'viewforum';
	}

	/**
	 * Remembers that the page is a topic.
	 *
	 * @return void
	 */
	public function mark_topic()
	{
		$this->page = 'viewtopic';
	}

	/**
	 * Remembers that the page is a login form.
	 *
	 * @return void
	 */
	public function mark_login()
	{
		$this->login = true;
	}

	/**
	 * Advertisements of the page.
	 *
	 * @return void
	 */
	public function show_advertisements()
	{
		$page = $this->page;

		if (!$this->visible($page))
		{
			return;
		}

		$client = (string) $this->config[slots::CONFIG_PREFIX . 'client'];
		$stats = !empty($this->config[slots::CONFIG_PREFIX . 'stats']);
		$ads = array();
		$adsense = false;

		foreach ($this->slots->get() as $place => $slot)
		{
			if (!in_array($page, slots::PLACES[$place], true))
			{
				continue;
			}

			if ($slot['source'] === 'adsense' && slots::valid_client($client) && slots::valid_unit($slot['unit']))
			{
				$ads[$place] = array('SOURCE' => 'adsense', 'UNIT' => $slot['unit']);
				$adsense = true;
			}
			else if ($slot['source'] === 'image' && $slot['desktop'] !== '')
			{
				// Counted, the click goes through the board, which then goes to the link
				$ads[$place] = array(
					'SOURCE'	=> 'image',
					'DESKTOP'	=> images::url($slot['desktop']),
					'MOBILE'	=> images::url($slot['mobile']),
					'LINK'		=> ($stats && $slot['link'] !== '') ? $this->helper->route('bryxfr_advertisements_click', array('place' => $place)) : $slot['link'],
					'ALT'		=> $slot['alt'],
					'VIEW'		=> $stats ? $this->helper->route('bryxfr_advertisements_view', array('place' => $place)) : '',
				);
			}
		}

		if (!$ads)
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/advertisements');

		$this->template->assign_vars(array(
			'BRYXFR_ADS'				=> $ads,
			'BRYXFR_ADS_CLIENT'			=> $adsense ? $client : '',
			'BRYXFR_ADS_LIST_EVERY'		=> max(1, (int) $this->config[slots::CONFIG_PREFIX . 'list_every']),
			'S_BRYXFR_ADS_ADBLOCK'		=> $adsense && !empty($this->config[slots::CONFIG_PREFIX . 'adblock']),
		));
	}

	/**
	 * Whether the current user sees advertisements on the page.
	 *
	 * @param string $page index, viewforum, viewtopic, or empty for the other pages
	 * @return bool
	 */
	protected function visible($page)
	{
		if ($page === '' || $this->login || empty($this->config[slots::CONFIG_PREFIX . 'enabled']))
		{
			return false;
		}

		if ($this->request->is_ajax() || $this->request->variable('view', '') === 'print')
		{
			return false;
		}

		if (!empty($this->user->data['is_registered']) && empty($this->config[slots::CONFIG_PREFIX . 'members']))
		{
			return false;
		}

		$groups = array_filter(array_map('intval', explode(',', (string) $this->config[slots::CONFIG_PREFIX . 'hide_groups'])));
		if (!$groups)
		{
			return true;
		}

		$sql = 'SELECT group_id
			FROM ' . USER_GROUP_TABLE . '
			WHERE user_id = ' . (int) $this->user->data['user_id'] . '
				AND user_pending = 0
				AND ' . $this->db->sql_in_set('group_id', $groups);
		$result = $this->db->sql_query_limit($sql, 1);
		$member = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return !$member;
	}
}
