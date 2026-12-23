<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset;

use bryxfr\boardreset\exception\step_failed;

/**
 * Folder of a reset, store/boardreset_<date>_<random>/: its journal, the parts of the backup, then the files taken
 * away from the board. The journal lets an interrupted step be resumed; it never holds any password.
 */
class job
{
	/** Progress of a reset, in order. The board is untouched until SWAP. */
	const BACKUP = 'backup';
	const READY = 'ready';
	const BUILD = 'build';
	const MEMBERS = 'members';
	const SWAP = 'swap';
	const FILES = 'files';
	const FINISH = 'finish';
	const DONE = 'done';

	/** States in which the board still has its own tables: the reset can be given up. */
	const CANCELLABLE = array(self::BACKUP, self::READY, self::BUILD, self::MEMBERS, self::SWAP);

	/** Name of a folder. */
	const PATTERN = '/\Aboardreset_[0-9]{8}_[0-9]{6}_[0-9a-f]{16}\z/';

	const JOURNAL = 'journal.json';
	const HTACCESS = "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder Allow,Deny\n\tDeny from All\n</IfModule>\n";

	/** @var string */
	protected $store;

	/** @var string */
	protected $name = '';

	/** @var array */
	protected $data = array();

	/** @var resource|null */
	protected $lock;

	/**
	 * @param string $root_path
	 */
	public function __construct($root_path)
	{
		$this->store = $root_path . 'store/';
	}

	/**
	 * Create the folder of a new reset, closed to the web.
	 *
	 * @return string	Its name
	 * @throws step_failed
	 */
	public function create()
	{
		$name = 'boardreset_' . gmdate('Ymd_His') . '_' . bin2hex(random_bytes(8));

		if (!@mkdir($this->store . $name, 0755)
			|| @file_put_contents($this->store . $name . '/.htaccess', self::HTACCESS) !== strlen(self::HTACCESS)
			|| @file_put_contents($this->store . $name . '/index.htm', '') === false
			|| @file_put_contents($this->store . $name . '/lock', '') === false)
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_WRITE', 'store/');
		}

		$this->name = $name;
		$this->data = array();
		$this->save(array('state' => self::BACKUP, 'created' => time()));

		return $name;
	}

	/**
	 * Open the folder of a reset.
	 *
	 * @param string $name
	 * @return bool		False when there is no such reset
	 */
	public function open($name)
	{
		$this->name = '';
		$this->data = array();

		if (!preg_match(self::PATTERN, $name) || is_link($this->store . $name))
		{
			return false;
		}
		$data = json_decode((string) @file_get_contents($this->store . $name . '/' . self::JOURNAL), true);

		if (!is_array($data) || !isset($data['state']))
		{
			return false;
		}
		$this->name = $name;
		$this->data = $data;

		return true;
	}

	/**
	 * Keep other requests from working on the same reset until the end of this one.
	 *
	 * @param bool $wait	Whether to wait for the end of the step that is running
	 * @return bool
	 */
	public function lock($wait = false)
	{
		// Made with the folder: a reset that is being given up does not get another one.
		$this->lock = @fopen($this->path('lock'), 'r+');

		if (!$this->lock || !flock($this->lock, $wait ? LOCK_EX : LOCK_EX | LOCK_NB))
		{
			return false;
		}

		// The other request may have moved forward since the journal was read.
		return $this->open($this->name);
	}

	/**
	 * Value of the journal.
	 *
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public function get($key, $default = null)
	{
		return isset($this->data[$key]) ? $this->data[$key] : $default;
	}

	/**
	 * Save values into the journal. The file is replaced as a whole, so that an interruption never leaves half of it.
	 *
	 * @param array $values
	 * @return void
	 * @throws step_failed
	 */
	public function save(array $values)
	{
		$this->data = array_merge($this->data, $values);

		$json = json_encode($this->data, JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
		$file = $this->path(self::JOURNAL);

		if (@file_put_contents($file . '.new', $json) !== strlen($json) || !@rename($file . '.new', $file))
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_WRITE', $this->relative_path());
		}
	}

	/**
	 * Name of the folder, empty when none is open.
	 *
	 * @return string
	 */
	public function get_name()
	{
		return $this->name;
	}

	/**
	 * Path of an item of the folder.
	 *
	 * @param string $item
	 * @return string
	 */
	public function path($item = '')
	{
		return $this->store . $this->name . '/' . $item;
	}

	/**
	 * Path of an item of the folder, from the root of the board.
	 *
	 * @param string $item
	 * @return string
	 */
	public function relative_path($item = '')
	{
		return 'store/' . $this->name . '/' . $item;
	}

	/**
	 * Path of the store folder.
	 *
	 * @return string
	 */
	public function store_path()
	{
		return $this->store;
	}

	/**
	 * Erase the files of the folder that only served to prepare the reset.
	 *
	 * @return void
	 */
	public function clean()
	{
		foreach (glob($this->path('part_*')) ?: array() as $file)
		{
			@unlink($file);
		}
	}

	/**
	 * Erase the folder of a reset given up before anything was taken away from the board.
	 *
	 * @return void
	 */
	public function delete()
	{
		if ($this->name === '' || !in_array($this->get('state'), self::CANCELLABLE, true))
		{
			return;
		}

		$this->clean();

		foreach (array('lock', 'index.htm', '.htaccess', self::JOURNAL) as $name)
		{
			@unlink($this->path($name));
		}
		@rmdir($this->path());

		$this->name = '';
		$this->data = array();
	}
}
