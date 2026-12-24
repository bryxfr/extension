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
 * The files shipped with prosilver that a theme can replace: templates and images. Nothing in
 * the style folder is ever written; replaced templates are read from a folder of the extension
 * put first in the template path.
 */
class prosilver
{
	/** @var string Folder of the templates, from the board root */
	const TEMPLATES = 'styles/prosilver/template/';

	/** @var string Folder of the theme (style sheets and images), from the board root */
	const THEME = 'styles/prosilver/theme/';

	/** @var array Image types of the theme that can be replaced */
	const IMAGE_EXTENSIONS = array('png', 'gif', 'jpg', 'jpeg', 'svg', 'webp');

	/** @var \phpbb\template\twig\environment */
	protected $environment;

	/** @var \phpbb\template\twig\loader */
	protected $loader;

	/** @var string */
	protected $root_path;

	/** @var array Scanned files by kind, once per request */
	protected $files = array();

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
	 * Templates of prosilver: name => path.
	 *
	 * @return array
	 */
	public function templates()
	{
		return $this->scan('templates', self::TEMPLATES, array('html'));
	}

	/**
	 * Images of the theme of prosilver that its style sheets or templates use: name => path.
	 * Images in the language folders are left out.
	 *
	 * @return array
	 */
	public function images()
	{
		if (!isset($this->files['used_images']))
		{
			$used = array();

			foreach ($this->stylesheets() as $name => $path)
			{
				foreach ($this->image_rules($name, (string) @file_get_contents($path)) as $rule)
				{
					$used[$rule['image']] = true;
				}
			}

			foreach ($this->templates() as $path)
			{
				preg_match_all('#T_THEME_PATH\s*\}\}?/(images/[a-zA-Z0-9_/-]+\.[a-z]+)#', (string) @file_get_contents($path), $matches);
				foreach ($matches[1] as $image)
				{
					$used[$image] = true;
				}
			}

			$images = array();
			foreach ($this->scan('images', self::THEME, self::IMAGE_EXTENSIONS) as $name => $path)
			{
				if (isset($used[$name]) && strpos($name, 'images/') === 0)
				{
					$images[$name] = $path;
				}
			}
			$this->files['used_images'] = $images;
		}

		return $this->files['used_images'];
	}

	/**
	 * Style sheets of the theme of prosilver, without the language folders: name => path.
	 *
	 * @return array
	 */
	public function stylesheets()
	{
		return array_filter($this->scan('stylesheets', self::THEME, array('css')), function ($name)
		{
			return strpos($name, '/') === false;
		}, ARRAY_FILTER_USE_KEY);
	}

	/**
	 * Group of an image in the editor.
	 *
	 * @param string $name
	 * @return string general, forums or topics
	 */
	public static function image_group($name)
	{
		if (strpos($name, 'images/forum_') === 0 || strpos($name, 'images/subforum_') === 0)
		{
			return 'forums';
		}

		return preg_match('#^images/(?:topic_|announce_|sticky_|global_)#', $name) ? 'topics' : 'general';
	}

	/**
	 * Width and height of an image of the theme; an SVG without size is measured by its viewBox.
	 *
	 * @param string $path
	 * @return array|null
	 */
	public static function image_size($path)
	{
		$size = @getimagesize($path);
		if ($size && $size[0] > 0)
		{
			return array((int) $size[0], (int) $size[1]);
		}

		$head = (string) @file_get_contents($path, false, null, 0, 4096);
		if (substr($path, -4) === '.svg' && preg_match('#<svg\b[^>]*\bviewBox="[\d.\s-]*?\s([\d.]+)\s+([\d.]+)"#', $head, $box))
		{
			return array((int) round((float) $box[1]), (int) round((float) $box[2]));
		}

		return null;
	}

	/**
	 * Background images of a style sheet: selector, enclosing @media or @supports conditions,
	 * and path of the image from the theme folder.
	 *
	 * @param string $name		Name of the style sheet in the theme folder
	 * @param string $source	Its content
	 * @return array
	 */
	public function image_rules($name, $source)
	{
		$folder = strpos($name, '/') === false ? '' : dirname($name) . '/';
		$source = preg_replace('#/\*.*?\*/#s', '', $source);
		$rules = $stack = array();

		preg_match_all('#([^{}]*)([{}])#', $source, $tokens, PREG_SET_ORDER);
		foreach ($tokens as $token)
		{
			$text = trim($token[1]);

			if ($token[2] === '{')
			{
				// A previous @import or @charset ends with a semicolon
				$stack[] = trim(substr($text, (int) strrpos(';' . $text, ';')));
				continue;
			}

			$selector = array_pop($stack);
			if ($selector === null || $selector === '' || $selector[0] === '@')
			{
				continue;
			}

			foreach ($stack as $prelude)
			{
				if (!preg_match('#^@(?:media|supports)\b#i', $prelude))
				{
					continue 2;
				}
			}

			preg_match_all('#background(?:-image)?\s*:[^;]*?url\(\s*[\'"]?(?:\./)?([^\'")?\#]+)#i', $text, $references);
			foreach ($references[1] as $reference)
			{
				$rules[] = array('selector' => $selector, 'media' => $stack, 'image' => $folder . $reference);
			}
		}

		return $rules;
	}

	/**
	 * Background image rules of all the style sheets, read once per request.
	 *
	 * @return array
	 */
	public function all_image_rules()
	{
		if (!isset($this->files['image_rules']))
		{
			$rules = array();
			foreach ($this->stylesheets() as $name => $path)
			{
				$rules = array_merge($rules, $this->image_rules($name, (string) @file_get_contents($path)));
			}
			$this->files['image_rules'] = $rules;
		}

		return $this->files['image_rules'];
	}

	/**
	 * Groups of templates in the editor.
	 *
	 * @return array
	 */
	public static function template_groups()
	{
		return array('general', 'forums', 'posting', 'messages', 'groups', 'profiles', 'account', 'login', 'moderation');
	}

	/**
	 * Group of a template, from its name.
	 *
	 * @param string $name
	 * @return string
	 */
	public static function template_group($name)
	{
		$prefixes = array(
			'moderation'	=> array('mcp_', 'report_body'),
			'messages'		=> array('ucp_pm_', 'posting_pm_'),
			'groups'		=> array('ucp_groups_'),
			'profiles'		=> array('memberlist_', 'profilefields/', 'ucp_profile_', 'ucp_avatar_'),
			'login'			=> array('login_', 'captcha_', 'ucp_agreement', 'ucp_auth_', 'ucp_login_', 'ucp_register', 'ucp_resend', 'ucp_reset_'),
			'posting'		=> array('posting_', 'quickreply_', 'drafts.', 'attachment.', 'bbcode.', 'plupload.'),
			'forums'		=> array('forumlist_', 'viewforum_', 'viewtopic_', 'search_', 'display_options.', 'jumpbox.'),
			'account'		=> array('ucp_'),
		);

		foreach ($prefixes as $group => $starts)
		{
			foreach ($starts as $start)
			{
				if (strpos($name, $start) === 0)
				{
					return $group;
				}
			}
		}

		return 'general';
	}

	/**
	 * Original code of a template, or an empty string.
	 *
	 * @param string $name
	 * @return string
	 */
	public function original($name)
	{
		$templates = $this->templates();
		if (!isset($templates[$name]))
		{
			return '';
		}

		$code = @file_get_contents($templates[$name]);

		return $code === false ? '' : str_replace(array("\r\n", "\r"), "\n", $code);
	}

	/**
	 * Template events of the original template missing from a replaced version: the extensions
	 * that use them show nothing there.
	 *
	 * @param string $original
	 * @param string $code
	 * @return array
	 */
	public static function missing_events($original, $code)
	{
		$pattern = '#(?:<!--\s*EVENT|\{%-?\s*EVENT)\s+([a-z][a-z0-9_]*)#';
		preg_match_all($pattern, $original, $expected);
		preg_match_all($pattern, $code, $present);

		return array_values(array_diff(array_unique($expected[1]), $present[1]));
	}

	/**
	 * Parses a template without running it, and looks for the templates it needs.
	 *
	 * @param string $name
	 * @param string $code
	 * @return array|null	Message and line of the error, or null
	 */
	public function check($name, $code)
	{
		try
		{
			$tokens = $this->environment->tokenize(new \Twig\Source($code, $name));

			return $this->missing_template($this->environment->parse($tokens));
		}
		catch (\Twig\Error\Error $e)
		{
			return array($e->getRawMessage(), (int) $e->getTemplateLine());
		}
		catch (\Throwable $e)
		{
			// An empty PHP block, for example, stops phpBB in the middle of the parsing: the last token read tells where
			return array(phpbb_filter_root_path($e->getMessage()), isset($tokens) ? $tokens->look(-1)->getLine() : 1);
		}
	}

	/**
	 * First template that the code needs and that no style has: the page would stop there. Those of the extensions,
	 * which begin with @, and those whose name is only known when the page is shown are not looked for.
	 *
	 * @param \Twig\Node\Node $node
	 * @return array|null	Message and line, or null
	 */
	protected function missing_template(\Twig\Node\Node $node)
	{
		$needed = $this->needed_template($node);

		if ($needed !== null)
		{
			$name = (string) $needed->getAttribute('value');

			if (strpos($name, '@') !== 0 && !isset($this->templates()[$name]) && !glob($this->root_path . 'styles/*/template/' . addcslashes($name, '*?[]{}\\')))
			{
				return array('Unable to find template "' . $name . '".', $needed->getTemplateLine());
			}
		}

		// Twig keeps the code of each embed apart from the rest of the template
		$embeds = $node instanceof \Twig\Node\ModuleNode ? $node->getAttribute('embedded_templates') : array();

		foreach (array_merge(iterator_to_array($node, false), $embeds) as $child)
		{
			$missing = $this->missing_template($child);
			if ($missing !== null)
			{
				return $missing;
			}
		}

		return null;
	}

	/**
	 * Name written in the code of the template that a node needs: include, import, extends (that of an embed too) or use.
	 *
	 * @param \Twig\Node\Node $node
	 * @return \Twig\Node\Expression\ConstantExpression|null
	 */
	protected function needed_template(\Twig\Node\Node $node)
	{
		$child = 'template';

		if ($node instanceof \Twig\Node\ModuleNode)
		{
			$child = 'parent';
		}
		else if ($node instanceof \Twig\Node\ImportNode || $node instanceof \Twig\Node\IncludeNode)
		{
			$child = 'expr';
		}

		if ($node instanceof \Twig\Node\EmbedNode || !$node->hasNode($child) || ($node->hasAttribute('ignore_missing') && $node->getAttribute('ignore_missing')))
		{
			return null;
		}
		$name = $node->getNode($child);

		return $name instanceof \Twig\Node\Expression\ConstantExpression ? $name : null;
	}

	/**
	 * Names of the templates of prosilver that the page has shown so far.
	 *
	 * @return array
	 */
	public function shown()
	{
		$names = array();

		foreach (get_declared_classes() as $class)
		{
			if (strpos($class, '__TwigTemplate_') === 0)
			{
				$template = new \ReflectionClass($class);
				$names[] = $template->newInstanceWithoutConstructor()->getTemplateName();
			}
		}

		return array_values(array_intersect(array_keys($this->templates()), $names));
	}

	/**
	 * Puts a folder of templates of a draft first in the template path, without keeping them compiled.
	 *
	 * @param string $path
	 * @return void
	 */
	public function preview($path)
	{
		$this->prepend($path);
		$this->environment->setCache(new preview_cache($this->environment->getCache(false), $path));
	}

	/**
	 * Puts a folder of replaced templates first in the template path.
	 *
	 * @param string $path
	 * @return void
	 */
	public function prepend($path)
	{
		$path = rtrim(str_replace('\\', '/', (string) realpath($path)), '/');
		if ($path !== '' && !in_array($path, $this->loader->getPaths(), true))
		{
			$this->loader->prependPath($path);
		}
	}

	/**
	 * Files of a folder of prosilver with the given extensions: name from the folder => real path.
	 *
	 * @param string	$kind		Key of the request cache
	 * @param string	$folder		From the board root
	 * @param array		$extensions
	 * @return array
	 */
	protected function scan($kind, $folder, array $extensions)
	{
		if (isset($this->files[$kind]))
		{
			return $this->files[$kind];
		}

		$files = array();
		$root = realpath($this->root_path . $folder);

		if ($root)
		{
			$iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
			foreach ($iterator as $file)
			{
				if ($file->isLink() || !$file->isFile() || !in_array(strtolower($file->getExtension()), $extensions, true))
				{
					continue;
				}

				$name = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
				if (preg_match('#^[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\.[a-z]+$#', $name))
				{
					$files[$name] = $file->getPathname();
				}
			}
		}

		ksort($files, SORT_NATURAL | SORT_FLAG_CASE);

		return $this->files[$kind] = $files;
	}
}
