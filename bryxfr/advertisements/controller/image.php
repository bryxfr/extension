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

use bryxfr\advertisements\images;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the images sent by administrators: files/ is closed to visitors.
 */
class image
{
	/** @var images */
	protected $images;

	/**
	 * Constructor
	 *
	 * @param images $images
	 */
	public function __construct(images $images)
	{
		$this->images = $images;
	}

	/**
	 * Sends an image. A new image always has a new name, so browsers keep it for a year. Shared caches do not:
	 * phpBB may add session cookies, which they must not give to other visitors.
	 *
	 * @param string $name
	 * @return Response
	 */
	public function view($name)
	{
		$path = $this->images->path($name);

		if ($path === null)
		{
			return new Response('', 404, array('Content-Type' => 'text/plain'));
		}

		return new BinaryFileResponse($path, 200, array(
			'Content-Type'				=> images::TYPES[pathinfo($name, PATHINFO_EXTENSION)],
			'Cache-Control'				=> 'private, max-age=31536000, immutable',
			'X-Content-Type-Options'	=> 'nosniff',
			'Content-Security-Policy'	=> "default-src 'none'",
		), false, 'inline');
	}
}
