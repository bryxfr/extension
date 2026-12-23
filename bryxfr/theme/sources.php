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
 * Style sheets, scripts and templates of a theme, as the workshop shows and edits them. Every change goes to the
 * draft, the deletion of a published file included: nothing moves on the board before the publication. An element
 * is a resource of the store and a name; a template has a resource of its own.
 */
class sources
{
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
	 * State of all the files and of the replaced templates of a theme.
	 *
	 * @param array $resources Key => resource
	 * @return array Kind => list of elements
	 */
	public function overview(array $resources)
	{
		$overview = array_fill_keys(array_keys(code::KINDS), array()) + array('templates' => array());

		foreach (array_keys(code::KINDS) as $kind)
		{
			$names = isset($resources[$kind]) ? array_keys((array) $resources[$kind]['active'] + (array) $resources[$kind]['draft']) : array();
			sort($names, SORT_STRING);

			foreach ($names as $name)
			{
				$overview[$kind][] = self::file_state($resources[$kind], $kind, (string) $name);
			}
		}

		foreach ($resources as $key => $resource)
		{
			if (drafts::is_template($key) && isset($this->prosilver->templates()[self::template($key)]))
			{
				$overview['templates'][] = $this->template_state($resource, $key);
			}
		}

		return $overview;
	}

	/**
	 * Code of an element, as the workshop opens it: the draft, the published version or the template of prosilver.
	 *
	 * @param int		$theme_id
	 * @param string	$key
	 * @param string	$name
	 * @return array code, options of a file, and version to give back with a change
	 * @throws \InvalidArgumentException When there is no such file
	 */
	public function read($theme_id, $key, $name)
	{
		$resource = $this->resource($theme_id, $key, $name);
		$version = self::version($resource, $key, $name);

		if (drafts::is_template($key))
		{
			return array(
				'code'		=> ($resource['draft'] !== null ? $resource['draft'] : $resource['active']) ?: $this->prosilver->original($name),
				'options'	=> null,
				'version'	=> $version,
			);
		}

		// A file to delete shows what is still published
		$state = isset($resource['draft'][$name]) ? 'draft' : 'active';

		return array(
			'code'		=> $resource[$state][$name],
			'options'	=> self::options($resource, $state, $name),
			'version'	=> $version,
		);
	}

	/**
	 * Saves the code of an element in the draft. What is equal to the published version leaves no draft.
	 *
	 * @param int		$theme_id
	 * @param string	$key
	 * @param string	$name
	 * @param string	$version	Version that was changed
	 * @param string	$code
	 * @param array		$options	Title, roles, pages and disabled, for a file
	 * @return string New version
	 * @throws \InvalidArgumentException	When the code or an option is wrong
	 * @throws \RuntimeException			When the element changed meanwhile
	 */
	public function write($theme_id, $key, $name, $version, $code, array $options)
	{
		$resource = $this->resource($theme_id, $key, $name, $version);

		if (drafts::is_template($key))
		{
			$code = code::clean_template($code);

			return $this->save_template($theme_id, $key, $resource, $code === code::clean_template($this->prosilver->original($name)) ? '' : $code);
		}

		$code = code::clean($code);
		$options = code::options($options['title'], $options['roles'], $options['pages'], $options['disabled']);
		unset($resource['draft'][$name], $resource['draft_options'][$name]);

		if (!isset($resource['active'][$name]) || $resource['active'][$name] !== $code || self::options($resource, 'active', $name) != $options)
		{
			$resource['draft'][$name] = $code;
			$resource['draft_options'][$name] = $options;
		}

		return $this->save_file($theme_id, $key, $resource, $name);
	}

	/**
	 * Creates an empty file in the draft.
	 *
	 * @param int		$theme_id
	 * @param string	$kind
	 * @param string	$name	With or without its extension
	 * @return string Name of the file
	 * @throws \InvalidArgumentException When the name cannot be used
	 */
	public function create($theme_id, $kind, $name)
	{
		$name = strtolower(trim($name));
		if (isset(code::KINDS[$kind]) && strpos($name, '.') === false)
		{
			$name .= '.' . code::KINDS[$kind];
		}

		if (!code::is_name($kind, $name))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILE_NAME_INVALID');
		}

		$resource = $this->store->get($theme_id, $kind);
		$names = (array) $resource['active'] + (array) $resource['draft'];

		if (array_key_exists($name, $names))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILE_EXISTS');
		}

		if (count($names) >= code::FILES_MAX)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILES_LIMIT');
		}

		$resource['draft'][$name] = '';
		$resource['draft_options'][$name] = code::defaults($name);
		$this->save_file($theme_id, $kind, $resource, $name);

		return $name;
	}

	/**
	 * Takes an element out of the theme: a file is deleted, a template goes back to the one of prosilver. What is
	 * published stays until the next publication.
	 *
	 * @param int		$theme_id
	 * @param string	$key
	 * @param string	$name
	 * @param string	$version	Version that was shown
	 * @return void
	 * @throws \InvalidArgumentException	When there is no such file
	 * @throws \RuntimeException			When the element changed meanwhile
	 */
	public function remove($theme_id, $key, $name, $version)
	{
		$resource = $this->resource($theme_id, $key, $name, $version);

		if (drafts::is_template($key))
		{
			$this->save_template($theme_id, $key, $resource, '');

			return;
		}

		unset($resource['draft'][$name], $resource['draft_options'][$name]);
		if (isset($resource['active'][$name]))
		{
			$resource['draft'][$name] = null;
		}

		$this->save_file($theme_id, $key, $resource, $name);
	}

	/**
	 * Resource of an element that exists.
	 *
	 * @param int			$theme_id
	 * @param string		$key
	 * @param string		$name
	 * @param string|null	$version	Version the user has, or null to take the present one
	 * @return array
	 * @throws \InvalidArgumentException	When there is no such element
	 * @throws \RuntimeException			When it changed meanwhile
	 */
	protected function resource($theme_id, $key, $name, $version = null)
	{
		$is_template = drafts::is_template($key) && self::template($key) === $name && isset($this->prosilver->templates()[$name]);

		if (!$is_template && !isset(code::KINDS[$key]))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILE_NOT_FOUND');
		}

		$resource = $this->store->get($theme_id, $key);

		if ($version !== null && $version !== self::version($resource, $key, $name))
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}

		if (!$is_template && !isset($resource['active'][$name]) && !isset($resource['draft'][$name]))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILE_NOT_FOUND');
		}

		return $resource;
	}

	/**
	 * Saves a template. An empty draft puts the one of prosilver back when it is published.
	 *
	 * @param int		$theme_id
	 * @param string	$key
	 * @param array		$resource
	 * @param string	$code
	 * @return string New version
	 * @throws \RuntimeException
	 */
	protected function save_template($theme_id, $key, array $resource, $code)
	{
		$resource['draft'] = $code === (string) $resource['active'] ? null : $code;
		$resource['modified'] = array('time' => time());

		$this->store->save($theme_id, $key, $resource, $resource['revision']);

		return self::version($resource, $key, self::template($key));
	}

	/**
	 * Saves the list of the style sheets or scripts after a change to one of them.
	 *
	 * @param int		$theme_id
	 * @param string	$kind
	 * @param array		$resource
	 * @param string	$name
	 * @return string New version
	 * @throws \RuntimeException
	 */
	protected function save_file($theme_id, $kind, array $resource, $name)
	{
		$resource['modified'][$name] = time();
		$resource['modified'] = array_intersect_key($resource['modified'], (array) $resource['active'] + (array) $resource['draft']);
		$resource['draft'] = $resource['draft'] ?: null;

		$this->store->save($theme_id, $kind, $resource, $resource['revision']);

		return self::version($resource, $kind, $name);
	}

	/**
	 * State of a style sheet or a script.
	 *
	 * @param array		$resource
	 * @param string	$kind
	 * @param string	$name
	 * @return array
	 */
	protected static function file_state(array $resource, $kind, $name)
	{
		$draft = array_key_exists($name, (array) $resource['draft']);
		$options = self::options($resource, isset($resource['draft'][$name]) ? 'draft' : 'active', $name);

		return array(
			'resource'	=> $kind,
			'name'		=> $name,
			'title'		=> $options['title'],
			'published'	=> isset($resource['active'][$name]),
			'draft'		=> $draft,
			'removed'	=> $draft && $resource['draft'][$name] === null,
			'disabled'	=> !empty($options['disabled']),
			'version'	=> self::version($resource, $kind, $name),
		);
	}

	/**
	 * State of a replaced template: its error, if the draft has one, and the template events it misses.
	 *
	 * @param array		$resource
	 * @param string	$key
	 * @return array
	 */
	protected function template_state(array $resource, $key)
	{
		$name = self::template($key);
		$code = (string) ($resource['draft'] !== null ? $resource['draft'] : $resource['active']);

		return array(
			'resource'	=> $key,
			'name'		=> $name,
			'published'	=> $resource['active'] !== null,
			'draft'		=> $resource['draft'] !== null,
			'removed'	=> $resource['draft'] === '',
			'error'		=> $resource['draft'] ? $this->prosilver->check($name, $resource['draft']) : null,
			'missing'	=> $code !== '' ? prosilver::missing_events($this->prosilver->original($name), $code) : array(),
			'version'	=> self::version($resource, $key, $name),
		);
	}

	/**
	 * Mark of the state of an element, published and draft.
	 *
	 * @param array		$resource
	 * @param string	$key
	 * @param string	$name
	 * @return string
	 */
	protected static function version(array $resource, $key, $name)
	{
		$states = array($resource['active'], $resource['draft']);

		if (!drafts::is_template($key))
		{
			foreach (array('active', 'active_options', 'draft', 'draft_options') as $i => $part)
			{
				$states[$i] = array_intersect_key((array) $resource[$part], array($name => true));
			}
		}

		return hash('sha256', json_encode($states));
	}

	/**
	 * Options of a file.
	 *
	 * @param array		$resource
	 * @param string	$state	active or draft
	 * @param string	$name
	 * @return array
	 */
	protected static function options(array $resource, $state, $name)
	{
		$options = $resource[$state . '_options'];

		return code::stored_options(isset($options[$name]) ? $options[$name] : null, $name);
	}

	/**
	 * Name of the template of a resource.
	 *
	 * @param string $key
	 * @return string
	 */
	protected static function template($key)
	{
		return substr($key, strlen(store::TEMPLATE));
	}
}
