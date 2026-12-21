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
 * Templates of prosilver that a theme replaces: the list of those it may replace, their original code,
 * the check of a new code and the use of a folder of templates on a page.
 */
class overrides
{
	/** @var string Template folder of prosilver, from the board root */
	const PROSILVER = 'styles/prosilver/template/';

	/** @var \phpbb\template\twig\environment */
	protected $environment;

	/** @var \phpbb\template\twig\loader */
	protected $loader;

	/** @var string */
	protected $root_path;

	/** @var array|null */
	protected $names;

	/**
	 * Constructor
	 *
	 * @param \phpbb\template\twig\environment	$environment
	 * @param \phpbb\template\twig\loader		$loader
	 * @param string							$root_path
	 */
	public function __construct(\phpbb\template\twig\environment $environment, \phpbb\template\twig\loader $loader, $root_path)
	{
		$this->environment = $environment;
		$this->loader = $loader;
		$this->root_path = $root_path;
	}

	/**
	 * Names of the templates of prosilver, from its template folder, sorted.
	 *
	 * @return array
	 */
	public function names()
	{
		if ($this->names === null)
		{
			$this->names = array();
			$folder = $this->root_path . self::PROSILVER;

			if (is_dir($folder))
			{
				$files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS));
				foreach ($files as $file)
				{
					$name = str_replace('\\', '/', substr($file->getPathname(), strlen($folder)));
					if (catalogue::is_code_name('templates', $name))
					{
						$this->names[] = $name;
					}
				}
			}

			sort($this->names, SORT_STRING);
		}

		return $this->names;
	}

	/**
	 * Whether prosilver has this template.
	 *
	 * @param string $name
	 * @return bool
	 */
	public function exists($name)
	{
		return in_array($name, $this->names(), true);
	}

	/**
	 * Code of a template of prosilver.
	 *
	 * @param string $name
	 * @return string
	 */
	public function original($name)
	{
		if (!$this->exists($name))
		{
			return '';
		}

		$code = @file_get_contents($this->root_path . self::PROSILVER . $name);

		return $code === false ? '' : str_replace("\r\n", "\n", $code);
	}

	/**
	 * Compiles a template without running it, to find a syntax error before it reaches the board.
	 *
	 * @param string $name
	 * @param string $code
	 * @return array|null array(message, line), or null when the template compiles
	 */
	public function check($name, $code)
	{
		try
		{
			$this->environment->compileSource(new \Twig\Source($code, $name));
		}
		catch (\Twig\Error\Error $e)
		{
			return array($e->getRawMessage(), (int) $e->getTemplateLine());
		}

		return null;
	}

	/**
	 * Looks for the templates of the page in a folder first, before those of the style.
	 *
	 * @param string $path Folder of templates
	 * @return void
	 */
	public function prepend($path)
	{
		$path = rtrim(str_replace('\\', '/', realpath($path)), '/');

		if ($path !== '' && !in_array($path, $this->loader->getPaths(), true))
		{
			$this->loader->prependPath($path);
		}
	}
}
