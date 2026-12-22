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
 * Settings of the mentions
 */
class mentions_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_POSTTOOLKIT_MENTIONS_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_mentions'							=> 'ACP_BRYXFR_POSTTOOLKIT_SETTINGS',
			'bryxfr_posttoolkit_mentions_enabled'		=> $this->yes_no('ACP_BRYXFR_POSTTOOLKIT_MENTIONS_ENABLED'),
			'bryxfr_posttoolkit_mentions_min_chars'		=> $this->number('ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MIN_CHARS', 1, 10),
			'bryxfr_posttoolkit_mentions_max_results'	=> $this->number('ACP_BRYXFR_POSTTOOLKIT_MENTIONS_MAX_RESULTS', 1, 50),
			'bryxfr_posttoolkit_mentions_per_post'		=> $this->number('ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_POST', 1, 50),
			'bryxfr_posttoolkit_mentions_per_hour'		=> $this->number('ACP_BRYXFR_POSTTOOLKIT_MENTIONS_PER_HOUR', 1, 1000),
		);
	}
}
