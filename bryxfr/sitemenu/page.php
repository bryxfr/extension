<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu;

/**
 * Page being viewed, to find the links of the menu that lead to it.
 */
class page
{
	/** How well a link fits: the board the page belongs to, or the page itself (more with each parameter it names) */
	const NO_FIT = 0;
	const FITS_BOARD = 1;
	const FITS_PAGE = 2;

	/** @var string Host of the board */
	protected $host;

	/** @var string Path of the board, with its last slash */
	protected $root;

	/** @var array Paths that lead to the page */
	protected $paths = array();

	/** @var array Parameters of the page */
	protected $parameters = array();

	/**
	 * Constructor
	 *
	 * @param \phpbb\user	$user
	 * @param array			$addresses Script of phpBB and address asked for, which differ when addresses are rewritten
	 */
	public function __construct(\phpbb\user $user, array $addresses)
	{
		$this->host = $user->host;
		$this->root = rawurldecode(htmlspecialchars_decode($user->page['root_script_path'], ENT_COMPAT));

		foreach ($addresses as $address)
		{
			$this->paths[] = $this->path(explode('?', htmlspecialchars_decode($address, ENT_COMPAT))[0]);
		}

		parse_str(htmlspecialchars_decode($user->page['query_string'], ENT_COMPAT), $this->parameters);
	}

	/**
	 * Links that lead to the page. When there is none, those that lead to the board index stand for the whole board.
	 *
	 * @param array $items
	 * @return array Value of the attribute aria-current, by ID of the links
	 */
	public function current(array $items)
	{
		$fits = array();

		foreach ($items as $item)
		{
			$fits[$item['id']] = $this->fit($item['url']);
		}

		$best = $fits ? max($fits) : self::NO_FIT;

		return $best === self::NO_FIT ? array() : array_fill_keys(array_keys($fits, $best, true), $best === self::FITS_BOARD ? 'true' : 'page');
	}

	/**
	 * How well an address fits the page.
	 *
	 * @param string $url
	 * @return int
	 */
	protected function fit($url)
	{
		// Without address, a link is only the title of its sub-menu. phpBB writes its own addresses from the page.
		$parts = $url !== '' ? parse_url(preg_replace('#^\./(?:\.\./)*#', $this->root, $url)) : false;

		if (!$parts || isset($parts['fragment']) || (isset($parts['host']) && strtolower($parts['host']) !== $this->host))
		{
			return self::NO_FIT;
		}

		$path = $this->path(isset($parts['path']) ? $parts['path'] : '/');
		$parameters = array();
		parse_str(isset($parts['query']) ? $parts['query'] : '', $parameters);
		unset($parameters['sid'], $parameters['redirect']);

		foreach ($parameters as $name => $value)
		{
			if (!isset($this->parameters[$name]) || $this->parameters[$name] !== $value)
			{
				return self::NO_FIT;
			}
		}

		if (in_array($path, $this->paths, true))
		{
			return self::FITS_PAGE + count($parameters);
		}

		return !$parameters && $path === $this->path($this->root) ? self::FITS_BOARD : self::NO_FIT;
	}

	/**
	 * Path that can be compared: without encoding, last slash, index.php, nor the app.php before a route.
	 *
	 * @param string $path
	 * @return string
	 */
	protected function path($path)
	{
		$path = rawurldecode($path);

		if (strpos($path, $this->root) === 0)
		{
			$path = $this->root . preg_replace('#^(?:index\.[a-z0-9]+$|app\.[a-z0-9]+/)#D', '', substr($path, strlen($this->root)));
		}

		return rtrim($path, '/');
	}
}
