<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\controller;

use bryxfr\theme\files;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the files of the themes: files/ is closed to visitors.
 */
class main
{
	/** @var files */
	protected $files;

	/**
	 * Constructor
	 *
	 * @param files $files
	 */
	public function __construct(files $files)
	{
		$this->files = $files;
	}

	/**
	 * A style sheet, a script or an image of a theme. Names change with the content, so browsers keep
	 * them for a year. Shared caches do not: phpBB may add session cookies, which they must not give to other visitors.
	 *
	 * @param string $name
	 * @return Response
	 */
	public function file($name)
	{
		$path = $this->files->path($name);

		if ($path === null || !is_file($path))
		{
			return new Response('', 404, array('Content-Type' => 'text/plain'));
		}

		$extension = pathinfo($name, PATHINFO_EXTENSION);

		return new BinaryFileResponse($path, 200, array(
			'Content-Type'				=> files::CONTENT_TYPES[$extension],
			'Cache-Control'				=> 'private, max-age=31536000, immutable',
			'X-Content-Type-Options'	=> 'nosniff',
		), false, 'inline');
	}
}
