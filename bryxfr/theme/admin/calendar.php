<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\admin;

use bryxfr\theme\catalogue;

/**
 * Calendar of the page of the themes: the themes that the board will show, the periods during which a theme takes
 * the place of the usual one, and the publications that wait for their date. Only founders change the periods, as
 * they alone put a theme in use; other administrators read.
 */
class calendar extends base
{
	/** @var array Operations on the periods */
	const OPERATIONS = array('save', 'delete');

	/** @var string Time shown by the calendar */
	const LENGTH = '+12 months';

	/** @var float Shortest part of the calendar in which a name is readable */
	const READABLE = 0.03;

	/** @var string Error of an operation on a period */
	protected $error = '';

	/** @var array Themes, by ID */
	protected $themes;

	/** @var array Main colour shown by each theme, by ID */
	protected $colours;

	/**
	 * Shows the calendar in the page of the themes, or handles its form.
	 *
	 * @param object	$module
	 * @param array		$themes		Themes, by ID
	 * @param array		$colours	Main colour shown by each theme, by ID
	 * @return void
	 */
	public function show($module, array $themes, array $colours)
	{
		$this->module = $module;
		$this->u_action = $module->u_action;
		$this->themes = $themes;
		$this->colours = $colours;
		$this->handle();
	}

	/**
	 * Error of an operation on a period.
	 *
	 * @return string
	 */
	public function error()
	{
		return $this->error;
	}

	/**
	 * Message shown after an operation on a period.
	 *
	 * @param string $saved	Value of the address
	 * @return string
	 */
	public function done_message($saved)
	{
		$operation = str_replace('period_', '', $saved);

		return $saved !== $operation && in_array($operation, self::OPERATIONS, true) ? $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_DONE_' . strtoupper($operation)) : '';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return 'themes';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$operation = $this->request->variable('operation', '');
		$id = $this->request->variable('period', 0);

		if ($operation !== '')
		{
			try
			{
				$this->operate($operation, $id);
			}
			catch (\InvalidArgumentException $e)
			{
				$this->error = $this->error_message($e);
			}
		}

		$plans = $this->has_versions() ? $this->versions->planned() : array();
		$this->assign_entries($plans);
		$this->assign_timeline($plans);
		$this->assign_form($id, $this->error !== '' && $operation === 'save');

		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_CALENDAR'	=> true,
			'BRYXFR_THEME_USUAL'		=> $this->theme_name($this->config['bryxfr_theme_active']),
			'BRYXFR_THEME_NOW'			=> $this->date(time()),
			'BRYXFR_THEME_TIMEZONE'		=> $this->schedule->timezone()->getName(),
		));
	}

	/**
	 * Saves or deletes a period, then shows the theme that this gives.
	 *
	 * @param string	$operation
	 * @param int		$id			0 for a new period
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function operate($operation, $id)
	{
		if (!$this->is_founder())
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FOUNDERS_ONLY');
		}

		if ($operation === 'save')
		{
			$this->check_form();
			$period = $this->sent_period();
			$theme = $period['theme'];
			if (!isset($this->themes[$theme]))
			{
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NOT_FOUND');
			}

			$this->schedule->save($id, $theme, $period['start'], $period['end'], $period['yearly']);
		}
		else if ($operation === 'delete')
		{
			$entries = $this->schedule->entries();
			if (!isset($entries[$id]))
			{
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_NOT_FOUND');
			}

			$theme = (int) $entries[$id]['theme'];
			if (!confirm_box(true))
			{
				confirm_box(false, $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_CONFIRM_DELETE', $this->theme_name($theme)), build_hidden_fields(array(
					'operation'	=> $operation,
					'period'	=> $id,
				)));

				redirect($this->u_action);
			}

			$this->schedule->delete($id);
		}
		else
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		$this->builder->refresh();
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_THEME_SCHEDULE_' . strtoupper($operation), false, array($this->theme_name($theme)));

		redirect($this->u_action . '&amp;saved=period_' . $operation);
	}

	/**
	 * Periods and planned publications, by their next dates; the periods that are over come last.
	 *
	 * @param array $plans	Planned publications, by theme
	 * @return void
	 */
	protected function assign_entries(array $plans)
	{
		$now = time();
		$running = $this->builder->in_use()['entry'];
		$rows = $order = array();

		foreach ($this->schedule->entries() as $id => $entry)
		{
			$dates = $this->schedule->dates($entry, $now);
			$state = $dates === null ? 'OVER' : ($dates[0] > $now ? 'COMING' : ($id === $running ? 'RUNNING' : 'HIDDEN'));
			$dates = $dates !== null ? $dates : $this->schedule->dates($entry, 0);

			$order[] = $state === 'OVER' ? PHP_INT_MAX : $dates[0];
			$rows[] = array(
				'ID'		=> $id,
				'THEME'		=> $this->theme_name($entry['theme']),
				'COLOUR'	=> $this->colour($entry['theme']),
				'DATES'		=> $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_' . ($dates[1] ? 'FROM_TO' : 'FROM'), $this->date($dates[0]), $dates[1] ? $this->date($dates[1]) : ''),
				'STATE'		=> $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_' . $state),
				'S_RUNNING'	=> $state === 'RUNNING',
				'S_YEARLY'	=> $entry['yearly'],
				'U_EDIT'	=> $this->u_action . '&amp;period=' . $id,
			);
		}

		foreach ($plans as $theme_id => $plan)
		{
			$order[] = $plan['time'];
			$rows[] = array(
				'THEME'			=> $this->theme_name($theme_id),
				'COLOUR'		=> $this->colour($theme_id),
				'DATES'			=> $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_PUBLICATION', $this->date($plan['time'])),
				'STATE'			=> $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_COMING'),
				'S_PUBLICATION'	=> true,
				'U_EDIT'		=> $this->mode_url('colours', $theme_id) . '#publish',
			);
		}

		asort($order);
		foreach (array_keys($order) as $i)
		{
			$this->template->assign_block_vars('bryxfr_entries', $rows[$i]);
		}
	}

	/**
	 * Themes that the board will show, on a line with its months, and planned publications.
	 *
	 * @param array $plans	Planned publications, by theme
	 * @return void
	 */
	protected function assign_timeline(array $plans)
	{
		$from = time();
		$to = strtotime(self::LENGTH, $from);

		foreach ($this->schedule->forecast($from, $to) as $part)
		{
			$colour = $this->colour($part['theme']);

			$this->template->assign_block_vars('bryxfr_parts', array(
				'THEME'		=> $this->theme_name($part['theme']),
				'WIDTH'		=> self::percent($part['start'], $part['end'], $to - $from),
				'COLOUR'	=> $colour,
				'TEXT'		=> catalogue::readable($colour),
				'S_SHORT'	=> $part['end'] - $part['start'] < self::READABLE * ($to - $from),
				'DATES'		=> $part['end'] < $to ? $this->language->lang('ACP_BRYXFR_THEME_CALENDAR_UNTIL', $this->date($part['end'])) : '',
			));
		}

		$month = $this->user->create_datetime('@' . $from)->setTimezone($this->schedule->timezone())->modify('first day of next month')->setTime(0, 0);
		for (; $month->getTimestamp() < $to; $month->modify('+1 month'))
		{
			$this->template->assign_block_vars('bryxfr_months', array(
				'LABEL'		=> $month->format('M', true),
				'POSITION'	=> self::percent($from, $month->getTimestamp(), $to - $from),
			));
		}

		foreach ($plans as $theme_id => $plan)
		{
			if ($plan['time'] < $to)
			{
				$this->template->assign_block_vars('bryxfr_publications', array(
					'TITLE'		=> $this->language->lang('ACP_BRYXFR_THEME_CALENDAR_PUBLICATION', $this->theme_name($theme_id), $this->date($plan['time'])),
					'POSITION'	=> self::percent($from, $plan['time'], $to - $from),
				));
			}
		}
	}

	/**
	 * Part of the calendar between two dates, as a percentage of CSS.
	 *
	 * @param int $start
	 * @param int $end
	 * @param int $length
	 * @return string
	 */
	protected static function percent($start, $end, $length)
	{
		return number_format(100 * ($end - $start) / $length, 3, '.', '') . '%';
	}

	/**
	 * Form of a period: empty, with the theme or the period of the address, or as it was sent after an error.
	 *
	 * @param int	$id
	 * @param bool	$sent
	 * @return void
	 */
	protected function assign_form($id, $sent)
	{
		$entries = $this->schedule->entries();
		$entry = isset($entries[$id]) && !$sent ? $entries[$id] : $this->sent_period();

		$this->template->assign_vars(array(
			'BRYXFR_THEME_PERIOD'			=> isset($entries[$id]) ? $id : 0,
			'BRYXFR_THEME_PERIOD_THEME'		=> (int) $entry['theme'],
			'BRYXFR_THEME_PERIOD_START'		=> $entry['start'],
			'BRYXFR_THEME_PERIOD_END'		=> $entry['end'],
			'S_BRYXFR_THEME_PERIOD_YEARLY'	=> $entry['yearly'],
			'S_BRYXFR_THEME_PERIOD_OPEN'	=> $sent || $entry['theme'],
		));
	}

	/**
	 * Period of the form or of the address.
	 *
	 * @return array
	 */
	protected function sent_period()
	{
		return array(
			'theme'		=> $this->request->variable('schedule_theme', 0),
			'start'		=> $this->request->variable('schedule_start', ''),
			'end'		=> $this->request->variable('schedule_end', ''),
			'yearly'	=> $this->request->variable('schedule_yearly', false),
		);
	}

	/**
	 * Main colour shown by a theme.
	 *
	 * @param int $theme
	 * @return string
	 */
	protected function colour($theme)
	{
		return isset($this->colours[$theme]) ? $this->colours[$theme] : '#ffffff';
	}

	/**
	 * Name of a theme.
	 *
	 * @param int $theme
	 * @return string
	 */
	protected function theme_name($theme)
	{
		return isset($this->themes[$theme]) ? $this->themes[$theme]['name'] : $this->language->lang('ACP_BRYXFR_THEME_NOT_FOUND');
	}
}
