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

use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Live preview of the message being written.
 */
class main extends base
{
	/** @var int Longest text previewed */
	const MAX_LENGTH = 60000;

	/** @var int Previews allowed per member and per minute */
	const PER_MINUTE = 60;

	/** @var \phpbb\config\config */
	protected $config;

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
		if (!$this->config['bryxfr_posttoolkit_preview'] || !$this->user->data['is_registered'] || !empty($this->user->data['is_bot']))
		{
			return $this->error('NOT_AUTHORISED', 403);
		}

		if (!check_link_hash($this->request->variable('hash', ''), 'bryxfr_posttoolkit_preview'))
		{
			return $this->error('FORM_INVALID', 400);
		}

		if ($this->too_fast('_bryxfr_posttoolkit_previews_', (int) $this->user->data['user_id'], self::PER_MINUTE, 60))
		{
			return $this->error('BRYXFR_POSTTOOLKIT_PREVIEW_TOO_FAST', 429);
		}

		$text = utf8_substr($this->request->variable('message', '', true), 0, self::MAX_LENGTH);
		$uid = $bitfield = '';
		$flags = 0;

		generate_text_for_storage($text, $uid, $bitfield, $flags, (bool) $this->config['allow_bbcode'], true, (bool) $this->config['allow_smilies']);

		return new JsonResponse(array(
			'html'	=> generate_text_for_display($text, $uid, $bitfield, $flags),
		));
	}
}
