<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\acp;

use bryxfr\aiassistant\api\failure;
use bryxfr\aiassistant\ledger;

/**
 * What the assistant costs, and whether it works.
 */
class usage_page extends page
{
	/** Requests shown */
	const LIST_SIZE = 50;

	/** Millionths in a dollar: the ledger counts in millionths */
	const DOLLAR = 1000000;

	/** @var string */
	public $tpl_name = 'acp_bryxfr_aiassistant_usage';

	/** @var \bryxfr\aiassistant\settings */
	protected $settings;

	/**
	 * {@inheritdoc}
	 */
	protected function show()
	{
		$this->settings = $this->container->get('bryxfr.aiassistant.settings');

		if ($this->is_sent('test'))
		{
			$this->test();
		}

		/** @var ledger $ledger */
		$ledger = $this->container->get('bryxfr.aiassistant.ledger');

		$this->show_month($ledger);
		$this->show_latest($ledger);

		$paused_until = $this->settings->paused_until();
		$last_error = $this->settings->get('last_error');

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_KEEP_DAYS'		=> ledger::KEEP_DAYS,
			'BRYXFR_AIASSISTANT_LAST_ERROR'		=> utf8_htmlspecialchars($last_error),
			'BRYXFR_AIASSISTANT_LAST_TIME'		=> $last_error !== '' ? $this->user->format_date((int) $this->settings->get('last_error_time')) : '',
			'BRYXFR_AIASSISTANT_PAUSED_UNTIL'	=> $paused_until ? $this->user->format_date($paused_until) : '',
		));
	}

	/**
	 * Checks the key and the model, free of charge. A connection that works ends the pause that followed failures.
	 *
	 * @return void
	 */
	protected function test()
	{
		if ($this->settings->api_key() === '')
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY_NEEDED');

			return;
		}

		try
		{
			$model = $this->settings->model();
			$this->container->get('bryxfr.aiassistant.client')->check($model['id']);

			$this->settings->set('failures', 0);
			$this->settings->set('pause_until', 0);
			$this->settings->wake(time());
			$this->success = $this->language->lang('ACP_BRYXFR_AIASSISTANT_TEST_PASSED', $model['name']);
		}
		catch (failure $failure)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_OUTCOME_' . $failure->get_reason());
			$this->errors[] = utf8_htmlspecialchars($failure->getMessage());
		}
	}

	/**
	 * Fills the spending of the month.
	 *
	 * @param ledger $ledger
	 * @return void
	 */
	protected function show_month(ledger $ledger)
	{
		$spent = $ledger->spent();
		$limit = $ledger->limit();

		foreach ($ledger->summary() as $row)
		{
			$this->template->assign_block_vars('uses', array(
				'CALLS'		=> (int) $row['calls'],
				'COST'		=> $this->amount($row['cost']),
				'INPUT'		=> (int) $row['input'],
				'OUTPUT'	=> (int) $row['output'],
				'USE'		=> $this->use_name($row['call_type']),
			));
		}

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_PERCENT'	=> $limit ? min(100, (int) round(100 * $spent / $limit)) : 100,
			'BRYXFR_AIASSISTANT_SPENT'		=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_SPENT', $this->amount($spent), $this->amount($limit)),
		));
	}

	/**
	 * Fills the list of the latest requests.
	 *
	 * @param ledger $ledger
	 * @return void
	 */
	protected function show_latest(ledger $ledger)
	{
		foreach ($ledger->latest(self::LIST_SIZE) as $call)
		{
			$this->template->assign_block_vars('calls', array(
				'COST'		=> $this->amount($call['call_cost']),
				'INPUT'		=> (int) $call['call_input'],
				'MEMBER'	=> $call['username'] !== null ? get_username_string('no_profile', (int) $call['user_id'], $call['username'], $call['user_colour']) : '',
				'MODEL'		=> utf8_htmlspecialchars($call['call_model']),
				'OUTCOME'	=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_OUTCOME_' . $call['call_outcome']),
				'OUTPUT'	=> (int) $call['call_output'],
				'TIME'		=> $this->user->format_date((int) $call['call_time']),
				'USE'		=> $this->use_name($call['call_type']),
			));
		}
	}

	/**
	 * Name of a use.
	 *
	 * @param string $type
	 * @return string
	 */
	protected function use_name($type)
	{
		return $this->language->lang('ACP_BRYXFR_AIASSISTANT_USE_' . strtoupper($type));
	}

	/**
	 * Amount kept in millionths of a dollar, in words.
	 *
	 * @param int $millionths
	 * @return string
	 */
	protected function amount($millionths)
	{
		return amounts::format($this->language, $millionths / self::DOLLAR);
	}
}
