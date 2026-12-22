<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\acp;

use bryxfr\membertoolkit\features;

/**
 * Settings of the levels and badges
 */
class badges_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_MTK_BADGES_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_badges'							=> 'ACP_BRYXFR_MTK_SETTINGS',
			features::BADGES						=> $this->yes_no('ACP_BRYXFR_MTK_BADGES_ENABLED'),
			features::BADGES . '_post_level'		=> $this->yes_no('ACP_BRYXFR_MTK_BADGES_POST_LEVEL'),
			features::BADGES . '_topic_points'		=> $this->number('ACP_BRYXFR_MTK_BADGES_TOPIC_POINTS', 0, 100),
			features::BADGES . '_reaction_points'	=> $this->number('ACP_BRYXFR_MTK_BADGES_REACTION_POINTS', 0, 100),
		);
	}
}
