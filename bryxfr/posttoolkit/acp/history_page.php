<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\acp;

/**
 * Settings of the edit history
 */
class history_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_POSTTOOLKIT_HISTORY_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_history'						=> 'ACP_BRYXFR_POSTTOOLKIT_SETTINGS',
			'bryxfr_posttoolkit_history_enabled'	=> $this->yes_no('ACP_BRYXFR_POSTTOOLKIT_HISTORY_ENABLED'),
			'bryxfr_posttoolkit_history_author'		=> $this->yes_no('ACP_BRYXFR_POSTTOOLKIT_HISTORY_AUTHOR'),
			'bryxfr_posttoolkit_history_max'		=> $this->number('ACP_BRYXFR_POSTTOOLKIT_HISTORY_MAX', 1, 100),
			'bryxfr_posttoolkit_history_days'		=> $this->number('ACP_BRYXFR_POSTTOOLKIT_HISTORY_DAYS', 0, 3650, ' ' . $this->language->lang('DAYS')),
		);
	}
}
