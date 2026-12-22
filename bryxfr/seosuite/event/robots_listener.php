<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\event;

use bryxfr\seosuite\robots\generator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permission of the robots page and access denied to refused crawlers.
 */
class robots_listener implements EventSubscriberInterface
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var generator */
	protected $generator;

	/** @var \phpbb\symfony_request */
	protected $symfony_request;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config		$config
	 * @param generator					$generator
	 * @param \phpbb\symfony_request	$symfony_request
	 * @param \phpbb\user				$user
	 */
	public function __construct(\phpbb\config\config $config, generator $generator, \phpbb\symfony_request $symfony_request, \phpbb\user $user)
	{
		$this->config = $config;
		$this->generator = $generator;
		$this->symfony_request = $symfony_request;
		$this->user = $user;
	}

	/**
	 * Assign functions defined in this class to event listeners in the core
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'	=> 'add_permission',
			'core.user_setup'	=> 'deny_refused_crawlers',
		);
	}

	/**
	 * Permission to manage crawlers.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['a_bryxfr_seosuite_robots'] = array('lang' => 'ACL_A_BRYXFR_SEOSUITE_ROBOTS', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * Answers 403 to unwanted crawlers, and to AI crawlers when they are refused.
	 * Registered members are never refused, and robots.txt stays readable for everyone.
	 *
	 * @return void
	 */
	public function deny_refused_crawlers()
	{
		if (empty($this->config['bryxfr_seosuite_robots_deny']) || !empty($this->user->data['is_registered']) || $this->is_robots_txt())
		{
			return;
		}

		$refused = $this->generator->is_blocked_agent((string) $this->user->browser);

		if (!$refused && $this->config['bryxfr_seosuite_robots_ai_disallow'] && !empty($this->user->data['is_bot']))
		{
			$group_id = $this->generator->ai_group_id();
			$refused = $group_id && (int) $this->user->data['group_id'] === $group_id;
		}

		if ($refused)
		{
			$response = new Response("403 Forbidden\n", Response::HTTP_FORBIDDEN, array(
				'Content-Type'	=> 'text/plain; charset=UTF-8',
				'Cache-Control'	=> 'no-store',
			));
			$response->send();

			garbage_collection();
			exit_handler();
		}
	}

	/**
	 * Whether the request asks for the robots.txt file of the extension.
	 *
	 * @return bool
	 */
	protected function is_robots_txt()
	{
		return $this->symfony_request->getPathInfo() === '/robots.txt';
	}
}
