<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\cron\task;

use bryxfr\aiassistant\answers;
use bryxfr\aiassistant\jobs;
use bryxfr\aiassistant\settings;

/**
 * Runs what the browsers of the members did not run, the topics written on a schedule and the topics nobody answered.
 *
 * phpBB creates its scheduled tasks on every page: the classes that do the work are only created when it runs.
 */
class queue extends \phpbb\cron\task\base
{
	/** Longest time between two runs, in seconds */
	const INTERVAL = 3600;

	/** Time between two searches for topics without a reply, in seconds */
	const SEARCH_INTERVAL = 600;

	/** Seconds after which no other job is started */
	const MAX_TIME = 20;

	/** @var settings */
	protected $settings;

	/** @var \Symfony\Component\DependencyInjection\ContainerInterface */
	protected $container;

	/**
	 * Constructor
	 *
	 * @param settings													$settings
	 * @param \Symfony\Component\DependencyInjection\ContainerInterface	$container
	 */
	public function __construct(settings $settings, \Symfony\Component\DependencyInjection\ContainerInterface $container)
	{
		$this->settings = $settings;
		$this->container = $container;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		$jobs = $this->container->get('bryxfr.aiassistant.jobs');
		$publications = $this->container->get('bryxfr.aiassistant.publications');
		$runner = $this->container->get('bryxfr.aiassistant.runner');
		$start = time();

		// Set first: whatever happens next, the task does not run again on every page.
		$this->settings->set('wake', $start + self::INTERVAL);

		$jobs->recover();

		foreach ($publications->take_due() as $publication)
		{
			$jobs->add(jobs::PUBLICATION, array(
				'forum_id'	=> (int) $publication['forum_id'],
				'job_key'	=> (string) $publication['publication_id'],
			));
		}

		$this->container->get('bryxfr.aiassistant.intake')->receive_unanswered();

		while (!$this->settings->paused_until() && time() - $start < self::MAX_TIME && ($job = $jobs->due()))
		{
			$runner->run($job);
		}

		if ($start - (int) $this->settings->get('prune_last') >= 86400)
		{
			$this->settings->set('prune_last', $start);
			$jobs->prune();
			$this->container->get('bryxfr.aiassistant.ledger')->prune();
		}

		$this->settings->set('wake', $this->next_run($jobs->next_time(), $publications->next_time()));
	}

	/**
	 * {@inheritdoc}
	 */
	public function is_runnable()
	{
		return $this->settings->ready();
	}

	/**
	 * {@inheritdoc}
	 */
	public function should_run()
	{
		return (int) $this->settings->get('wake') <= time();
	}

	/**
	 * When the task has something to do again.
	 *
	 * @param int $next_job			0 when there is none
	 * @param int $next_publication	0 when there is none
	 * @return int
	 */
	protected function next_run($next_job, $next_publication)
	{
		$times = array_filter(array($next_job, $next_publication));
		$times[] = time() + ($this->searches_unanswered() ? self::SEARCH_INTERVAL : self::INTERVAL);

		// At least one minute between two runs, and nothing during a pause
		return max(min($times), time() + 60, $this->settings->paused_until());
	}

	/**
	 * Whether the assistant answers the topics without a reply in a forum.
	 *
	 * @return bool
	 */
	protected function searches_unanswered()
	{
		$choices = $this->settings->answers();

		return in_array(answers::UNANSWERED, array_merge(array($choices['all']), $choices['forums']), true);
	}
}
