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

use bryxfr\posttoolkit\counter_lock;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * What the controllers of the extension share: error answers and the limit on repeated requests.
 */
abstract class base
{
	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\language\language */
	protected $language;

	/**
	 * Counts a request of a member, and tells whether they made too many in a short time.
	 *
	 * @param string	$key		Cache name of the counter, without the member
	 * @param int		$user_id
	 * @param int		$most		Requests allowed
	 * @param int		$seconds	Length of the short time
	 * @return bool
	 */
	protected function too_fast($key, $user_id, $most, $seconds)
	{
		$now = time();
		$key .= $user_id;
		$lock = counter_lock::acquire($this->cache, $key);
		$times = array_filter((array) $this->cache->get($key), function ($time) use ($now, $seconds) {
			return $time > $now - $seconds;
		});
		$allowed = count($times) < $most;

		if ($allowed)
		{
			$times[] = $now;
			$this->cache->put($key, array_values($times), $seconds);
		}

		$lock->release();

		return !$allowed;
	}

	/**
	 * Refusal of a request. Once the session has ended, the right is not what is missing: the member has to log in again.
	 *
	 * @param \phpbb\user	$user
	 * @param string		$message	Language key, for a member who is still logged in
	 * @return JsonResponse
	 */
	protected function denied(\phpbb\user $user, $message = 'NOT_AUTHORISED')
	{
		return $this->error($user->data['is_registered'] ? $message : 'LOGIN_REQUIRED', 403);
	}

	/**
	 * Error answer, in the shape phpBB's AJAX scripts read.
	 *
	 * @param string	$message	Language key
	 * @param int		$status		HTTP status
	 * @param array		$args		Arguments of the message
	 * @return JsonResponse
	 */
	protected function error($message, $status, array $args = array())
	{
		return new JsonResponse(array(
			'MESSAGE_TITLE'	=> $this->language->lang('INFORMATION'),
			'MESSAGE_TEXT'	=> $this->language->lang($message, ...$args),
		), $status);
	}
}
