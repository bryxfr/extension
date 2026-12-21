<?php
/**
 *
 * Member Avatar. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\memberavatar\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Small avatar before each username on the member list (all members, group view, search results) and on the team page.
 *
 * The board setting "Enable avatars" and the member's "Display avatars" preference are both respected. A member
 * without an avatar gets a round badge with the first letter of their name, in their group colour.
 */
class listener implements EventSubscriberInterface
{
	/** Avatar columns of the users table. */
	public const AVATAR_COLUMNS = array('user_avatar', 'user_avatar_type', 'user_avatar_width', 'user_avatar_height');

	/** Displayed size of the thumbnail, in pixels. */
	public const SIZE = 32;

	/** @var \phpbb\avatar\manager */
	protected $avatar_manager;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var bool|null Whether thumbnails are shown to the current user, worked out once */
	protected $enabled;

	/**
	 * Constructor
	 *
	 * @param \phpbb\avatar\manager				$avatar_manager
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(\phpbb\avatar\manager $avatar_manager, \phpbb\config\config $config, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->avatar_manager = $avatar_manager;
		$this->config = $config;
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
			'core.memberlist_prepare_profile_data'			=> 'add_member_thumbnail',
			'core.memberlist_team_modify_query'				=> 'select_team_avatars',
			'core.memberlist_team_modify_template_vars'		=> 'add_team_thumbnail',
		);
	}

	/**
	 * Member list rows: the thumbnail is added next to phpBB's own profile data.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_member_thumbnail($event)
	{
		// The profile page already shows the full avatar.
		if (!$this->is_enabled() || $this->request->variable('mode', '') === 'viewprofile')
		{
			return;
		}

		$template_data = $event['template_data'];
		$template_data['BRYXFR_MEMBERAVATAR'] = $this->thumbnail($event['data']);
		$event['template_data'] = $template_data;
	}

	/**
	 * Team page: the query of phpBB does not read the avatar columns.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function select_team_avatars($event)
	{
		if (!$this->is_enabled())
		{
			return;
		}

		$sql_ary = $event['sql_ary'];
		$sql_ary['SELECT'] .= ', u.' . implode(', u.', self::AVATAR_COLUMNS);
		$event['sql_ary'] = $sql_ary;
	}

	/**
	 * Team page rows.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_team_thumbnail($event)
	{
		if (!$this->is_enabled())
		{
			return;
		}

		$template_vars = $event['template_vars'];
		$template_vars['BRYXFR_MEMBERAVATAR'] = $this->thumbnail($event['row']);
		$event['template_vars'] = $template_vars;
	}

	/**
	 * Thumbnails are shown when avatars are enabled on the board and the user wants to see them.
	 *
	 * @return bool
	 */
	protected function is_enabled()
	{
		if ($this->enabled === null)
		{
			$this->enabled = !empty($this->config['allow_avatar']) && $this->user->optionget('viewavatars');

			if ($this->enabled)
			{
				$this->template->assign_var('S_BRYXFR_MEMBERAVATAR', true);
			}
		}

		return $this->enabled;
	}

	/**
	 * HTML of the thumbnail of a member.
	 *
	 * The image is decorative (empty alt text): the username follows it.
	 *
	 * @param array $row User row with the avatar columns and the username
	 * @return string
	 */
	protected function thumbnail(array $row)
	{
		$avatar = array();

		foreach (self::AVATAR_COLUMNS as $column)
		{
			$avatar[$column] = isset($row[$column]) ? $row[$column] : '';
		}

		$avatar = \phpbb\avatar\manager::clean_row($avatar, 'user');
		$driver = ($avatar['avatar'] !== '') ? $this->avatar_manager->get_driver($avatar['avatar_type']) : null;

		if ($driver)
		{
			// A driver may build its own markup (for example a remote service).
			$html = $driver->get_custom_html($this->user, $avatar, '');

			if ($html !== '')
			{
				return '<span class="bryxfr-memberavatar">' . $html . '</span>';
			}

			$data = $driver->get_data($avatar);

			if (!empty($data['src']))
			{
				return '<span class="bryxfr-memberavatar"><img class="bryxfr-memberavatar-img" src="' . $data['src'] . '" width="' . self::SIZE . '" height="' . self::SIZE . '" alt="" loading="lazy" decoding="async" /></span>';
			}
		}

		return $this->initial_badge($row);
	}

	/**
	 * Round badge with the first letter of the username, in the member's colour.
	 *
	 * @param array $row User row
	 * @return string
	 */
	protected function initial_badge(array $row)
	{
		$username = isset($row['username']) ? (string) $row['username'] : '';
		$initial = ($username !== '') ? utf8_strtoupper(utf8_substr($username, 0, 1)) : '?';
		$colour = isset($row['user_colour']) ? (string) $row['user_colour'] : '';
		$style = preg_match('/^[0-9a-fA-F]{6}$/', $colour) ? ' style="background-color: #' . $colour . ';"' : '';

		return '<span class="bryxfr-memberavatar bryxfr-memberavatar-initial"' . $style . ' aria-hidden="true">' . utf8_htmlspecialchars($initial) . '</span>';
	}
}
