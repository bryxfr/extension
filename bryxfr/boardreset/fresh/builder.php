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

use bryxfr\boardreset\exception\step_failed;
use bryxfr\boardreset\tables;

/**
 * Builds the tables of a new board with the tasks of phpBB's own installer, next to the tables in use.
 */
class builder
{
	/** Settings asked by phpBB's installer that depend on the server: they are kept from the former board. */
	const SERVER_SETTINGS = array(
		'board_contact', 'board_email', 'cookie_domain', 'cookie_path', 'cookie_secure', 'email_enable',
		'email_force_sender', 'email_max_chunk_size', 'email_package_size', 'force_server_vars', 'script_path',
		'server_name', 'server_port', 'server_protocol', 'smtp_allow_self_signed', 'smtp_auth_method', 'smtp_delivery',
		'smtp_host', 'smtp_password', 'smtp_port', 'smtp_username', 'smtp_verify_peer', 'smtp_verify_peer_name',
	);

	/** Columns of the founder's account kept from the former board. */
	const ACCOUNT = array('user_email', 'user_password', 'username', 'username_clean');

	/** Id of the administrator in phpBB's default data. */
	const FOUNDER_ID = 2;

	/** USER_FOUNDER of phpBB, whose constants are only loaded once the new tables are there. */
	const FOUNDER_TYPE = 3;

	/** Extension delivered and enabled with phpBB. */
	const PHPBB_EXTENSION = 'phpbb/viglink';

	/** @var tables */
	protected $tables;

	/** @var string */
	protected $prefix;

	/** @var string */
	protected $cache_dir;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * @param tables $tables
	 * @param string $prefix		Prefix of the board
	 * @param string $cache_dir		Folder for the cache of the build
	 * @param string $root_path
	 * @param string $php_ext
	 */
	public function __construct(tables $tables, $prefix, $cache_dir, $root_path, $php_ext)
	{
		$this->tables = $tables;
		$this->prefix = $prefix;
		$this->cache_dir = $cache_dir;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Build the tables.
	 *
	 * @param int $user_id	Founder of the board in use whose account is kept
	 * @return void
	 * @throws step_failed
	 */
	public function build($user_id)
	{
		$account = $this->get_founder($this->prefix, $user_id);

		if (!$account)
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_FOUNDER');
		}
		$settings = $this->get_server_settings();

		$this->tables->drop_temporary();
		$this->run_tasks($account, $settings);
		$this->keep($account, $settings);
		$this->check($account);
	}

	/**
	 * Account of a founder.
	 *
	 * @param string $prefix	Prefix of the tables
	 * @param int	 $user_id
	 * @return array|false
	 */
	protected function get_founder($prefix, $user_id)
	{
		$columns = implode(', ', self::ACCOUNT);
		$user_id = (int) $user_id;

		return $this->tables->fetch_row("SELECT $columns
			FROM {$prefix}users
			WHERE user_id = $user_id
				AND user_type = " . self::FOUNDER_TYPE);
	}

	/**
	 * Settings of the former board that depend on the server.
	 *
	 * @return array
	 */
	protected function get_server_settings()
	{
		$settings = array();

		foreach (self::SERVER_SETTINGS as $name)
		{
			$row = $this->tables->fetch_row("SELECT config_value
				FROM {$this->prefix}config
				WHERE config_name = '$name'");

			if ($row)
			{
				$settings[$name] = $row['config_value'];
			}
		}

		return $settings;
	}

	/**
	 * Run the tasks of the installer, in its order.
	 *
	 * @param array $account
	 * @param array $settings
	 * @return void
	 */
	protected function run_tasks(array $account, array $settings)
	{
		$root = $this->root_path;
		$prefix = $this->prefix . tables::FRESH;

		$language = new \phpbb\language\language(new \phpbb\language\language_file_loader($root, $this->php_ext));
		$language->set_user_language('en');
		$language->add_lang(array('common', 'acp/common', 'acp/board', 'install', 'posting'));

		$filesystem = new \phpbb\filesystem\filesystem();
		$database = new \phpbb\install\helper\database($filesystem, $root);
		$config_file = new config_file($root, $this->php_ext, $prefix);
		$config = $this->get_install_config($filesystem, $config_file, $account, $settings);
		$connection = $this->connect($config);

		$request = new \phpbb\request\request(new \phpbb\request\type_cast_helper(), false);
		$update_helper = new \phpbb\install\helper\update_helper($root);
		$container = new container_factory($language, $request, $update_helper, $config_file, $connection, $this->cache_dir, $root, $this->php_ext);

		$iohandler = new iohandler();
		$iohandler->set_language($language);

		(new \phpbb\install\module\install_database\task\create_schema_file($config, $database, $filesystem, $root, $this->php_ext))->run();
		(new \phpbb\install\module\install_database\task\add_tables($config, $database, $filesystem, $root))->run();

		(new \phpbb\install\module\install_database\task\add_default_data($database, $config, $iohandler, $container, $language, $this->get_data_path()))->run();
		(new \phpbb\install\module\install_database\task\add_config_settings($filesystem, $config, $iohandler, $container, $language, $root))->run();

		(new \phpbb\install\module\install_data\task\add_languages($iohandler, $container, new \phpbb\language\language_file_helper($root)))->run();
		$this->remove_added_languages();

		(new \phpbb\install\module\install_data\task\add_bots($config, $iohandler, $container, $language, $root, $this->php_ext))->run();
		(new \phpbb\install\module\install_data\task\add_ai_crawlers($config, $iohandler, $container, $language, $root, $this->php_ext))->run();
		(new \phpbb\install\module\install_data\task\add_modules($config, $iohandler, $container))->run();

		// As in the installer, the first post is indexed before the settings of the board apply.
		(new \phpbb\install\module\install_data\task\create_search_index(new \phpbb\config\config(array()), $container, $root, $this->php_ext))->run();
		(new \phpbb\install\module\install_finish\task\populate_migrations($config, $container))->run();

		$this->enable_phpbb_extension($container);
		$container->get('log')->add('admin', self::FOUNDER_ID, $iohandler->get_server_variable('REMOTE_ADDR'), 'LOG_INSTALL_INSTALLED', false, array(PHPBB_VERSION));
	}

	/**
	 * Folder where the installer finds phpBB's default data (install/schemas/schema_data.sql). It comes from this
	 * extension, as the install folder is erased once a board is installed.
	 *
	 * @return string
	 * @throws step_failed
	 */
	protected function get_data_path()
	{
		$path = $this->cache_dir . 'data/';

		if (!@mkdir($path . 'install/schemas', 0755, true) || !@copy(dirname(__DIR__) . '/data/schema_data.txt', $path . 'install/schemas/schema_data.sql'))
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_WRITE', $path);
		}

		return $path;
	}

	/**
	 * Answers to the questions of the installer.
	 *
	 * @param \phpbb\filesystem\filesystem_interface	$filesystem
	 * @param config_file								$config_file
	 * @param array										$account
	 * @param array										$settings
	 * @return install_config
	 */
	protected function get_install_config(\phpbb\filesystem\filesystem_interface $filesystem, config_file $config_file, array $account, array $settings)
	{
		$config = new install_config($filesystem, new \bantu\IniGetWrapper\IniGetWrapper(), $this->root_path);

		$values = array_merge($settings, array(
			'dbms'			=> 'mysqli',
			'dbhost'		=> $config_file->get('dbhost'),
			'dbport'		=> $config_file->get('dbport'),
			'dbuser'		=> $config_file->get('dbuser'),
			'dbpasswd'		=> $config_file->get('dbpasswd'),
			'dbname'		=> $config_file->get('dbname'),
			'table_prefix'	=> $config_file->get('table_prefix'),

			'admin_name'	=> $account['username'],
			// Replaced by the password of the founder, of which only the hash is known.
			'admin_passwd'	=> bin2hex(random_bytes(32)),

			'board_name'		=> 'yourdomain.com',
			'board_description'	=> 'A short text to describe your forum',
			'default_lang'		=> 'en',
			'user_language'		=> 'en',

			'pre_schema_forced_refresh'	=> true,
		));

		foreach ($values as $name => $value)
		{
			$config->set($name, $value);
		}

		return $config;
	}

	/**
	 * Connection to the database, outside of the container.
	 *
	 * @param install_config $config
	 * @return \phpbb\db\driver\driver_interface
	 */
	protected function connect(install_config $config)
	{
		$connection = new \phpbb\db\driver\mysqli();
		$connection->sql_connect($config->get('dbhost'), $config->get('dbuser'), $config->get('dbpasswd'), $config->get('dbname'), $config->get('dbport'), false, false);

		return $connection;
	}

	/**
	 * Languages added to the board keep their files, to be installed again from the ACP: only English comes with phpBB.
	 *
	 * @return void
	 */
	protected function remove_added_languages()
	{
		$prefix = $this->prefix . tables::FRESH;

		$this->tables->query("DELETE l, p
			FROM {$prefix}lang l
			LEFT JOIN {$prefix}profile_lang p ON p.lang_id = l.lang_id
			WHERE l.lang_iso <> 'en'");
	}

	/**
	 * Enable the extension delivered with phpBB, as its installer does.
	 *
	 * @param container_factory $container
	 * @return void
	 */
	protected function enable_phpbb_extension(container_factory $container)
	{
		if (is_file($this->root_path . 'ext/' . self::PHPBB_EXTENSION . '/composer.json'))
		{
			$container->get('ext.manager')->enable(self::PHPBB_EXTENSION);
		}
	}

	/**
	 * Give the new board the account of the founder and the settings of the server.
	 *
	 * @param array $account
	 * @param array $settings
	 * @return void
	 */
	protected function keep(array $account, array $settings)
	{
		$prefix = $this->prefix . tables::FRESH;

		$this->tables->update($prefix . 'users', $account, 'user_id = ' . self::FOUNDER_ID);

		foreach (array_merge($settings, array('version' => PHPBB_VERSION)) as $name => $value)
		{
			$this->tables->update($prefix . 'config', array('config_value' => $value), "config_name = '$name'");
		}
	}

	/**
	 * Make sure that the new board is complete before it replaces the other one.
	 *
	 * @param array $account
	 * @return void
	 * @throws step_failed
	 */
	protected function check(array $account)
	{
		$prefix = $this->prefix . tables::FRESH;

		if ($this->get_founder($prefix, self::FOUNDER_ID) !== $account)
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_BUILD', 'users');
		}

		// Tables that phpBB's installer always fills, with fewer rows than it puts in them.
		$minimum = array('acl_options' => 100, 'bots' => 40, 'config' => 250, 'forums' => 2, 'groups' => 7, 'lang' => 1, 'migrations' => 200, 'modules' => 150, 'posts' => 1, 'styles' => 1);

		foreach ($minimum as $name => $rows)
		{
			$row = $this->tables->fetch_row('SELECT COUNT(*) AS total FROM ' . $prefix . $name);

			if ((int) $row['total'] < $rows)
			{
				throw new step_failed('BRYXFR_BOARDRESET_ERROR_BUILD', $name);
			}
		}
	}
}
