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
 * Saves the appearance chosen with the switch of the header.
 */
class main
{
	/** Name of the link hash that protects the switch. */
	public const LINK_HASH = 'bryxfr_nightmode';

	/** @var preference */
	protected $preference;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param preference						$preference
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\user						$user
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(preference $preference, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->preference = $preference;
		$this->language = $language;
		$this->request = $request;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Saves the appearance, then answers in JSON to the script of the switch or goes back to the page.
	 *
	 * @param string $mode light, dark or auto
	 * @return \Symfony\Component\HttpFoundation\Response|void
	 */
	public function theme($mode)
	{
		if (!check_link_hash($this->request->variable('hash', ''), self::LINK_HASH) || !$this->preference->can_choose())
		{
			if ($this->request->is_ajax())
			{
				return new JsonResponse(array('error' => $this->language->lang('FORM_INVALID')), 403);
			}

			trigger_error('FORM_INVALID');
		}

		$this->preference->save((int) array_search($mode, preference::NAMES, true));

		if ($this->request->is_ajax())
		{
			return new JsonResponse(array('mode' => $mode));
		}

		$redirect = $this->request->variable('redirect', '');
		redirect($redirect !== '' ? reapply_sid($this->root_path . $redirect) : append_sid($this->root_path . 'index.' . $this->php_ext));
	}
}
