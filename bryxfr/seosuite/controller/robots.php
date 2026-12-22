<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\controller;

use bryxfr\seosuite\robots\generator;
use phpbb\exception\http_exception;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the robots.txt file.
 */
class robots
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var generator */
	protected $generator;

	/** @var \phpbb\symfony_request */
	protected $symfony_request;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config		$config
	 * @param generator					$generator
	 * @param \phpbb\symfony_request	$symfony_request
	 */
	public function __construct(\phpbb\config\config $config, generator $generator, \phpbb\symfony_request $symfony_request)
	{
		$this->config = $config;
		$this->generator = $generator;
		$this->symfony_request = $symfony_request;
	}

	/**
	 * The robots.txt file as plain text, revalidated with its ETag. Shared caches do not keep it: phpBB may add session
	 * cookies, which they must not give to other visitors.
	 *
	 * @return Response
	 */
	public function robots()
	{
		if (empty($this->config['bryxfr_seosuite_robots_enabled']))
		{
			throw new http_exception(404, 'PAGE_NOT_FOUND');
		}

		$content = $this->generator->get();

		$response = new Response($content, Response::HTTP_OK, array(
			'Content-Type'				=> 'text/plain; charset=UTF-8',
			'X-Content-Type-Options'	=> 'nosniff',
		));
		$response->setPrivate();
		$response->setMaxAge(generator::CACHE_TTL);
		$response->setEtag(hash('sha256', $content));
		$response->isNotModified($this->symfony_request);
		$response->prepare($this->symfony_request);

		return $response;
	}
}
