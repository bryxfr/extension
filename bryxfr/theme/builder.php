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
 * What a page needs to show a theme: the compiled style sheet of its appearance (colours, font,
 * sizes and images), its style sheets and scripts with their options, its replaced images and
 * its folder of templates. The build of the theme in use is cached; a preview is built from the
 * drafts on each page.
 */
class builder
{
	/** @var string Cache entry of the build of the theme in use */
	const CACHE = '_bryxfr_theme_build';

	/** @var string Image slot of the page background */
	const BACKGROUND = '@background';

	/** @var string Image slot of the icon of the browser tab */
	const ICON = '@icon';

	/** @var string Image of prosilver holding the logo */
	const LOGO = 'images/site_logo.svg';

	/** @var int Highest logo, in pixels */
	const LOGO_MAX_HEIGHT = 150;

	/** @var string Rule of the size of the logo */
	const LOGO_RULE = '.site_logo { width: %width%px; height: %height%px; background-size: contain; background-position: left center; }' . "\n";

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\event\dispatcher_interface|null */
	protected $dispatcher;

	/** @var files */
	protected $files;

	/** @var planner|null */
	protected $planner;

	/** @var prosilver */
	protected $prosilver;

	/** @var schedule|null */
	protected $schedule;

	/** @var store */
	protected $store;

	/**
	 * Constructor
	 *
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 * @param files									$files
	 * @param prosilver								$prosilver
	 * @param store									$store
	 * @param \phpbb\event\dispatcher_interface		$dispatcher	Null until the cache is purged after an update from 1.0.17
	 * @param schedule								$schedule	Null until the cache is purged after an update from 1.0.20
	 * @param planner								$planner	Null until the cache is purged after an update from 1.0.24
	 */
	public function __construct(\phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, files $files, prosilver $prosilver, store $store, ?\phpbb\event\dispatcher_interface $dispatcher = null, ?schedule $schedule = null, ?planner $planner = null)
	{
		$this->cache = $cache;
		$this->config = $config;
		$this->files = $files;
		$this->prosilver = $prosilver;
		$this->store = $store;
		$this->dispatcher = $dispatcher;
		$this->schedule = $schedule;
		$this->planner = $planner;
	}

	/**
	 * Theme in use: the usual one, or the one that a period puts in its place.
	 *
	 * @return array ID of the theme, period, its end and next change, as schedule::status() gives them
	 */
	public function in_use()
	{
		return $this->schedule ? $this->schedule->status() : array('theme' => (int) $this->config['bryxfr_theme_active'], 'entry' => 0, 'end' => 0, 'next' => 0);
	}

	/**
	 * Build of the theme in use, from the cache until a period starts or ends, or a planned publication is due.
	 *
	 * @return array
	 */
	public function published()
	{
		$build = $this->cache->get(self::CACHE);

		if (!$this->is_current($build))
		{
			$lock = $this->lock();

			// Another page may have made it in the meantime
			$build = $this->cache->get(self::CACHE);

			if (!$this->is_current($build))
			{
				$build = $this->make();
			}

			$lock->release();
		}

		return $build;
	}

	/**
	 * Builds the theme in use again. Called after each publication, each change of the theme in use, of its periods or
	 * of a planned publication.
	 *
	 * @return array
	 */
	public function refresh()
	{
		$lock = $this->lock();
		$build = $this->make();
		$lock->release();

		return $build;
	}

	/**
	 * Builds the theme in use, caches it and deletes the compiled files that no page needs any more.
	 *
	 * @return array
	 */
	protected function make()
	{
		$this->config['bryxfr_theme_active'] = $this->store->usual_theme();
		$planned = $this->planner ? $this->planner->settle() : 0;
		$in_use = $this->in_use();
		$dates = array_filter(array($in_use['next'], $planned));
		$former = $this->cache->get(self::CACHE);

		$build = $this->build($in_use['theme'], false);
		$build['next'] = $dates ? min($dates) : 0;
		$this->cache->put(self::CACHE, $build);

		if (self::is_build($former))
		{
			$this->files->release(self::names($former));
		}
		$this->files->clean_builds(self::names($build));

		return $build;
	}

	/**
	 * Lock of the cached build: a page that read a theme just before its publication does not put it back after it, and
	 * the pages of the same moment make it once. It has a file of its own, as the cache already locks the one of its
	 * entry to write it.
	 *
	 * @return \phpbb\lock\flock To release once the build is in the cache
	 */
	protected function lock()
	{
		$lock = new \phpbb\lock\flock($this->cache->cache_dir . 'data' . self::CACHE);

		// The dummy cache of phpBB has no folder
		if ($this->cache->cache_dir !== '')
		{
			$lock->acquire();
		}

		return $lock;
	}

	/**
	 * Whether a value from the cache is a build that can still be shown.
	 *
	 * @param mixed $build
	 * @return bool
	 */
	protected function is_current($build)
	{
		return self::is_build($build) && (empty($build['next']) || $build['next'] > time()) && $this->exists($build);
	}

	/**
	 * Whether a value from the cache is a build as this version makes them.
	 *
	 * @param mixed $build
	 * @return bool
	 */
	protected static function is_build($build)
	{
		return is_array($build) && isset($build['colours'], $build['backgrounds'], $build['stylesheets'], $build['scripts'], $build['images'], $build['templates']);
	}

	/**
	 * Deletes what the previews of the drafts left, except the last ones.
	 *
	 * @return void
	 */
	public function clean_previews()
	{
		$this->files->clean_builds(self::names($this->published()));
	}

	/**
	 * Compiled files and folder of templates of a build.
	 *
	 * @param array $build
	 * @return array
	 */
	protected static function names(array $build)
	{
		return array_merge(
			array($build['colours'], $build['backgrounds'], $build['templates']),
			array_column($build['stylesheets'], 'file'),
			array_column($build['scripts'], 'file')
		);
	}

	/**
	 * Build of a theme, published or with its drafts.
	 *
	 * @param int	$theme_id
	 * @param bool	$drafts
	 * @return array
	 */
	public function build($theme_id, $drafts)
	{
		$resources = $theme_id ? $this->store->get_all($theme_id) : array();
		$pick = function ($key) use ($resources, $drafts)
		{
			if (!isset($resources[$key]))
			{
				return null;
			}

			return ($drafts && $resources[$key]['draft'] !== null) ? $resources[$key]['draft'] : $resources[$key]['active'];
		};

		$settings = catalogue::clean_settings((array) $pick('settings'));
		$images = (array) $pick('images');
		$build = array(
			'colours'		=> $this->look_file($this->settings_css($settings)),
			'backgrounds'	=> $this->look_file($this->images_css($images)),
			'stylesheets'	=> array(),
			'scripts'		=> array(),
			'icon'			=> isset($images[self::ICON]) ? $images[self::ICON] : array(),
			'images'		=> array(),
			'templates'		=> '',
		);

		foreach ($images as $name => $image)
		{
			if ($name[0] !== '@')
			{
				$build['images'][$name] = $image;
			}
		}

		foreach (code::KINDS as $kind => $extension)
		{
			foreach ($this->code_files(isset($resources[$kind]) ? $resources[$kind] : store::blank(), $drafts) as $name => $file)
			{
				if (trim($file['code']) === '' || !empty($file['options']['disabled']))
				{
					continue;
				}

				$content = $extension === 'js' ? $file['code'] . "\n;" : $file['code'];
				$built = $this->files->write_build($extension, $content, $extension);
				if ($built !== '')
				{
					$build[$kind][] = array('name' => $name, 'file' => $built, 'options' => $file['options']);
				}
			}
		}

		$templates = array();
		foreach (array_filter(array_keys($resources), array('bryxfr\theme\drafts', 'is_template')) as $key)
		{
			$name = substr($key, strlen(store::TEMPLATE));
			$code = $resources[$key]['active'];
			$draft = $resources[$key]['draft'];

			// A draft with an error stays out of the preview: no page would show
			if ($drafts && $draft !== null && ($draft === '' || $this->prosilver->check($name, $draft) === null))
			{
				$code = $draft;
			}

			if (is_string($code) && $code !== '')
			{
				$templates[$name] = $code;
			}
		}
		$build['templates'] = $this->files->write_templates(array_intersect_key($templates, $this->prosilver->templates()));

		return $build;
	}

	/**
	 * Style sheets or scripts of a resource, published or with their drafts, by name.
	 *
	 * @param array	$resource
	 * @param bool	$drafts
	 * @return array Name => code and options
	 */
	public function code_files(array $resource, $drafts)
	{
		$active = (array) $resource['active'];
		$names = array_keys($active);

		if ($drafts)
		{
			$names = array_unique(array_merge($names, array_keys((array) $resource['draft'])));
		}
		sort($names, SORT_STRING);

		$files = array();
		foreach ($names as $name)
		{
			// A file to delete is null in the draft
			$draft = $drafts && array_key_exists($name, (array) $resource['draft']);
			$code = $draft ? $resource['draft'][$name] : $active[$name];
			$options = $draft ? (isset($resource['draft_options'][$name]) ? $resource['draft_options'][$name] : null) : (isset($resource['active_options'][$name]) ? $resource['active_options'][$name] : null);

			if (is_string($code))
			{
				$files[$name] = array('code' => $code, 'options' => code::stored_options($options, $name));
			}
		}

		return $files;
	}

	/**
	 * Rules of the colours, the font, the sizes and the shapes. The colours are custom properties
	 * --bryxfr-theme-{name}, read by the rules, by the style sheets of the theme and by the other
	 * extensions: giving them another value is enough to change a colour everywhere.
	 *
	 * @param array $settings
	 * @return string
	 */
	public function settings_css(array $settings)
	{
		$settings = catalogue::complete($settings);
		$variables = $rules = array();
		$added = catalogue::rules();

		foreach (catalogue::colours() as $key => $field)
		{
			if (!isset($settings[$key]))
			{
				continue;
			}

			$variable = catalogue::variable($key);
			$variables[] = $variable . ': ' . $settings[$key] . ';';
			$rules[] = $field[2] . ' { ' . $field[3] . ': var(' . $variable . ');' . (isset($field[4]) ? ' background-image: none;' : '') . ' }';
			$rules = array_merge($rules, isset($added[$key]) ? $added[$key] : array());
		}

		if (isset($settings['font']))
		{
			$rules[] = catalogue::font_selectors() . ' { font-family: ' . catalogue::fonts()[$settings['font']] . '; }';
		}

		foreach (catalogue::measures() as $key => $field)
		{
			if (isset($settings[$key]))
			{
				$rules[] = sprintf($field[5], (int) $settings[$key]);
			}
		}

		$css = $variables ? ":root {\n\t" . implode("\n\t", $variables) . "\n}\n" : '';
		$css .= $rules ? implode("\n", array_unique($rules)) . "\n" : '';

		if (!$this->dispatcher)
		{
			return $css;
		}

		/**
		 * Event to add rules to the colours, the font, the sizes and the shapes of a theme, before the style sheet is written
		 *
		 * @event bryxfr.theme.settings_css
		 * @var	array	settings	Colours (#rrggbb) with the automatic ones, font, sizes and shapes of the theme, by key of the catalogue
		 * @var	string	css			Rules of the theme
		 * @since 1.0.18
		 */
		$vars = array('settings', 'css');
		extract($this->dispatcher->trigger_event('bryxfr.theme.settings_css', compact($vars)));

		return $css;
	}

	/**
	 * Rules of the replaced images: each background image of the style sheets of prosilver is
	 * replaced in its own rule and its own @media conditions; then the size of the logo.
	 *
	 * @param array $images
	 * @return string
	 */
	public function images_css(array $images)
	{
		$css = '';

		foreach (array_intersect_key($this->image_rules(), $images) as $name => $rules)
		{
			// The style sheet has the same folder as the files sent to the board
			$url = isset($images[$name]['file']) ? $images[$name]['file'] : $this->image_url($images[$name]);
			$css .= str_replace('%url%', self::css_url($url), $rules);
		}

		if (isset($images[self::LOGO]['width'], $images[self::LOGO]['height']))
		{
			$logo = $images[self::LOGO];
			$height = min((int) $logo['height'], self::LOGO_MAX_HEIGHT);
			$width = (int) round($logo['width'] * $height / max(1, $logo['height']));
			$css .= str_replace(array('%width%', '%height%'), array($width, $height), self::LOGO_RULE);
		}

		return $css;
	}

	/**
	 * Rules that show each image, with %url% in the place of its address.
	 *
	 * @return array Name => CSS
	 */
	public function image_rules()
	{
		$rules = array(
			self::BACKGROUND	=> 'html, body { background-image: url("%url%"); background-size: cover; background-position: center; background-attachment: fixed; }' . "\n",
		);

		foreach ($this->prosilver->all_image_rules() as $rule)
		{
			$css = implode('', array_map(function ($prelude)
			{
				return $prelude . ' { ';
			}, $rule['media']));
			$css .= $rule['selector'] . ' { background-image: url("%url%"); }' . str_repeat(' }', count($rule['media'])) . "\n";

			$rules[$rule['image']] = (isset($rules[$rule['image']]) ? $rules[$rule['image']] : '') . $css;
		}

		return $rules;
	}

	/**
	 * Images that a theme can replace: name => path of the original, or an empty path for those that
	 * prosilver does not have.
	 *
	 * @return array
	 */
	public function images()
	{
		return array(self::BACKGROUND => '', self::ICON => '') + $this->prosilver->images();
	}

	/**
	 * Largest side of an image, in pixels.
	 *
	 * @param string $name
	 * @return int
	 */
	public static function image_max_side($name)
	{
		return $name === self::ICON ? files::ICON_MAX_SIDE : files::IMAGE_MAX_SIDE;
	}

	/**
	 * Address of an image: a file sent to the board, or an https address saved before version 1.0.6.
	 *
	 * @param array|string $image Already an address in the builds cached before version 1.0.30
	 * @return string
	 */
	public function image_url($image)
	{
		if (is_string($image))
		{
			return $image;
		}

		return isset($image['file']) ? $this->files->url($image['file']) : (isset($image['url']) ? $image['url'] : '');
	}

	/**
	 * Replaces the address of the replaced images in the img tags of a rendered template,
	 * without touching posts or links.
	 *
	 * @param string	$output
	 * @param array		$references	Original address => new address
	 * @return string
	 */
	public static function replace_img($output, array $references)
	{
		return preg_replace_callback('#<img\b[^>]*>#i', function ($tag) use ($references)
		{
			return preg_replace_callback('#(\s+src\s*=\s*)(["\'])([^"\']*)\2#i', function ($attribute) use ($references)
			{
				$source = preg_replace('#[?\#].*$#', '', html_entity_decode($attribute[3], ENT_QUOTES, 'UTF-8'));

				return isset($references[$source]) ? $attribute[1] . $attribute[2] . str_replace("'", '&#039;', utf8_htmlspecialchars($references[$source])) . $attribute[2] : $attribute[0];
			}, $tag[0]);
		}, $output);
	}

	/**
	 * Compiled style sheet of a part of the appearance.
	 *
	 * @param string $css
	 * @return string Name of the file, or an empty string without rules
	 */
	protected function look_file($css)
	{
		return $css !== '' ? $this->files->write_build('look', $css, 'css') : '';
	}

	/**
	 * Whether the compiled files of a cached build are still there.
	 *
	 * @param array $build
	 * @return bool
	 */
	protected function exists(array $build)
	{
		$files = array_merge(array($build['colours'], $build['backgrounds']), array_column($build['stylesheets'], 'file'), array_column($build['scripts'], 'file'));

		foreach (array_filter($files) as $file)
		{
			if (!is_file($this->files->path($file)))
			{
				return false;
			}
		}

		return $build['templates'] === '' || $this->files->templates_path($build['templates']) !== null;
	}

	/**
	 * Address escaped for a CSS string.
	 *
	 * @param string $url
	 * @return string
	 */
	protected static function css_url($url)
	{
		return str_replace(array('\\', '"', "\n", "\r"), array('\\\\', '\\"', '', ''), $url);
	}
}
