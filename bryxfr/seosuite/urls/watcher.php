<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\urls;

use bryxfr\seosuite\sitemap\generator as sitemap;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Rules of the .htaccess file watched on each request, so readable links are switched off when a host panel takes
 * the rules out (they would end in a 404 error) and switched on again once the rules are back.
 *
 * Each request only compares the modification time and size of the file with the ones kept in SIGNATURE (one stat
 * call); the file is read again only when it changed. A change of the result is written in the logs, and renews the
 * sitemap.
 */
class watcher
{
	/** Configuration (not cached): "time-size|0" or "time-size|1", 1 when the rules are gone. */
	const SIGNATURE = 'bryxfr_seosuite_urls_htaccess';

	/** @var htaccess */
	protected $rules;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $file;

	/** @var bool|null Result of the current request */
	protected $in_place;

	/**
	 * Constructor
	 *
	 * @param htaccess $rules					Rules of the .htaccess file
	 * @param \phpbb\config\config $config		Configuration
	 * @param \phpbb\log\log_interface $log		Logs
	 * @param \phpbb\user $user					Current user
	 * @param string $root_path					phpBB root path
	 */
	public function __construct(htaccess $rules, \phpbb\config\config $config, \phpbb\log\log_interface $log, \phpbb\user $user, string $root_path)
	{
		$this->rules = $rules;
		$this->config = $config;
		$this->log = $log;
		$this->user = $user;
		$this->file = $root_path . '.htaccess';
	}

	/**
	 * The rules are in the .htaccess file (in place, changed or moved), or the file was never checked as missing them.
	 *
	 * @return bool
	 */
	public function in_place(): bool
	{
		if ($this->in_place !== null)
		{
			return $this->in_place;
		}
		$stat = @stat($this->file);
		$signature = $stat === false ? 'none' : $stat['mtime'] . '-' . $stat['size'];
		$known = (string) $this->config[self::SIGNATURE];
		$kept = explode('|', $known);

		if ($kept[0] === $signature && isset($kept[1]))
		{
			return $this->in_place = $kept[1] !== '1';
		}
		$state = $this->rules->state();
		$gone = $state === htaccess::STATE_MISSING || $state === htaccess::STATE_UNREADABLE;

		// Logged on change only, by the first page that sees it; a first check logs only rules that are gone.
		if ($this->config->set_atomic(self::SIGNATURE, $known, $signature . '|' . (int) $gone, false) && $gone !== (($kept[1] ?? '0') === '1'))
		{
			$this->log->add($gone ? 'critical' : 'admin', (int) ($this->user->data['user_id'] ?? ANONYMOUS), (string) ($this->user->ip ?? ''),
				$gone ? 'LOG_BRYXFR_SEOSUITE_URLS_LINKS_OFF' : 'LOG_BRYXFR_SEOSUITE_URLS_LINKS_ON');

			// The files of the sitemap in cache hold the other addresses
			$this->config->increment(sitemap::GENERATION, 1);
		}

		return $this->in_place = !$gone;
	}
}
