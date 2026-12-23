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
 * A whole theme in one JSON file, to keep it or to take it to another board: every resource,
 * published and in a draft, and the content of its images. An imported file is not trusted: it is
 * checked entirely, with the limits of the editor, before anything is written. What this board does
 * not have, such as an image of another version of prosilver, is left out and reported.
 */
class package
{
	/** @var string Mark of the files of this extension */
	const FORMAT = 'bryxfr-theme';

	/** @var int Version of the format. Raise it when a file can no longer be read as before, and still read the older ones */
	const VERSION = 1;

	/** @var int Deepest level of the file */
	const DEPTH = 10;

	/** @var array Versions of a resource */
	const STATES = array('active', 'draft');

	/** @var \bantu\IniGetWrapper\IniGetWrapper */
	protected $php_ini;

	/** @var builder */
	protected $builder;

	/** @var files */
	protected $files;

	/** @var prosilver */
	protected $prosilver;

	/** @var store */
	protected $store;

	/** @var versions|null */
	protected $versions;

	/** @var string Element being checked, named when it is refused */
	protected $element = '';

	/**
	 * Constructor
	 *
	 * @param \bantu\IniGetWrapper\IniGetWrapper	$php_ini
	 * @param builder								$builder
	 * @param files									$files
	 * @param prosilver								$prosilver
	 * @param store									$store
	 * @param versions								$versions	Null until the cache is purged after an update from 1.0.24
	 */
	public function __construct(\bantu\IniGetWrapper\IniGetWrapper $php_ini, builder $builder, files $files, prosilver $prosilver, store $store, ?versions $versions = null)
	{
		$this->php_ini = $php_ini;
		$this->builder = $builder;
		$this->files = $files;
		$this->prosilver = $prosilver;
		$this->store = $store;
		$this->versions = $versions;
	}

	/**
	 * Largest file that can be imported on this server, in bytes.
	 *
	 * @return int
	 */
	public function max_bytes()
	{
		$limits = array_filter(array(
			$this->php_ini->getBytes('upload_max_filesize'),
			$this->php_ini->getBytes('post_max_size'),
		), function ($limit)
		{
			return $limit > 0;
		});

		return (int) min(array_merge(array(files::THEME_MAX_BYTES), $limits));
	}

	/**
	 * A theme as the content of a file. An image whose file is missing keeps its entry, without content.
	 *
	 * @param array $theme
	 * @return string
	 * @throws \InvalidArgumentException	When the file would be too heavy to be imported
	 */
	public function export(array $theme)
	{
		$resources = $files = array();
		$bytes = 0;

		foreach ($this->store->get_all($theme['id']) as $key => $resource)
		{
			$resources[$key] = array_diff_key($resource, array('revision' => 0, 'modified' => 0));
		}

		foreach (self::STATES as $state)
		{
			foreach (isset($resources['images'][$state]) ? $resources['images'][$state] : array() as $image)
			{
				if (!isset($image['file']) || isset($files[$image['file']]))
				{
					continue;
				}

				$content = $this->files->read_image($image['file']);
				if ($content !== null)
				{
					$files[$image['file']] = base64_encode($content);
					$bytes += strlen($files[$image['file']]);
				}

				if ($bytes > files::THEME_MAX_BYTES)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_EXPORT_TOO_BIG');
				}
			}
		}

		$json = json_encode(array(
			'format'	=> self::FORMAT,
			'version'	=> self::VERSION,
			'name'		=> html_entity_decode($theme['name'], ENT_QUOTES, 'UTF-8'),
			'resources'	=> (object) $resources,
			'files'		=> (object) $files,
		), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

		if (strlen($json) > files::THEME_MAX_BYTES)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_EXPORT_TOO_BIG');
		}

		return $json;
	}

	/**
	 * Checks an imported file, without writing anything.
	 *
	 * @param string $json
	 * @return array Name (plain text), resources, content of the images by reference, elements left out
	 *				 and templates kept in a draft because of an error
	 * @throws \InvalidArgumentException				When it is not the file of a theme
	 * @throws \phpbb\exception\runtime_exception	When an element is refused, which is its parameter
	 */
	public function read($json)
	{
		$data = json_decode($json, true, self::DEPTH);

		if (!is_array($data) || !isset($data['format'], $data['version']) || $data['format'] !== self::FORMAT || !is_int($data['version']) || $data['version'] < 1)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_INVALID');
		}

		if ($data['version'] > self::VERSION)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_NEWER');
		}

		if (!isset($data['name'], $data['resources'], $data['files']) || !is_string($data['name']) || !is_array($data['resources']) || !is_array($data['files']))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_INVALID');
		}

		$package = array(
			'name'		=> $data['name'],
			'resources'	=> array(),
			'images'	=> array(),
			'left_out'	=> array(),
			'faulty'	=> array(),
		);

		try
		{
			foreach ($data['resources'] as $key => $value)
			{
				$key = $this->element = (string) $key;
				$resource = array_merge(store::complete($value), array('revision' => 0, 'modified' => array()));

				if ($key === 'settings')
				{
					$resource = $this->read_settings($resource, $package);
				}
				else if ($key === 'images')
				{
					$resource = $this->read_images($resource, $data['files'], $package);
				}
				else if (isset(code::KINDS[$key]))
				{
					$resource = $this->read_code_files($resource, $key);
				}
				else if (strpos($key, store::TEMPLATE) === 0)
				{
					$resource = $this->read_template($resource, substr($key, strlen(store::TEMPLATE)), $package);
				}
				else
				{
					$package['left_out'][] = $key;
					continue;
				}

				if ($resource['active'] !== null || $resource['draft'] !== null)
				{
					$package['resources'][$key] = $resource;
				}
			}
		}
		catch (\InvalidArgumentException $e)
		{
			throw new \phpbb\exception\runtime_exception($e->getMessage(), array($this->element), $e);
		}

		$package['left_out'] = array_values(array_unique($package['left_out']));

		return $package;
	}

	/**
	 * Writes a checked file: a new theme, or the whole content of a theme, which keeps its name.
	 *
	 * @param array		$package	As read() returns it
	 * @param string	$name		Name of the new theme, as it is stored
	 * @param int		$theme_id	Theme to replace, 0 for a new one
	 * @return int ID of the theme
	 * @throws \InvalidArgumentException	When an image cannot be saved
	 */
	public function write(array $package, $name, $theme_id = 0)
	{
		$resources = $package['resources'];

		try
		{
			$saved = array_map(array($this->files, 'store_bytes'), $package['images']);

			foreach (self::STATES as $state)
			{
				if (isset($resources['images'][$state]))
				{
					$resources['images'][$state] = array_map(function ($reference) use ($saved)
					{
						return $saved[$reference];
					}, $resources['images'][$state]);
				}
			}

			if ($theme_id)
			{
				$this->store->replace($theme_id, $resources);
			}
			else
			{
				$theme_id = $this->store->create($name, $resources);
			}

			return $theme_id;
		}
		finally
		{
			// The images of the replaced content, or those of an import that failed
			$this->files->clean_images($this->versions ? $this->versions->used_image_files() : $this->store->used_image_files());
		}
	}

	/**
	 * Colours, font, sizes and shapes.
	 *
	 * @param array $resource
	 * @param array $package
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	protected function read_settings(array $resource, array &$package)
	{
		$known = array_flip(catalogue::keys());

		foreach (self::STATES as $state)
		{
			if ($resource[$state] === null)
			{
				continue;
			}

			$settings = $this->entries($resource[$state]);
			foreach ($settings as $key => $value)
			{
				if (!is_scalar($value))
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_INVALID');
				}
			}

			$package['left_out'] = array_merge($package['left_out'], array_keys(array_diff_key($settings, $known)));
			$resource[$state] = catalogue::clean_settings($settings, true);
		}

		// An empty draft puts prosilver back when it is published
		$resource['active'] = $resource['active'] ?: null;

		return $resource;
	}

	/**
	 * Replaced images: each name keeps the reference of its content, checked for its place.
	 *
	 * @param array	$resource
	 * @param array	$files		Content of the images in base64, by reference
	 * @param array	$package
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	protected function read_images(array $resource, array $files, array &$package)
	{
		$known = $this->builder->images();

		foreach (self::STATES as $state)
		{
			if ($resource[$state] === null)
			{
				continue;
			}

			$images = array();
			foreach ($this->entries($resource[$state]) as $name => $image)
			{
				$name = $this->element = (string) $name;
				$reference = isset($image['file']) && is_string($image['file']) ? $image['file'] : '';

				// Not in this version of prosilver, or without content: missing file, or address saved before version 1.0.6
				if (!isset($known[$name]) || !isset($files[$reference]))
				{
					$package['left_out'][] = $name;
					continue;
				}

				if (!isset($package['images'][$reference]))
				{
					$package['images'][$reference] = is_string($files[$reference]) ? (string) base64_decode($files[$reference], true) : '';
				}

				files::check_image($package['images'][$reference], builder::image_max_side($name));
				$images[$name] = $reference;
			}
			$resource[$state] = $images;
		}

		// An empty draft puts prosilver back when it is published
		$resource['active'] = $resource['active'] ?: null;

		return $resource;
	}

	/**
	 * Style sheets or scripts, with their options.
	 *
	 * @param array		$resource
	 * @param string	$kind
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	protected function read_code_files(array $resource, $kind)
	{
		$names = array();

		foreach (self::STATES as $state)
		{
			$files = $options = array();

			foreach ($resource[$state] === null ? array() : $this->entries($resource[$state]) as $name => $code)
			{
				$name = $this->element = (string) $name;
				if (!code::is_name($kind, $name))
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILE_NAME_INVALID');
				}

				if ($state === 'draft' && $code === null && isset($resource['active'][$name]))
				{
					// A published file that the draft deletes
					$files[$name] = null;
					continue;
				}

				$files[$name] = code::clean($this->text($code));
				$sent = code::stored_options(isset($resource[$state . '_options'][$name]) ? $resource[$state . '_options'][$name] : null, $name);
				$options[$name] = code::options(
					$this->text($sent['title']),
					array_filter($this->entries($sent['roles']), 'is_string'),
					array_filter($this->entries($sent['pages']), 'is_string'),
					!empty($sent['disabled'])
				);
				$names[$name] = time();
			}

			$resource[$state] = $files ?: null;
			$resource[$state . '_options'] = $options;
		}

		if (count($names) > code::FILES_MAX)
		{
			$this->element = $kind;
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FILES_LIMIT');
		}
		$resource['modified'] = $names;

		return $resource;
	}

	/**
	 * A replaced template. With an error, it is never published: it stays as a draft, to be corrected.
	 *
	 * @param array		$resource
	 * @param string	$name
	 * @param array		$package
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	protected function read_template(array $resource, $name, array &$package)
	{
		$this->element = $name;

		if (!isset($this->prosilver->templates()[$name]))
		{
			$package['left_out'][] = $name;

			return store::blank();
		}

		foreach (self::STATES as $state)
		{
			if ($resource[$state] !== null)
			{
				$resource[$state] = code::clean_template($this->text($resource[$state]));
			}
		}

		if ($resource['active'] !== null && $this->prosilver->check($name, $resource['active']) !== null)
		{
			$resource['draft'] = $resource['draft'] !== null ? $resource['draft'] : $resource['active'];
			$resource['active'] = null;
			$package['faulty'][] = $name;
		}

		$resource['active_options'] = $resource['draft_options'] = array();
		$resource['modified'] = array('time' => time());

		return $resource;
	}

	/**
	 * A list of the file.
	 *
	 * @param mixed $value
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	protected function entries($value)
	{
		if (!is_array($value))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_INVALID');
		}

		return $value;
	}

	/**
	 * A text of the file.
	 *
	 * @param mixed $value
	 * @return string
	 * @throws \InvalidArgumentException
	 */
	protected function text($value)
	{
		if (!is_string($value))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_INVALID');
		}

		return $value;
	}
}
