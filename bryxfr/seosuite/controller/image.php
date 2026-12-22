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

use bryxfr\seosuite\images;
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
	 * Sends an image. A new image always has a new name, so it is cached for a year.
	 *
	 * @param string $name
	 * @return Response
	 */
	public function view($name)
	{
		return $this->send($name, 'max-age=31536000, immutable');
	}

	/**
	 * Sends the favicon at the address that browsers and robots ask for by themselves, without reading a page. This
	 * address never changes, so it is cached for a day.
	 *
	 * @return Response
	 */
	public function favicon()
	{
		return $this->send($this->images->current('favicon'), 'max-age=86400');
	}

	/**
	 * Response with the file. It is kept by browsers only: phpBB may add session cookies, which a shared cache must not
	 * give to other visitors. An SVG file opened by itself can neither run a script nor load anything.
	 *
	 * @param string $name
	 * @param string $lifetime
	 * @return Response
	 */
	protected function send($name, $lifetime)
	{
		$path = $this->images->path($name);

		if ($path === null)
		{
			return new Response('', Response::HTTP_NOT_FOUND, array('Content-Type' => 'text/plain'));
		}

		return new BinaryFileResponse($path, Response::HTTP_OK, array(
			'Content-Type'				=> images::type($name),
			'Cache-Control'				=> 'private, ' . $lifetime,
			'X-Content-Type-Options'	=> 'nosniff',
			'Content-Security-Policy'	=> "default-src 'none'; img-src data:; style-src 'unsafe-inline'; sandbox",
		), false, 'inline');
	}
}
