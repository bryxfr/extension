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
 * at once. The settings of the appearance, the images and the code keep their own resource in the store.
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
	 * Every resource of a theme, the settings first even when they were never saved.
	 *
	 * @param int $theme_id
	 * @return array Key => resource
	 */
	public function resources($theme_id)
	{
		return array_merge(array(self::SETTINGS => store::blank()), $this->store->get_all($theme_id));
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
	 * Images, style sheets, scripts and templates that wait to be published.
	 *
	 * @param array $resources
	 * @return array List of resource and name
	 */
	public function waiting(array $resources)
	{
		$waiting = array();

		foreach ($resources as $key => $resource)
		{
			if ($key === self::SETTINGS || $resource['draft'] === null)
			{
				continue;
			}

			if ($key === self::IMAGES)
			{
				$names = self::changed_images($resource);
			}
			else
			{
				$names = isset(code::KINDS[$key]) ? array_keys($resource['draft']) : array(substr($key, strlen(store::TEMPLATE)));
			}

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
	 * Saves the settings in the draft. Settings equal to the published ones leave no draft.
	 *
	 * @param int		$theme_id
	 * @param array		$submitted
	 * @param string	$version	Version that was changed
	 * @return void
	 * @throws \InvalidArgumentException	When a value is wrong
	 * @throws \RuntimeException			When the settings changed meanwhile
	 */
	public function save_settings($theme_id, array $submitted, $version)
	{
		$resource = $this->store->get($theme_id, self::SETTINGS);
		self::check($version, self::version($resource));

		$settings = catalogue::clean_settings($submitted, true);
		$draft = $settings == self::settings($resource, 'active') ? null : $settings;

		if ($draft !== $resource['draft'])
		{
			$this->store->save($theme_id, self::SETTINGS, array('draft' => $draft) + $resource, $resource['revision']);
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
	 * Gives up every draft the user may change, or a single element of the images and the code.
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

			if ($key === self::IMAGES)
			{
				unset($resource['draft'][$name]);
				if (isset($resource['active'][$name]))
				{
					$resource['draft'][$name] = $resource['active'][$name];
				}

				return array('draft' => self::changed_images($resource) ? $resource['draft'] : null) + $resource;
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

	/**
	 * Images whose draft is not the published one.
	 *
	 * @param array $resource
	 * @return array Names
	 */
	protected static function changed_images(array $resource)
	{
		$active = (array) $resource['active'];
		$draft = (array) $resource['draft'];

		return array_values(array_filter(array_keys($active + $draft), function ($name) use ($active, $draft)
		{
			return !isset($active[$name], $draft[$name]) || $active[$name] != $draft[$name];
		}));
	}
}
