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

use phpbb\exception\http_exception;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sitemap index (/sitemap.xml) and sitemap files (/sitemap-1.xml, /sitemap-2.xml...).
 */
class sitemap
{
	/** @var \bryxfr\seosuite\sitemap\generator */
	protected $generator;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/**
	 * Constructor
	 *
	 * @param \bryxfr\seosuite\sitemap\generator		$generator
	 * @param \phpbb\controller\helper		$helper
	 */
	public function __construct(\bryxfr\seosuite\sitemap\generator $generator, \phpbb\controller\helper $helper)
	{
		$this->generator = $generator;
		$this->helper = $helper;
	}

	/**
	 * Sitemap index: one entry per sitemap file.
	 *
	 * @return Response
	 */
	public function index()
	{
		$this->check_enabled();

		$lastmods = $this->generator->lastmods();
		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		for ($file = 1, $count = $this->generator->file_count(); $file <= $count; $file++)
		{
			// Same address of the board as in the files, https of a proxy included: the absolute routes do not see it
			$loc = generate_board_url(true) . $this->helper->route('bryxfr_seosuite_sitemap_page', array('page' => $file), false, '');
			$xml .= "\t<sitemap>\n\t\t<loc>" . $this->escape($loc) . "</loc>\n" . $this->lastmod(isset($lastmods[$file]) ? $lastmods[$file] : 0, "\t\t") . "\t</sitemap>\n";
		}

		return $this->response($xml . '</sitemapindex>' . "\n");
	}

	/**
	 * One sitemap file.
	 *
	 * @param int $page File number, from 1
	 * @return Response
	 */
	public function page($page)
	{
		$this->check_enabled();

		$entries = $this->generator->entries((int) $page);

		if ($entries === null)
		{
			return new Response('', Response::HTTP_NOT_FOUND, array('Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store'));
		}

		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		foreach ($entries as $entry)
		{
			$xml .= "\t<url>\n\t\t<loc>" . $this->escape($entry[0]) . "</loc>\n" . $this->lastmod($entry[1], "\t\t") . "\t</url>\n";
		}

		return $this->response($xml . '</urlset>' . "\n");
	}

	/**
	 * Page not found when the sitemap is not served.
	 *
	 * @return void
	 * @throws http_exception
	 */
	protected function check_enabled()
	{
		if (!$this->generator->is_enabled())
		{
			throw new http_exception(404, 'PAGE_NOT_FOUND');
		}
	}

	/**
	 * XML response, kept by its reader for a short time. Shared caches do not keep it: phpBB may add session cookies,
	 * which they must not give to other visitors.
	 *
	 * @param string $xml Document
	 * @return Response
	 */
	protected function response($xml)
	{
		// The sitemap itself is not a page to show in search results
		$response = new Response($xml, Response::HTTP_OK, array(
			'Content-Type'	=> 'application/xml; charset=UTF-8',
			'X-Robots-Tag'	=> 'noindex',
		));
		$response->setPrivate();
		$response->setMaxAge(3600);

		return $response;
	}

	/**
	 * Lastmod element, empty when the date is unknown.
	 *
	 * @param int		$time	Timestamp
	 * @param string	$indent	Indentation
	 * @return string
	 */
	protected function lastmod($time, $indent)
	{
		return ($time > 0) ? $indent . '<lastmod>' . gmdate('Y-m-d\TH:i:s\Z', $time) . "</lastmod>\n" : '';
	}

	/**
	 * Text escaped for XML.
	 *
	 * @param string $text Text
	 * @return string
	 */
	protected function escape($text)
	{
		return utf8_htmlspecialchars($text);
	}
}
