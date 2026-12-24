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

use bryxfr\advertisements\blockers;
use bryxfr\advertisements\images;
use bryxfr\advertisements\slots;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Puts the advertisements of the current page in the template, never on login pages, in AJAX answers or in
 * printed topics, and never to the members or groups the administrator keeps them from. The same visitors may see the
 * message about ad blockers, on every page.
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

	/** @var blockers|null */
	protected $blockers;

	/** @var \phpbb\auth\auth|null */
	protected $auth;

	/** @var bool Whether the page is a login form */
	protected $login = false;

	/** @var string Page that may show advertisements: index, viewforum or viewtopic */
	protected $page = '';

	/**
	 * Constructor
	 *
	 * The last arguments may be missing: between the copy of the files and the purge of the cache, phpBB still
	 * creates this listener with the arguments of the former version.
	 *
	 * @param slots								$slots
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param blockers|null						$blockers
	 * @param \phpbb\auth\auth|null				$auth
	 */
	public function __construct(slots $slots, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, ?blockers $blockers = null, ?\phpbb\auth\auth $auth = null)
	{
		$this->slots = $slots;
		$this->config = $config;
		$this->helper = $helper;
		$this->db = $db;
		$this->language = $language;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->blockers = $blockers;
		$this->auth = $auth;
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
	 * Advertisements of the page, message about ad blockers and part of the privacy policy.
	 *
	 * @return void
	 */
	public function show_advertisements()
	{
		$message = $this->blockers && $this->blockers->is_enabled();

		if (($this->page !== '' || $message) && $this->visible())
		{
			if ($this->page !== '')
			{
				$this->show_places($this->page);
			}

			if ($message)
			{
				$this->show_message();
			}
		}

		if ($this->blockers)
		{
			$this->show_preview();
			$this->show_explanations();
		}
	}

	/**
	 * Advertisements of the places of a page.
	 *
	 * @param string $page index, viewforum or viewtopic
	 * @return void
	 */
	protected function show_places($page)
	{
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

			if (slots::is_adsense($slot, $client))
			{
				$ads[$place] = array('SOURCE' => 'adsense', 'UNIT' => $slot['unit']);
				$adsense = true;
			}
			else if (slots::is_image($slot))
			{
				// Counted, the click goes through the board, which then goes to the link
				$ads[$place] = array(
					'SOURCE'	=> 'image',
					'DESKTOP'	=> images::url($slot['desktop']),
					'MOBILE'	=> images::url($slot['mobile']),
					'SIZES'		=> $this->sizes($slot),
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
		));
	}

	/**
	 * Sizes of the images of a place. Without those of both, a browser would give one image the size of the other.
	 *
	 * @param array $slot Settings of the place
	 * @return array Width and height of each image, by name; empty when one of them is not known
	 */
	protected function sizes(array $slot)
	{
		$sizes = array();

		foreach (array('desktop', 'mobile') as $image)
		{
			if ($slot[$image] !== '')
			{
				$sizes[$image] = array_filter(array_map('intval', explode('x', $slot[$image . '_size'] ?? '')));

				if (count($sizes[$image]) !== 2)
				{
					return array();
				}
			}
		}

		return $sizes;
	}

	/**
	 * Message about ad blockers, on every page: never for the bots, nor on a board without advertisements.
	 *
	 * @return void
	 */
	protected function show_message()
	{
		if (!empty($this->user->data['is_bot']) || !$this->blockers->has_advertisements())
		{
			return;
		}

		if (empty($this->user->data['is_registered']) || $this->blockers->is_for_members())
		{
			$this->template->assign_var('BRYXFR_SUPPORT', $this->blockers->message(false));
		}
	}

	/**
	 * Message about ad blockers, opened from the ACP by an administrator who wants to see it.
	 *
	 * @return void
	 */
	protected function show_preview()
	{
		if ($this->auth && $this->request->variable(blockers::PREVIEW, 0) && $this->auth->acl_get('a_board'))
		{
			$this->template->assign_var('BRYXFR_SUPPORT', $this->blockers->message(true));
		}
	}

	/**
	 * Part about advertising of the privacy policy of the board.
	 *
	 * @return void
	 */
	protected function show_explanations()
	{
		if (strpos((string) $this->user->page['page_name'], 'ucp.') !== 0 || $this->request->variable('mode', '') !== 'privacy')
		{
			return;
		}

		if ($this->blockers->is_explained() && $this->blockers->has_advertisements())
		{
			$this->template->assign_var('BRYXFR_ADS_PRIVACY', $this->blockers->explanations());
		}
	}

	/**
	 * Whether the current user sees advertisements on this kind of page.
	 *
	 * @return bool
	 */
	protected function visible()
	{
		if ($this->login || empty($this->config[slots::CONFIG_PREFIX . 'enabled']))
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
		$hidden = in_array((int) $this->user->data['group_id'], $groups, true);

		// A guest or a bot has only one group, the one of its account
		if (!$groups || $hidden || empty($this->user->data['is_registered']))
		{
			return !$hidden;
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
