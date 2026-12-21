<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\postmodels\controller;

use bryxfr\postmodels\catalog;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Gives the text of a template when it is inserted, after checking the same rights as the editor.
 */
class main
{
	/** @var catalog */
	protected $catalog;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param catalog							$catalog
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\user						$user
	 * @param string							$php_ext
	 */
	public function __construct(catalog $catalog, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\user $user, $php_ext)
	{
		$this->catalog = $catalog;
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->language = $language;
		$this->request = $request;
		$this->user = $user;
		$this->php_ext = $php_ext;
	}

	/**
	 * Text of a template, with its variables replaced, for the forum (f) and topic (t) being written in.
	 * Without a forum, the template is for a private message.
	 *
	 * @param int $model_id
	 * @return JsonResponse
	 */
	public function content($model_id)
	{
		$this->language->add_lang('common', 'bryxfr/postmodels');

		$forum_id = $this->request->variable('f', 0);
		$topic_id = $this->request->variable('t', 0);

		if (!$this->config['bryxfr_postmodels_enabled'] || !self::allowed($this->auth, $forum_id))
		{
			return $this->error('NOT_AUTHORISED', 403);
		}

		$visible = $this->catalog->visible($forum_id);
		$model = isset($visible[(int) $model_id]) ? $this->catalog->get($model_id) : null;

		if ($model === null)
		{
			return $this->error('BRYXFR_POSTMODELS_NOT_FOUND', 404);
		}

		$text = strtr($model['model_content'], $this->variables($forum_id, $topic_id));

		return new JsonResponse(array(
			'title'		=> htmlspecialchars_decode($model['model_title'], ENT_COMPAT),
			'content'	=> htmlspecialchars_decode($text, ENT_COMPAT),
		));
	}

	/**
	 * Whether the current user may use templates in a forum, or in private messages when the forum ID is 0.
	 *
	 * @param \phpbb\auth\auth	$auth
	 * @param int				$forum_id
	 * @return bool
	 */
	public static function allowed(\phpbb\auth\auth $auth, $forum_id)
	{
		if ($forum_id)
		{
			return $auth->acl_get('f_read', (int) $forum_id) && $auth->acl_get('f_bryxfr_postmodels', (int) $forum_id);
		}

		return $auth->acl_get('u_sendpm') && $auth->acl_get('u_bryxfr_postmodels_pm');
	}

	/**
	 * Values of the variables a template may hold, kept HTML escaped like the template text. Values that do not
	 * apply where the member writes are empty.
	 *
	 * @param int $forum_id
	 * @param int $topic_id
	 * @return array
	 */
	protected function variables($forum_id, $topic_id)
	{
		$board_url = generate_board_url() . '/';
		$now = time();

		$values = array(
			'{USERNAME}'	=> $this->user->data['username'],
			'{SITE_NAME}'	=> $this->config['sitename'],
			'{BOARD_URL}'	=> $board_url,
			'{DATE}'		=> $this->user->format_date($now, $this->language->lang('BRYXFR_POSTMODELS_DATE_FORMAT')),
			'{TIME}'		=> $this->user->format_date($now, 'H:i'),
			'{FORUM_NAME}'	=> '',
			'{FORUM_URL}'	=> '',
			'{TOPIC_TITLE}'	=> '',
			'{TOPIC_URL}'	=> '',
		);

		if (!$forum_id)
		{
			return $values;
		}

		$sql = 'SELECT forum_name
			FROM ' . FORUMS_TABLE . '
			WHERE forum_id = ' . (int) $forum_id;
		$result = $this->db->sql_query($sql);
		$forum_name = $this->db->sql_fetchfield('forum_name');
		$this->db->sql_freeresult($result);

		if ($forum_name !== false)
		{
			$values['{FORUM_NAME}'] = $forum_name;
			$values['{FORUM_URL}'] = $board_url . 'viewforum.' . $this->php_ext . '?f=' . (int) $forum_id;
		}

		if ($topic_id)
		{
			$sql = 'SELECT topic_title, topic_visibility
				FROM ' . TOPICS_TABLE . '
				WHERE topic_id = ' . (int) $topic_id . '
					AND forum_id = ' . (int) $forum_id;
			$result = $this->db->sql_query($sql);
			$topic = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			if ($topic && ((int) $topic['topic_visibility'] === ITEM_APPROVED || $this->auth->acl_get('m_approve', (int) $forum_id)))
			{
				$values['{TOPIC_TITLE}'] = censor_text($topic['topic_title']);
				$values['{TOPIC_URL}'] = $board_url . 'viewtopic.' . $this->php_ext . '?t=' . (int) $topic_id;
			}
		}

		return $values;
	}

	/**
	 * Error answer, in the shape phpBB's AJAX scripts read.
	 *
	 * @param string	$message	Language key
	 * @param int		$status		HTTP status
	 * @return JsonResponse
	 */
	protected function error($message, $status)
	{
		return new JsonResponse(array(
			'MESSAGE_TITLE'	=> $this->language->lang('INFORMATION'),
			'MESSAGE_TEXT'	=> $this->language->lang($message),
		), $status);
	}
}
