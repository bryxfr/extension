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
 * Publications at a date. The first page shown after the date makes them, as for the periods of the themes: no
 * scheduled task is needed.
 */
class planner
{
	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var drafts */
	protected $drafts;

	/** @var store */
	protected $store;

	/** @var versions */
	protected $versions;

	/**
	 * Constructor
	 *
	 * @param \phpbb\log\log_interface	$log
	 * @param drafts					$drafts
	 * @param store						$store
	 * @param versions					$versions
	 */
	public function __construct(\phpbb\log\log_interface $log, drafts $drafts, store $store, versions $versions)
	{
		$this->log = $log;
		$this->drafts = $drafts;
		$this->store = $store;
		$this->versions = $versions;
	}

	/**
	 * Publishes the changes whose date has come.
	 *
	 * @return int Next date, 0 for none
	 */
	public function settle()
	{
		$now = time();
		$again = 0;

		foreach ($this->versions->planned() as $theme_id => $plan)
		{
			if ($plan['time'] > $now)
			{
				return $again ? min($again, $plan['time']) : $plan['time'];
			}

			$published = $this->versions->carry_out($theme_id, function (array $changes) use ($theme_id)
			{
				$this->drafts->publish($theme_id, $changes);
			});

			if (!$published)
			{
				// Someone was saving the theme: a page shown in a minute tries again
				$again = $now + 60;
			}
			else
			{
				$this->versions->record($theme_id, $plan['user_id']);
				$this->store->touch($theme_id);

				$theme = $this->store->theme($theme_id);
				$this->log->add('admin', $plan['user_id'], '', 'LOG_BRYXFR_THEME_PLANNED', false, array($theme !== null ? $theme['name'] : ''));
			}
		}

		return $again;
	}
}
