<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\event;

use bryxfr\theme\controller\main as controller;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Sends the files of the themes before the session of the visitor starts. They hold nothing private, and a page
 * needs them even when phpBB answers every address with a message or a redirection: board disabled or overloaded,
 * visitor banned, password to change.
 */
class file_listener implements EventSubscriberInterface
{
	/** @var controller */
	protected $controller;

	/** @var \phpbb\symfony_request */
	protected $symfony_request;

	/**
	 * Constructor
	 *
	 * @param controller				$controller
	 * @param \phpbb\symfony_request	$symfony_request
	 */
	public function __construct(controller $controller, \phpbb\symfony_request $symfony_request)
	{
		$this->controller = $controller;
		$this->symfony_request = $symfony_request;
	}

	/**
	 * Events listened to
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.common'	=> 'send_file',
		);
	}

	/**
	 * Sends the file asked by the address, if it is one of a theme. Any other address goes on as usual.
	 *
	 * @return void
	 */
	public function send_file()
	{
		if (!$this->symfony_request->isMethodSafe() || !preg_match('#^/theme/file/([a-z0-9.-]+)$#', $this->symfony_request->getPathInfo(), $match))
		{
			return;
		}

		$response = $this->controller->file($match[1]);
		$response->prepare($this->symfony_request);
		$response->send();

		garbage_collection();
		exit_handler();
	}
}
