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
 * Settings of the reactions
 */
class reactions_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_MTK_REACTIONS_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_reactions'					=> 'ACP_BRYXFR_MTK_SETTINGS',
			features::REACTIONS					=> $this->yes_no('ACP_BRYXFR_MTK_REACTIONS_ENABLED'),
			features::REACTIONS . '_top_posts'	=> $this->number('ACP_BRYXFR_MTK_REACTIONS_TOP_POSTS', 0, 100000),
			features::REACTIONS . '_top_count'	=> $this->number('ACP_BRYXFR_MTK_REACTIONS_TOP_COUNT', 1, 10),
			features::REACTIONS . '_rate'		=> $this->number('ACP_BRYXFR_MTK_REACTIONS_RATE', 0, 1000),
		);
	}
}
