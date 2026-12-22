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

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Turns the readable addresses on and off: their setting, the rules or redirections of the .htaccess file, and the
 * critical log when the file cannot be written. Used by the ACP page, and by ext.php when the extension is enabled,
 * disabled or its data deleted.
 */
class switcher
{
	/** Setting: readable addresses wanted. Missing until the migration v105_settings has run. */
	const ENABLED = 'bryxfr_seosuite_urls_enabled';

	/** Configuration: rules written in the .htaccess file of the board. */
	const RULES = 'bryxfr_seosuite_urls_rules';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var htaccess */
	protected $htaccess;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config		$config		Configuration
	 * @param htaccess					$htaccess	Rules of the .htaccess file
	 * @param \phpbb\log\log_interface	$log		Logs
	 * @param \phpbb\user				$user		Current user
	 */
	public function __construct(\phpbb\config\config $config, htaccess $htaccess, \phpbb\log\log_interface $log, \phpbb\user $user)
	{
		$this->config = $config;
		$this->htaccess = $htaccess;
		$this->log = $log;
		$this->user = $user;
	}

	/**
	 * Whether the readable addresses are wanted.
	 *
	 * @return bool
	 */
	public function is_on(): bool
	{
		return !empty($this->config[self::ENABLED]);
	}

	/**
	 * Readable addresses on: rules written, or written again.
	 *
	 * @return bool False when the .htaccess file cannot be written
	 */
	public function turn_on(): bool
	{
		$this->config->set(self::ENABLED, 1);

		return $this->write(true);
	}

	/**
	 * Readable addresses off: those already shared are redirected to the phpBB addresses.
	 *
	 * @return bool False when the .htaccess file cannot be written
	 */
	public function turn_off(): bool
	{
		$this->config->set(self::ENABLED, 0);

		return $this->write(false);
	}

	/**
	 * Rules or redirections written in the .htaccess file, the setting left as it is.
	 *
	 * @param bool $add	Rules of the readable addresses, otherwise redirections to the phpBB addresses
	 * @return bool False when the .htaccess file cannot be written
	 */
	public function write(bool $add): bool
	{
		$written = ($add ? $this->htaccess->add() : $this->htaccess->keep()) !== htaccess::FAILED;
		$this->config->set(self::RULES, (int) ($add && $written));

		if (!$written)
		{
			// Never silent: readable links stay off, or readable addresses are not redirected.
			$this->log->add('critical', (int) ($this->user->data['user_id'] ?? ANONYMOUS), (string) ($this->user->ip ?? ''),
				$add ? 'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_ADD_FAILED' : 'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_KEEP_FAILED');
		}

		return $written;
	}
}
