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
 * The drafts of a theme seen as one: what waits to be published, publication or withdrawal of everything
 * at once. The settings of the appearance, the images and the code keep their own resource in the store; the
 * first two are the look of the theme, saved together by the workshop.
 */
class drafts
{
	/** @var string Resource of the colours, the font, the sizes and the shapes */
	const SETTINGS = 'settings';

	/** @var string Resource of the images */
	const IMAGES = 'images';

	/** @var prosilver */
	protected $prosilver;

	/** @var store */
	protected $store;

	/**
	 * Constructor
	 *
	 * @param prosilver	$prosilver
	 * @param store		$store
	 */
	public function __construct(prosilver $prosilver, store $store)
	{
		$this->prosilver = $prosilver;
		$this->store = $store;
	}

	/**
	 * Every resource of a theme, the settings and the images first even when they were never saved.
	 *
	 * @param int $theme_id
	 * @return array Key => resource
	 */
	public function resources($theme_id)
	{
		return array_merge(array(self::SETTINGS => store::blank(), self::IMAGES => store::blank()), $this->store->get_all($theme_id));
	}

	/**
	 * Settings of a resource, with their automatic colours recognised.
	 *
	 * @param array		$resource
	 * @param string	$state	draft, which falls back on the published version, or active
	 * @return array
	 */
	public static function settings(array $resource, $state)
	{
		$settings = $resource[$state] !== null ? $resource[$state] : $resource['active'];

		return catalogue::linked(catalogue::clean_settings((array) $settings));
	}

	/**
	 * Images of a resource.
	 *
	 * @param array		$resource
	 * @param string	$state	draft, which falls back on the published version, or active
	 * @return array Name => image
	 */
	public static function images(array $resource, $state)
	{
		return (array) ($resource[$state] !== null ? $resource[$state] : $resource['active']);
	}

	/**
	 * Name of an image in the exchanges with the workshop: its file, or the address of those saved before
	 * version 1.0.6.
	 *
	 * @param array $image
	 * @return string
	 */
	public static function reference(array $image)
	{
		return isset($image['file']) ? $image['file'] : (isset($image['url']) ? $image['url'] : '');
	}

	/**
	 * Mark of the state of a resource. It changes with each version, also when a resource deleted meanwhile
	 * starts again from the first revision.
	 *
	 * @param array $resource
	 * @return string
	 */
	public static function version(array $resource)
	{
		return $resource['revision'] . '-' . hash('sha256', json_encode(array($resource['active'], $resource['draft'])));
	}

	/**
	 * Mark of the state of the look of a theme: settings and images.
	 *
	 * @param array $resources
	 * @return string
	 */
	public static function look_version(array $resources)
	{
		return self::version($resources[self::SETTINGS]) . '.' . self::version($resources[self::IMAGES]);
	}

	/**
	 * Mark of the state of a whole theme.
	 *
	 * @param array $resources
	 * @return string
	 */
	public static function stamp(array $resources)
	{
		ksort($resources);

		return hash('sha256', json_encode(array_map(array(__CLASS__, 'version'), $resources)));
	}

	/**
	 * Style sheets, scripts and templates that wait to be published.
	 *
	 * @param array $resources
	 * @return array List of resource and name
	 */
	public function waiting(array $resources)
	{
		$waiting = array();

		foreach ($resources as $key => $resource)
		{
			if (!self::is_code($key) || $resource['draft'] === null)
			{
				continue;
			}

			$names = isset(code::KINDS[$key]) ? array_keys($resource['draft']) : array(substr($key, strlen(store::TEMPLATE)));
			foreach ($names as $name)
			{
				$waiting[] = array('resource' => $key, 'name' => (string) $name);
			}
		}

		return $waiting;
	}

	/**
	 * Whether a resource is code, which only the founders may change.
	 *
	 * @param string $key
	 * @return bool
	 */
	public static function is_code($key)
	{
		return isset(code::KINDS[$key]) || strpos($key, store::TEMPLATE) === 0;
	}

	/**
	 * Saves the look of a theme in its draft. What is equal to the published version leaves no draft.
	 *
	 * @param int		$theme_id
	 * @param array		$settings
	 * @param array		$images		Name => image, already checked
	 * @param string	$version	Version that was changed
	 * @return void
	 * @throws \InvalidArgumentException	When a setting is wrong
	 * @throws \RuntimeException			When the look changed meanwhile
	 */
	public function save_look($theme_id, array $settings, array $images, $version)
	{
		$resources = $this->resources($theme_id);
		self::check($version, self::look_version($resources));

		$look = array(
			self::SETTINGS	=> array(catalogue::clean_settings($settings, true), self::settings($resources[self::SETTINGS], 'active')),
			self::IMAGES	=> array($images, self::images($resources[self::IMAGES], 'active')),
		);
		$changed = array();

		foreach ($look as $key => $states)
		{
			list($draft, $active) = $states;
			$draft = $draft == $active ? null : $draft;

			if ($draft !== $resources[$key]['draft'])
			{
				$changed[$key] = array('draft' => $draft) + $resources[$key];
			}
		}

		if ($changed)
		{
			$this->store->save_many($theme_id, $changed);
		}
	}

	/**
	 * Publishes every draft the user may publish, or none when one of them has an error.
	 *
	 * @param int		$theme_id
	 * @param string	$stamp		State of the theme that was shown
	 * @param bool		$with_code	Whether the user may publish code
	 * @return void
	 * @throws \InvalidArgumentException	When there is no draft
	 * @throws \RuntimeException			When the theme changed meanwhile
	 * @throws \phpbb\exception\runtime_exception	When a template has an error
	 */
	public function publish($theme_id, $stamp, $with_code)
	{
		$this->change($theme_id, $stamp, $with_code, function ($key, array $resource)
		{
			if (isset(code::KINDS[$key]))
			{
				return self::publish_files($resource);
			}

			if (self::is_code($key))
			{
				$this->check_template(substr($key, strlen(store::TEMPLATE)), $resource['draft']);
				$resource['modified'] = array('time' => time());
			}

			$resource['active'] = $resource['draft'] ?: null;
			$resource['draft'] = null;

			return $resource;
		});
	}

	/**
	 * Gives up every draft the user may change, or a single style sheet, script or template.
	 *
	 * @param int		$theme_id
	 * @param string	$stamp		State of the theme that was shown
	 * @param bool		$with_code	Whether the user may change code
	 * @param string	$only		Resource of the element, or an empty string for everything
	 * @param string	$name		Name of the element
	 * @return void
	 * @throws \InvalidArgumentException	When there is no draft
	 * @throws \RuntimeException			When the theme changed meanwhile
	 */
	public function discard($theme_id, $stamp, $with_code, $only = '', $name = '')
	{
		$this->change($theme_id, $stamp, $with_code, function ($key, array $resource) use ($only, $name)
		{
			if ($only === '')
			{
				$resource['draft'] = null;
				$resource['draft_options'] = array();

				return $resource;
			}

			if ($key !== $only)
			{
				return null;
			}

			if (isset(code::KINDS[$key]))
			{
				unset($resource['draft'][$name], $resource['draft_options'][$name]);
				if (!isset($resource['active'][$name]))
				{
					unset($resource['modified'][$name]);
				}

				return array('draft' => $resource['draft'] ?: null) + $resource;
			}

			return array('draft' => null) + $resource;
		});
	}

	/**
	 * Changes the resources that have a draft, all together.
	 *
	 * @param int		$theme_id
	 * @param string	$stamp
	 * @param bool		$with_code
	 * @param callable	$change		Takes the key and the resource, returns the new resource or null to leave it
	 * @return void
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function change($theme_id, $stamp, $with_code, callable $change)
	{
		$resources = $this->resources($theme_id);
		self::check($stamp, self::stamp($resources));
		$changed = array();

		foreach ($resources as $key => $resource)
		{
			if ($resource['draft'] === null || (!$with_code && self::is_code($key)))
			{
				continue;
			}

			$changed[$key] = $change($key, $resource);
		}

		$changed = array_filter($changed);
		if (!$changed)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NO_DRAFT');
		}

		$this->store->save_many($theme_id, $changed);
	}

	/**
	 * Refuses a change made from another version than the present one.
	 *
	 * @param string $given
	 * @param string $present
	 * @return void
	 * @throws \RuntimeException
	 */
	protected static function check($given, $present)
	{
		if ($given !== $present)
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}
	}

	/**
	 * Analyses a template before its publication.
	 *
	 * @param string $name
	 * @param string $code
	 * @return void
	 * @throws \phpbb\exception\runtime_exception
	 */
	protected function check_template($name, $code)
	{
		$error = $this->prosilver->check($name, $code);

		if ($error !== null)
		{
			throw new \phpbb\exception\runtime_exception('ACP_BRYXFR_THEME_WORKSHOP_TEMPLATE', array($name, $error[0], $error[1]));
		}
	}

	/**
	 * Style sheets or scripts with their drafts published.
	 *
	 * @param array $resource
	 * @return array
	 */
	protected static function publish_files(array $resource)
	{
		foreach ($resource['draft'] as $name => $code)
		{
			$resource['active'][$name] = $code;
			$resource['active_options'][$name] = isset($resource['draft_options'][$name]) ? $resource['draft_options'][$name] : code::defaults($name);
			$resource['modified'][$name] = time();
		}

		$resource['draft'] = null;
		$resource['draft_options'] = array();

		return $resource;
	}
}
