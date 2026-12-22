<?php
/**
 *
 * Whois. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\whois\acp;

use bryxfr\whois\lookup;

/**
 * ACP module: limits of the lookups
 */
class main_module extends settings_page
{
	const INTRO = 'ACP_BRYXFR_WHOIS_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_limits'							=> 'ACP_BRYXFR_WHOIS_LIMITS',
			lookup::CONFIG_PREFIX . 'user_limit'	=> $this->number('ACP_BRYXFR_WHOIS_USER_LIMIT', 1, 1000),
			lookup::CONFIG_PREFIX . 'board_limit'	=> $this->number('ACP_BRYXFR_WHOIS_BOARD_LIMIT', 1, 10000),
		);
	}
}
