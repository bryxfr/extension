<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme;

/**
 * Cache of the compiled templates while a page shows a draft: the templates of the draft, which change at each
 * save, are compiled for this page alone and leave no file behind; the others keep the cache of phpBB.
 */
class preview_cache implements \Twig\Cache\CacheInterface
{
	/** @var \Twig\Cache\CacheInterface */
	protected $cache;

	/** @var string */
	protected $path;

	/**
	 * Constructor
	 *
	 * @param \Twig\Cache\CacheInterface	$cache	Cache of phpBB
	 * @param string						$path	Folder of the templates of the draft, with its last slash
	 */
	public function __construct(\Twig\Cache\CacheInterface $cache, $path)
	{
		$this->cache = $cache;
		$this->path = $path;
	}

	/**
	 * {@inheritdoc}
	 */
	public function generateKey($name, $className): string
	{
		return is_file($this->path . $name) ? '' : $this->cache->generateKey($name, $className);
	}

	/**
	 * {@inheritdoc}
	 */
	public function write($key, $content): void
	{
		if ($key !== '')
		{
			$this->cache->write($key, $content);
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function load($key): void
	{
		if ($key !== '')
		{
			$this->cache->load($key);
		}
	}

	/**
	 * {@inheritdoc}
	 */
	public function getTimestamp($key): int
	{
		return $key !== '' ? $this->cache->getTimestamp($key) : 0;
	}
}
