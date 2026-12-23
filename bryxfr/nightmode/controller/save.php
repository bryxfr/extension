<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\nightmode\controller;

use bryxfr\nightmode\preference;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Saves the choice a member makes with the switch, sent by its script.
 */
class save
{
	/** Name of the link hash that protects the choice */
	const LINK_HASH = 'bryxfr_nightmode';

	/** @var preference */
	protected $preference;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/**
	 * Constructor
	 *
	 * @param preference						$preference
	 * @param \phpbb\request\request_interface	$request
	 */
	public function __construct(preference $preference, \phpbb\request\request_interface $request)
	{
		$this->preference = $preference;
		$this->request = $request;
	}

	/**
	 * Saves the choice.
	 *
	 * @return JsonResponse
	 */
	public function handle()
	{
		$mode = preference::mode($this->request->variable('mode', '', false, \phpbb\request\request_interface::POST));
		$hash = $this->request->variable('hash', '', false, \phpbb\request\request_interface::POST);

		if (!$mode || !$this->preference->is_member())
		{
			return new JsonResponse(array('saved' => false), 403);
		}

		if (!check_link_hash($hash, self::LINK_HASH))
		{
			// phpBB changes the hashes of a member along with the session: a page left open gets the new one, which the
			// pages of other sites cannot read
			return new JsonResponse(array('saved' => false, 'hash' => generate_link_hash(self::LINK_HASH)), 403);
		}

		$this->preference->save($mode);

		return new JsonResponse(array('saved' => true));
	}
}
