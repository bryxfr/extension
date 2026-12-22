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
 * Files added to the board since its installation. They are moved into the folder of the reset, never erased: a move
 * needs no disk space, cannot stop halfway through a file and never follows a symbolic link.
 *
 * Only the folders in which phpBB, its administrators or its members add files are cleaned.
 */
class files
{
	/** Folders to clean, and what phpBB itself puts in them. The extensions of bryxfr, this one included, go last. */
	const FOLDERS = array(
		'files'						=> array('.htaccess', 'index.htm'),
		'images/avatars/gallery'	=> array('index.htm'),
		'images/avatars/upload'		=> array('.htaccess', 'index.htm'),
		'images/icons'				=> array('index.htm', 'misc', 'smile'),
		'images/icons/misc'			=> array('fire.gif', 'heart.gif', 'index.htm', 'radioactive.gif', 'star.gif', 'thinking.gif'),
		'images/icons/smile'		=> array('alert.gif', 'index.htm', 'info.gif', 'mrgreen.gif', 'question.gif', 'redface.gif'),
		'images/ranks'				=> array('index.htm'),
		'images/smilies'			=> array(
			'icon_arrow.gif', 'icon_cool.gif', 'icon_cry.gif', 'icon_e_biggrin.gif', 'icon_e_confused.gif',
			'icon_e_geek.gif', 'icon_e_sad.gif', 'icon_e_smile.gif', 'icon_e_surprised.gif', 'icon_e_ugeek.gif',
			'icon_e_wink.gif', 'icon_eek.gif', 'icon_evil.gif', 'icon_exclaim.gif', 'icon_idea.gif', 'icon_lol.gif',
			'icon_mad.gif', 'icon_mrgreen.gif', 'icon_neutral.gif', 'icon_question.gif', 'icon_razz.gif',
			'icon_redface.gif', 'icon_rolleyes.gif', 'icon_twisted.gif', 'index.htm',
		),
		'images/upload_icons'		=> array(
			'avi.gif', 'bmp.gif', 'doc.gif', 'exe.gif', 'gif.gif', 'html.gif', 'index.htm', 'jpg.gif', 'mid.gif',
			'mov.gif', 'mp3.gif', 'mpg.gif', 'netscape.gif', 'pdf.gif', 'ppt.gif', 'rar.gif', 'txt.gif', 'wav.gif',
			'xls.gif', 'zip.gif',
		),
		'store'						=> array('.htaccess', 'index.htm'),
		'language'					=> array('en', 'index.htm'),
		'styles'					=> array('all', 'index.htm', 'prosilver'),
		'ext/phpbb'					=> array('viglink'),
		'ext'						=> array('bryxfr', 'index.htm', 'phpbb'),
	);

	/** Name of a database backup made by phpBB, in the store folder. */
	const BACKUP = '/\Abackup_[0-9]{10,}_[a-z0-9]{16,32}\.sql(?:\.gz|\.bz2)?\z/i';

	/** Folder moved at the very end, as it holds the code that is running. */
	const LAST = 'ext/bryxfr';

	/** Root of a phpBB release, and the files that its installation creates. */
	const ROOT = array(
		'.htaccess', 'adm', 'app.php', 'assets', 'bin', 'cache', 'common.php', 'composer.json', 'composer.lock',
		'config', 'config.php', 'cron.php', 'docs', 'download', 'ext', 'faq.php', 'feed.php', 'files', 'images',
		'includes', 'index.php', 'install', 'language', 'mcp.php', 'memberlist.php', 'phpbb', 'posting.php',
		'report.php', 'search.php', 'store', 'styles', 'ucp.php', 'vendor', 'viewforum.php', 'viewonline.php',
		'viewtopic.php', 'web.config',
	);

	/** Settings holding the path of a folder, and their value in a new installation. */
	const PATHS = array(
		'avatar_gallery_path'	=> 'images/avatars/gallery',
		'avatar_path'			=> 'images/avatars/upload',
		'icons_path'			=> 'images/icons',
		'ranks_path'			=> 'images/ranks',
		'smilies_path'			=> 'images/smilies',
		'upload_icons_path'		=> 'images/upload_icons',
		'upload_path'			=> 'files',
	);

	/** Rules added to the .htaccess of the board by the extensions of bryxfr, between their markers. */
	const RULES = '/^# BEGIN (bryxfr\/[^\r\n]*)\R(?:.*\R)*?# END \1[ \t]*(?:\R|\z)/m';

	/** @var job */
	protected $job;

	/** @var string */
	protected $root_path;

	/**
	 * @param job	 $job
	 * @param string $root_path
	 */
	public function __construct(job $job, $root_path)
	{
		$this->job = $job;
		$this->root_path = $root_path;
	}

	/**
	 * What the reset takes away.
	 *
	 * @return array	Folder => number of items
	 */
	public function get_summary()
	{
		$summary = array();

		foreach (array_keys(self::FOLDERS) as $folder)
		{
			$summary[$folder] = count($this->get_added($folder));
		}
		$summary[self::LAST] = count($this->scan(self::LAST));

		return array_filter($summary);
	}

	/**
	 * Files and folders of the root that are not part of phpBB. The reset leaves them alone.
	 *
	 * @return array
	 */
	public function get_unknown()
	{
		return array_values(array_diff($this->scan(''), self::ROOT));
	}

	/**
	 * Folders used by the board in place of the usual ones. The reset leaves them alone.
	 *
	 * @param \phpbb\config\config $config
	 * @return array
	 */
	public function get_custom_paths(\phpbb\config\config $config)
	{
		$paths = array();

		foreach (self::PATHS as $name => $default)
		{
			$path = isset($config[$name]) ? trim($config[$name], '/ ') : '';

			if ($path !== '' && $path !== $default)
			{
				$paths[] = $config[$name];
			}
		}

		return array_values(array_unique($paths));
	}

	/**
	 * Folders to clean that are not writable, or that lead out of the board through a symbolic link.
	 *
	 * @return array
	 */
	public function get_locked()
	{
		$locked = array();

		foreach (array_keys($this->get_summary()) as $folder)
		{
			$parent = $folder === self::LAST ? 'ext' : $folder;

			if (!$this->is_inside($parent) || !is_writable($this->root_path . $parent))
			{
				$locked[] = $parent;
			}
		}

		return array_values(array_unique($locked));
	}

	/**
	 * Move the added files away, during about $seconds.
	 *
	 * @param int $seconds
	 * @return bool		True once everything that can be moved is moved
	 * @throws step_failed
	 */
	public function move($seconds)
	{
		$end = microtime(true) + $seconds;

		foreach (array_keys(self::FOLDERS) as $folder)
		{
			foreach ($this->get_added($folder) as $name)
			{
				$this->move_item($folder . '/' . $name);

				if (microtime(true) >= $end)
				{
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Move the extensions of bryxfr away, the running one included.
	 *
	 * @return void
	 */
	public function move_last()
	{
		if (file_exists($this->root_path . self::LAST))
		{
			$this->move_item(self::LAST);
		}
	}

	/**
	 * Take the rules of the bryxfr extensions out of the .htaccess of the board, after a copy of it. Every other line
	 * is kept, those of the web host included.
	 *
	 * @return void
	 */
	public function clean_htaccess()
	{
		$file = $this->root_path . '.htaccess';
		$content = is_file($file) && !is_link($file) ? (string) @file_get_contents($file) : '';
		$clean = preg_replace(self::RULES, '', $content);

		if ($clean !== null && $clean !== $content)
		{
			$copy = $this->target('.htaccess');

			if (!@copy($file, $copy) || (string) @file_get_contents($copy) !== $content
				|| @file_put_contents($file . '.boardreset', $clean) !== strlen($clean)
				|| !@chmod($file . '.boardreset', fileperms($file) & 0777)
				|| !@rename($file . '.boardreset', $file))
			{
				@unlink($file . '.boardreset');
				$this->keep('.htaccess');
			}
		}

		foreach (glob($this->root_path . '.htaccess.bryxfr-*') ?: array() as $copy)
		{
			$this->move_item(basename($copy));
		}
	}

	/**
	 * Empty the cache folder. phpBB builds it again.
	 *
	 * @return void
	 */
	public function purge_cache()
	{
		if ($this->is_inside('cache'))
		{
			foreach (array_diff($this->scan('cache'), array('.htaccess', 'index.htm')) as $name)
			{
				$this->erase($this->root_path . 'cache/' . $name);
			}
		}
	}

	/**
	 * Erase a file or a folder of phpBB's cache. Symbolic links are erased, never followed.
	 *
	 * @param string $path
	 * @return void
	 */
	public function erase($path)
	{
		if (is_dir($path) && !is_link($path))
		{
			foreach (array_diff(@scandir($path) ?: array(), array('.', '..')) as $name)
			{
				$this->erase($path . '/' . $name);
			}
			@rmdir($path);

			return;
		}

		// PHP may keep running the compiled copy of a file for a while after it is gone.
		if (substr($path, -4) === '.php' && function_exists('opcache_invalidate'))
		{
			@opcache_invalidate($path, true);
		}
		@unlink($path);
	}

	/**
	 * Items of a folder that phpBB did not put there, without those that could not be moved.
	 *
	 * @param string $folder
	 * @return array
	 */
	protected function get_added($folder)
	{
		if (!$this->is_inside($folder))
		{
			return array();
		}
		$kept = $this->job->get('kept', array());

		return array_values(array_filter(array_diff($this->scan($folder), self::FOLDERS[$folder]), function ($name) use ($folder, $kept) {
			// The backups stay where phpBB lists them, those of an earlier reset included.
			$is_backup = $folder === 'store' && (preg_match(self::BACKUP, $name) || preg_match(job::PATTERN, $name));

			return !$is_backup && !in_array($folder . '/' . $name, $kept, true);
		}));
	}

	/**
	 * Move an item into the folder of the reset, at the same place.
	 *
	 * @param string $item	Path from the root of the board
	 * @return void
	 */
	protected function move_item($item)
	{
		$source = $this->root_path . $item;
		$stat = @lstat($source);
		$store = @stat($this->job->path());

		// A mounted folder or another disk: PHP would copy it file after file, then erase it.
		if (!$stat || !$store || $stat['dev'] !== $store['dev'] || !@rename($source, $this->target($item)))
		{
			$this->keep($item);
		}
	}

	/**
	 * Path of an item in the folder of the reset. An item of the same name already there is never overwritten.
	 *
	 * @param string $item
	 * @return string
	 * @throws step_failed
	 */
	protected function target($item)
	{
		$path = $this->job->path('files/' . $item);

		if (!is_dir(dirname($path)) && !@mkdir(dirname($path), 0755, true))
		{
			throw new step_failed('BRYXFR_BOARDRESET_ERROR_WRITE', $this->job->relative_path('files/'));
		}
		$target = $path;

		for ($i = 1; file_exists($target) || is_link($target); $i++)
		{
			$target = $path . '.' . $i;
		}

		return $target;
	}

	/**
	 * Remember an item that stays in place.
	 *
	 * @param string $item
	 * @return void
	 */
	protected function keep($item)
	{
		$this->job->save(array('kept' => array_values(array_unique(array_merge($this->job->get('kept', array()), array($item))))));
	}

	/**
	 * Whether a folder really is at its place in the board, not somewhere else through a symbolic link.
	 *
	 * @param string $folder
	 * @return bool
	 */
	protected function is_inside($folder)
	{
		return is_dir($this->root_path . $folder)
			&& realpath($this->root_path . $folder) === realpath($this->root_path) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $folder);
	}

	/**
	 * Names of the items of a folder.
	 *
	 * @param string $folder
	 * @return array
	 */
	protected function scan($folder)
	{
		return array_values(array_diff(@scandir($this->root_path . $folder) ?: array(), array('.', '..')));
	}
}
