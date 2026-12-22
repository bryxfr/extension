<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset\fresh;

/**
 * Container of phpBB working on the new tables, for the tasks of the installer.
 *
 * It ignores the extensions and has its own cache folder, so that nothing changes for the board in use.
 */
class container_factory extends \phpbb\install\helper\container_factory
{
	/** @var config_file */
	protected $config_file;

	/** @var \phpbb\db\driver\driver_interface */
	protected $connection;

	/** @var string */
	protected $cache_dir;

	/**
	 * @param \phpbb\language\language				$language
	 * @param \phpbb\request\request				$request
	 * @param \phpbb\install\helper\update_helper	$update_helper
	 * @param config_file							$config_file
	 * @param \phpbb\db\driver\driver_interface		$connection		Used until the default data is there
	 * @param string								$cache_dir
	 * @param string								$root_path
	 * @param string								$php_ext
	 */
	public function __construct(\phpbb\language\language $language, \phpbb\request\request $request, \phpbb\install\helper\update_helper $update_helper, config_file $config_file, \phpbb\db\driver\driver_interface $connection, $cache_dir, $root_path, $php_ext)
	{
		parent::__construct($language, $request, $update_helper, $root_path, $php_ext);

		$this->config_file = $config_file;
		$this->connection = $connection;
		$this->cache_dir = $cache_dir;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get($service_name = null)
	{
		// The container reads the settings of the board as soon as it is built: they have to be there.
		if ($this->container === null && $service_name === 'dbal.conn.driver')
		{
			return $this->connection;
		}

		return parent::get($service_name);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function build_container()
	{
		if ($this->container !== null)
		{
			return;
		}

		global $phpbb_container, $table_prefix;

		$builder = new \phpbb\di\container_builder($this->phpbb_root_path, $this->php_ext);

		$this->container = $builder
			->with_environment('production')
			->with_config($this->config_file)
			->with_cache_dir($this->cache_dir)
			->without_cache()
			->without_extensions()
			->without_compiled_container()
			->get_container();

		$this->container->register('request')->setSynthetic(true);
		$this->container->register('language')->setSynthetic(true);
		$this->container->set('request', $this->request);
		$this->container->set('language', $this->language);
		$this->container->compile();

		$phpbb_container = $this->container;
		$table_prefix = $this->config_file->get('table_prefix');

		$this->update_helper->include_file('includes/compatibility_globals.' . $this->php_ext);
		$this->update_helper->include_file('includes/constants.' . $this->php_ext);

		register_compatibility_globals();
	}
}
