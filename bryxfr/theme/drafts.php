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
	 * @return array List of resource, name and change: added, changed, removed or, for a template, original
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

			if (self::is_template($key))
			{
				$waiting[] = array(
					'resource'	=> $key,
					'name'		=> substr($key, strlen(store::TEMPLATE)),
					'change'	=> $resource['draft'] === '' ? 'original' : 'changed',
				);
				continue;
			}

			foreach ($resource['draft'] as $name => $code)
			{
				$waiting[] = array(
					'resource'	=> $key,
					'name'		=> (string) $name,
					'change'	=> $code === null ? 'removed' : (isset($resource['active'][$name]) ? 'changed' : 'added'),
				);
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
		return isset(code::KINDS[$key]) || self::is_template($key);
	}

	/**
	 * Whether a resource is a template.
	 *
	 * @param string $key
	 * @return bool
	 */
	public static function is_template($key)
	{
		return strpos($key, store::TEMPLATE) === 0;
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
	 * What the publication of the drafts would change, checked: nothing is published when a template has an error.
	 *
	 * @param int		$theme_id
	 * @param string	$stamp		State of the theme that was shown
	 * @param bool		$with_code	Whether the user may publish code
	 * @return array Key => changes, as delta() gives them
	 * @throws \InvalidArgumentException	When there is no draft
	 * @throws \RuntimeException			When the theme changed meanwhile
	 * @throws \phpbb\exception\runtime_exception	When a template has an error
	 */
	public function pending($theme_id, $stamp, $with_code)
	{
		$resources = $this->resources($theme_id);
		self::check($stamp, self::stamp($resources));
		$changes = array();

		foreach ($resources as $key => $resource)
		{
			if ($resource['draft'] === null || (!$with_code && self::is_code($key)))
			{
				continue;
			}

			$changes[$key] = self::delta($key, $resource);
			if (self::is_template($key))
			{
				$this->check_template($key, $resource['draft']);
			}
		}

		if (!$changes)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NO_DRAFT');
		}

		return $changes;
	}

	/**
	 * Publishes changes, on top of what is published now. A template with an error, for example because phpBB was
	 * updated since the changes were planned, waits in its draft instead.
	 *
	 * @param int	$theme_id
	 * @param array	$changes	Key => changes, as pending() gives them
	 * @return void
	 * @throws \RuntimeException When someone saves the theme at the same time
	 */
	public function publish($theme_id, array $changes)
	{
		$resources = $this->resources($theme_id);
		$published = array();

		foreach ($changes as $key => $change)
		{
			$resource = isset($resources[$key]) ? $resources[$key] : store::blank();

			if (self::is_template($key) && $this->template_error($key, $change['active']) !== null)
			{
				$published[$key] = array('draft' => $resource['draft'] !== null ? $resource['draft'] : $change['active']) + $resource;
				continue;
			}

			$published[$key] = self::moved($key, $resource, self::merged($key, $resource, $change));
		}

		$this->store->save_many($theme_id, $published);
	}

	/**
	 * Publishes a former version of the theme in place of the present one. The drafts stay, with their own changes.
	 *
	 * @param int		$theme_id
	 * @param string	$stamp		State of the theme that was shown
	 * @param bool		$with_code	Whether the user may change code
	 * @param array		$version	Key => resource, as versions::content() gives them
	 * @return void
	 * @throws \InvalidArgumentException	When nothing would change
	 * @throws \RuntimeException			When the theme changed meanwhile
	 * @throws \phpbb\exception\runtime_exception	When a template has an error
	 */
	public function restore($theme_id, $stamp, $with_code, array $version)
	{
		$resources = $this->resources($theme_id);
		self::check($stamp, self::stamp($resources));
		$restored = array();

		foreach ($resources + $version as $key => $resource)
		{
			$resource = isset($resources[$key]) ? $resources[$key] : store::blank();
			$published = array_intersect_key(isset($version[$key]) ? $version[$key] : store::blank(), array('active' => 0, 'active_options' => 0));

			if ((!$with_code && self::is_code($key)) || !versions::changes(array($key => $resource), array($key => $published + store::blank())))
			{
				continue;
			}

			if (self::is_template($key) && $published['active'] !== null)
			{
				$this->check_template($key, $published['active']);
			}

			$restored[$key] = self::moved($key, $resource, $published);
		}

		if (!$restored)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_VERSION_SAME');
		}

		$this->store->save_many($theme_id, $restored);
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
		$resources = $this->resources($theme_id);
		self::check($stamp, self::stamp($resources));
		$changed = array();

		foreach ($resources as $key => $resource)
		{
			if ($resource['draft'] === null || (!$with_code && self::is_code($key)) || ($only !== '' && $key !== $only))
			{
				continue;
			}

			if ($only !== '' && isset(code::KINDS[$key]))
			{
				unset($resource['draft'][$name], $resource['draft_options'][$name]);
				if (!isset($resource['active'][$name]))
				{
					unset($resource['modified'][$name]);
				}

				$changed[$key] = array('draft' => $resource['draft'] ?: null) + $resource;
				continue;
			}

			$changed[$key] = array('draft' => null, 'draft_options' => array()) + $resource;
		}

		if (!$changed)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NO_DRAFT');
		}

		$this->store->save_many($theme_id, $changed);
	}

	/**
	 * What the draft of a resource changes in its published version.
	 *
	 * @param string	$key
	 * @param array		$resource
	 * @return array active: code of a template, or name => new value, null for what goes; active_options: of the files
	 */
	protected static function delta($key, array $resource)
	{
		$changes = array('active' => $resource['draft'], 'active_options' => array());

		if (isset(code::KINDS[$key]))
		{
			foreach (array_keys(array_filter($resource['draft'], 'is_string')) as $name)
			{
				$changes['active_options'][$name] = isset($resource['draft_options'][$name]) ? $resource['draft_options'][$name] : code::defaults($name);
			}
		}
		else if (!self::is_code($key))
		{
			$draft = self::look($key, $resource, 'draft');
			$active = self::look($key, $resource, 'active');

			$changes['active'] = array_filter($draft, function ($value, $name) use ($active)
			{
				return !isset($active[$name]) || $active[$name] != $value;
			}, ARRAY_FILTER_USE_BOTH) + array_fill_keys(array_keys(array_diff_key($active, $draft)), null);
		}

		return $changes;
	}

	/**
	 * Published version of a resource with changes made to it.
	 *
	 * @param string	$key
	 * @param array		$resource
	 * @param array		$changes	As delta() gives them
	 * @return array active and active_options
	 */
	protected static function merged($key, array $resource, array $changes)
	{
		if (self::is_template($key))
		{
			return array('active' => $changes['active'] ?: null, 'active_options' => array());
		}

		$active = self::is_code($key) ? (array) $resource['active'] : self::look($key, $resource, 'active');
		$merged = array_filter($changes['active'] + $active, function ($value)
		{
			return $value !== null;
		});

		return array(
			'active'			=> $merged ?: null,
			'active_options'	=> array_intersect_key($changes['active_options'] + $resource['active_options'], $merged),
		);
	}

	/**
	 * Resource with another published version. Its draft keeps its own changes, and goes when none is left.
	 *
	 * @param string	$key
	 * @param array		$resource
	 * @param array		$published	active and active_options
	 * @return array
	 */
	protected static function moved($key, array $resource, array $published)
	{
		$moved = $published + $resource;

		if (self::is_template($key))
		{
			$moved['modified'] = array('time' => time());
			$moved['draft'] = ($resource['draft'] ?: null) === $published['active'] ? null : $resource['draft'];

			return $moved;
		}

		if (isset(code::KINDS[$key]))
		{
			return self::moved_files($resource, $moved);
		}

		if ($resource['draft'] !== null)
		{
			$draft = (array) self::merged($key, $published + store::blank(), self::delta($key, $resource))['active'];
			$moved['draft'] = $draft == self::look($key, $moved, 'active') ? null : $draft;
		}

		return $moved;
	}

	/**
	 * Style sheets or scripts with another published version: time of the files that change, and drafts that still
	 * differ from their file.
	 *
	 * @param array $resource
	 * @param array $moved
	 * @return array
	 */
	protected static function moved_files(array $resource, array $moved)
	{
		$kept = array();

		foreach ((array) $resource['draft'] as $name => $code)
		{
			// A file to delete, gone or not
			if ($code === null)
			{
				if (isset($moved['active'][$name]))
				{
					$kept[$name] = null;
				}
				continue;
			}

			$options = array($resource['draft_options'], $moved['active_options']);
			foreach ($options as $i => $list)
			{
				$options[$i] = code::stored_options(isset($list[$name]) ? $list[$name] : null, $name);
			}

			if (!isset($moved['active'][$name]) || $moved['active'][$name] !== $code || $options[0] != $options[1])
			{
				$kept[$name] = $code;
			}
		}

		$moved['draft'] = $kept ?: null;
		$moved['draft_options'] = array_intersect_key($resource['draft_options'], $kept);

		$changed = versions::changes(array('files' => $resource), array('files' => $moved));
		$moved['modified'] = array_intersect_key(
			array_fill_keys($changed ? $changed['files'] : array(), time()) + $resource['modified'],
			(array) $moved['active'] + $kept
		);

		return $moved;
	}

	/**
	 * Settings or images of a resource.
	 *
	 * @param string	$key
	 * @param array		$resource
	 * @param string	$state
	 * @return array
	 */
	protected static function look($key, array $resource, $state)
	{
		return $key === self::SETTINGS ? self::settings($resource, $state) : self::images($resource, $state);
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
	 * @param string $key
	 * @param string $code
	 * @return void
	 * @throws \phpbb\exception\runtime_exception
	 */
	protected function check_template($key, $code)
	{
		$error = $this->template_error($key, $code);

		if ($error !== null)
		{
			throw new \phpbb\exception\runtime_exception('ACP_BRYXFR_THEME_WORKSHOP_TEMPLATE', array(substr($key, strlen(store::TEMPLATE)), $error[0], $error[1]));
		}
	}

	/**
	 * Error of a template.
	 *
	 * @param string $key
	 * @param string $code
	 * @return array|null Message and line, or null
	 */
	protected function template_error($key, $code)
	{
		return $this->prosilver->check(substr($key, strlen(store::TEMPLATE)), $code);
	}
}
