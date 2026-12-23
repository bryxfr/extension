<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\controller;

use bryxfr\advertisements\slots;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Views and clicks of the image advertisements, counted when the board asks for it. Nothing about the visitor is
 * kept: only one number per place goes up.
 */
class main
{
	/** @var slots */
	protected $slots;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param slots					$slots
	 * @param \phpbb\config\config	$config
	 * @param \phpbb\user			$user
	 */
	public function __construct(slots $slots, \phpbb\config\config $config, \phpbb\user $user)
	{
		$this->slots = $slots;
		$this->config = $config;
		$this->user = $user;
	}

	/**
	 * Counts one view of the image of a place, sent by the page once half the image was on screen.
	 *
	 * @param string $place
	 * @return Response
	 */
	public function view($place)
	{
		if ($this->image($place) !== null)
		{
			$this->count('views', $place);
		}

		// The page sends no cookie: the session that phpBB has just opened for this request would be one more guest online
		if (!empty($this->user->data['session_created']) && (int) $this->user->data['user_id'] === ANONYMOUS)
		{
			$this->user->session_kill(false);
		}

		return new Response('', 204, array('Cache-Control' => 'no-store'));
	}

	/**
	 * Counts one click on the image of a place, then goes to its link.
	 *
	 * @param string	$place
	 * @param Request	$request
	 * @return Response
	 */
	public function click($place, Request $request)
	{
		$slot = $this->image($place);

		if ($slot === null || $slot['link'] === '')
		{
			return new Response('', 404, array('Content-Type' => 'text/plain'));
		}

		// Browsers that load the address without going there, as the image of a message, make no click
		if (in_array($request->headers->get('Sec-Fetch-Mode', ''), array('', 'navigate'), true))
		{
			$this->count('clicks', $place);
		}

		// The link is saved as the form gives it: the "&" of an address are escaped
		return new RedirectResponse(htmlspecialchars_decode($slot['link'], ENT_COMPAT), 302, array('Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex'));
	}

	/**
	 * Image advertisement of a place, when there is one.
	 *
	 * @param string $place
	 * @return array|null
	 */
	protected function image($place)
	{
		$slots = $this->slots->get();

		if (!isset($slots[$place]) || $slots[$place]['source'] !== 'image' || $slots[$place]['desktop'] === '')
		{
			return null;
		}

		return $slots[$place];
	}

	/**
	 * Adds one to a counter, when counting is on and the visitor is not a bot. The counters are dynamic settings,
	 * changed in the database without emptying the cache of the settings.
	 *
	 * @param string $kind	views or clicks
	 * @param string $place
	 * @return void
	 */
	protected function count($kind, $place)
	{
		if (empty($this->config[slots::CONFIG_PREFIX . 'stats']) || !empty($this->user->data['is_bot']))
		{
			return;
		}

		$this->config->increment(slots::CONFIG_PREFIX . $kind . '_' . $place, 1, false);
	}
}
