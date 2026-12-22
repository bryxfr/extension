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

/**
 * Schedule tab: the periods during which a theme takes the place of the usual one. Only founders
 * change them, as they alone put a theme in use; other administrators read.
 */
class schedule extends base
{
	/** @var array Operations on the periods */
	const OPERATIONS = array('save', 'delete');

	/**
	 * {@inheritdoc}
	 */
	public function run($module)
	{
		$this->u_action = $module->u_action . '&amp;tab=schedule';
		$this->run_for_all($module, 'acp_bryxfr_theme_schedule');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return 'schedule';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$error = '';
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
				$error = $this->error_message($e);
			}
		}

		add_form_key(self::FORM_KEY);
		$themes = $this->store->themes();
		$status = $this->builder->in_use();
		$usual = (int) $this->config['bryxfr_theme_active'];
		$this->assign_periods($themes, $status);
		$this->assign_form($id, $themes, $error !== '' && $operation === 'save');

		$saved = $this->request->variable('saved', '');
		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_FOUNDER'	=> $this->is_founder(),
			'BRYXFR_THEME_ERROR'		=> $error,
			'BRYXFR_THEME_SAVED'		=> in_array($saved, self::OPERATIONS, true) ? $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_DONE_' . strtoupper($saved)) : '',
			'BRYXFR_THEME_USUAL'		=> isset($themes[$usual]) ? $themes[$usual]['name'] : '',
			'BRYXFR_THEME_NOW'			=> $this->date(time()),
			'BRYXFR_THEME_TIMEZONE'		=> $this->schedule->timezone()->getName(),
			'U_ACTION'					=> $this->u_action,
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

		$themes = $this->store->themes();

		if ($operation === 'save')
		{
			$this->check_form();
			$theme = $this->request->variable('schedule_theme', 0);
			if (!isset($themes[$theme]))
			{
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NOT_FOUND');
			}

			$this->schedule->save($id, $theme, $this->request->variable('schedule_start', ''), $this->request->variable('schedule_end', ''), $this->request->variable('schedule_yearly', false));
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
				confirm_box(false, $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_CONFIRM_DELETE', $this->theme_name($themes, $theme)), build_hidden_fields(array(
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
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_THEME_SCHEDULE_' . strtoupper($operation), false, array($this->theme_name($themes, $theme)));

		redirect($this->u_action . '&amp;saved=' . $operation);
	}

	/**
	 * Periods, by their next dates; those that are over come last.
	 *
	 * @param array $themes
	 * @param array $status	Theme in use
	 * @return void
	 */
	protected function assign_periods(array $themes, array $status)
	{
		$now = time();
		$rows = $order = array();

		foreach ($this->schedule->entries() as $id => $entry)
		{
			$dates = $this->schedule->dates($entry, $now);
			$state = $dates === null ? 'OVER' : ($dates[0] > $now ? 'COMING' : ($id === $status['entry'] ? 'RUNNING' : 'HIDDEN'));
			$dates = $dates !== null ? $dates : $this->schedule->dates($entry, 0);

			$order[$id] = $state === 'OVER' ? PHP_INT_MAX : $dates[0];
			$rows[$id] = array(
				'ID'		=> $id,
				'THEME'		=> $this->theme_name($themes, (int) $entry['theme']),
				'START'		=> $this->date($dates[0]),
				'END'		=> $dates[1] ? $this->date($dates[1]) : '',
				'STATE'		=> $this->language->lang('ACP_BRYXFR_THEME_SCHEDULE_' . $state),
				'S_RUNNING'	=> $state === 'RUNNING',
				'S_YEARLY'	=> $entry['yearly'],
				'U_EDIT'	=> $this->u_action . '&amp;period=' . $id,
			);
		}

		asort($order);
		foreach (array_keys($order) as $id)
		{
			$this->template->assign_block_vars('bryxfr_periods', $rows[$id]);
		}
	}

	/**
	 * Form of a period: empty, with the period of the address, or as it was sent after an error.
	 *
	 * @param int	$id
	 * @param array	$themes
	 * @param bool	$sent
	 * @return void
	 */
	protected function assign_form($id, array $themes, $sent)
	{
		$entries = $this->schedule->entries();
		$entry = isset($entries[$id]) ? $entries[$id] : array('theme' => 0, 'start' => '', 'end' => '', 'yearly' => false);

		if ($sent)
		{
			$entry = array(
				'theme'		=> $this->request->variable('schedule_theme', 0),
				'start'		=> $this->request->variable('schedule_start', ''),
				'end'		=> $this->request->variable('schedule_end', ''),
				'yearly'	=> $this->request->variable('schedule_yearly', false),
			);
		}

		foreach ($themes as $theme)
		{
			$this->template->assign_block_vars('bryxfr_themes', array(
				'ID'			=> $theme['id'],
				'NAME'			=> $theme['name'],
				'S_SELECTED'	=> $theme['id'] === (int) $entry['theme'],
			));
		}

		$this->template->assign_vars(array(
			'BRYXFR_THEME_PERIOD'			=> isset($entries[$id]) ? $id : 0,
			'BRYXFR_THEME_PERIOD_START'		=> $entry['start'],
			'BRYXFR_THEME_PERIOD_END'		=> $entry['end'],
			'S_BRYXFR_THEME_PERIOD_YEARLY'	=> $entry['yearly'],
		));
	}

	/**
	 * Name of a theme.
	 *
	 * @param array	$themes
	 * @param int	$theme
	 * @return string
	 */
	protected function theme_name(array $themes, $theme)
	{
		return isset($themes[$theme]) ? $themes[$theme]['name'] : $this->language->lang('ACP_BRYXFR_THEME_NOT_FOUND');
	}

	/**
	 * Date in the time of the board and the format of the user.
	 *
	 * @param int $timestamp
	 * @return string
	 */
	protected function date($timestamp)
	{
		return $this->user->create_datetime('@' . $timestamp)->setTimezone($this->schedule->timezone())->format('', true);
	}
}
