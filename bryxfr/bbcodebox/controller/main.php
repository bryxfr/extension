<?php
/**
 *
 * BBCode Box. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\bbcodebox\controller;

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Live preview of the message being written.
 */
class main
{
	/** @var int Longest text previewed */
	const MAX_LENGTH = 60000;

	/** @var int Previews allowed per member and per minute */
	const PER_MINUTE = 60;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\language\language				$language
	 * @param \phpbb\request\request_interface		$request
	 * @param \phpbb\user							$user
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\user $user)
	{
		$this->cache = $cache;
		$this->config = $config;
		$this->language = $language;
		$this->request = $request;
		$this->user = $user;
	}

	/**
	 * Renders the posted message as it would show once sent, with the BBCodes the member may use.
	 *
	 * @return JsonResponse
	 */
	public function preview()
	{
		if (!$this->config['bryxfr_bbcodebox_preview'] || !$this->user->data['is_registered'] || !empty($this->user->data['is_bot']))
		{
			return $this->error('NOT_AUTHORISED', 403);
		}

		if (!check_link_hash($this->request->variable('hash', ''), 'bryxfr_bbcodebox_preview'))
		{
			return $this->error('FORM_INVALID', 400);
		}

		if ($this->too_fast((int) $this->user->data['user_id']))
		{
			return $this->error('BRYXFR_BBCB_PREVIEW_TOO_FAST', 429);
		}

		$text = utf8_substr($this->request->variable('message', '', true), 0, self::MAX_LENGTH);
		$uid = $bitfield = '';
		$flags = 0;

		generate_text_for_storage($text, $uid, $bitfield, $flags, (bool) $this->config['allow_bbcode'], true, (bool) $this->config['allow_smilies']);

		return new JsonResponse(array(
			'html'	=> generate_text_for_display($text, $uid, $bitfield, $flags),
		));
	}

	/**
	 * Counts a preview, and tells whether the member asked for too many in the last minute.
	 *
	 * @param int $user_id
	 * @return bool
	 */
	protected function too_fast($user_id)
	{
		$now = time();
		$key = '_bryxfr_bbcodebox_previews_' . $user_id;
		$times = array_filter((array) $this->cache->get($key), function ($time) use ($now) {
			return $time > $now - 60;
		});

		if (count($times) >= self::PER_MINUTE)
		{
			return true;
		}

		$times[] = $now;
		$this->cache->put($key, array_values($times), 60);

		return false;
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
