<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\controller;

use bryxfr\posttoolkit\visitor;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Suggests members whose name starts with the text typed after @.
 */
class mentions extends base
{
	/** @var int Searches allowed per member and per minute */
	const SEARCHES_PER_MINUTE = 60;

	/** @var string Cache name of the searches of a member */
	const RATE_KEY = '_bryxfr_posttoolkit_mentions_searches_';

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth						$auth
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\db\driver\driver_interface		$db
	 * @param \phpbb\language\language				$language
	 * @param \phpbb\request\request_interface		$request
	 * @param \phpbb\user							$user
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\user $user)
	{
		$this->auth = $auth;
		$this->cache = $cache;
		$this->config = $config;
		$this->db = $db;
		$this->language = $language;
		$this->request = $request;
		$this->user = $user;
	}

	/**
	 * Members whose name starts with q, as JSON: users (name, colour).
	 *
	 * @return JsonResponse
	 */
	public function search()
	{
		$this->language->add_lang('mentions', 'bryxfr/posttoolkit');

		// The names of the members are only given to those who may see the member list, as phpBB does for its own search
		if (!$this->config['bryxfr_posttoolkit_mentions_enabled'] || !$this->user->data['is_registered'] || !$this->auth->acl_get('u_bryxfr_posttoolkit_mentions')
			|| !visitor::may_list($this->auth))
		{
			return $this->error('NOT_AUTHORISED', 403);
		}

		if ($this->too_fast(self::RATE_KEY, (int) $this->user->data['user_id'], self::SEARCHES_PER_MINUTE, 60))
		{
			return $this->error('BRYXFR_POSTTOOLKIT_MENTIONS_TOO_FAST', 429);
		}

		$name = utf8_clean_string(trim($this->request->variable('q', '', true)));
		if ($name === '' || utf8_strlen($name) < max(1, (int) $this->config['bryxfr_posttoolkit_mentions_min_chars']))
		{
			return new JsonResponse(array('users' => array()));
		}

		$users = array();
		$sql = 'SELECT user_id, username, user_colour, user_avatar, user_avatar_type, user_avatar_width, user_avatar_height
			FROM ' . USERS_TABLE . '
			WHERE username_clean ' . $this->db->sql_like_expression($name . $this->db->get_any_char()) . '
				AND ' . $this->db->sql_in_set('user_type', array(USER_NORMAL, USER_FOUNDER)) . '
			ORDER BY username_clean ASC';
		$result = $this->db->sql_query_limit($sql, min(50, max(1, (int) $this->config['bryxfr_posttoolkit_mentions_max_results'])));
		while ($row = $this->db->sql_fetchrow($result))
		{
			$users[] = array(
				'name'		=> htmlspecialchars_decode($row['username'], ENT_COMPAT),
				'colour'	=> $row['user_colour'] ? '#' . $row['user_colour'] : '',
				'avatar'	=> $this->avatar($row),
			);
		}
		$this->db->sql_freeresult($result);

		return new JsonResponse(array('users' => $users));
	}

	/**
	 * Absolute address of the avatar of a member, empty without avatar or when avatars are disabled. The list is shown
	 * on another page than this route, where a relative address would not be valid.
	 *
	 * @param array $row User row with the avatar columns
	 * @return string
	 */
	protected function avatar(array $row)
	{
		if (empty($row['user_avatar']) || !function_exists('phpbb_get_user_avatar'))
		{
			return '';
		}

		$html = (string) phpbb_get_user_avatar($row, 'USER_AVATAR', false, false);

		if (!preg_match('/\ssrc="([^"]+)"/', $html, $match))
		{
			return '';
		}

		$src = htmlspecialchars_decode($match[1], ENT_COMPAT);

		if (preg_match('#\A(?:https?:)?//#i', $src))
		{
			return $src;
		}

		return generate_board_url() . '/' . preg_replace('#\A(?:\.{1,2}/)+#', '', ltrim($src, '/'));
	}
}
