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

/**
 * Amounts in dollars, as written in the language of the administrator.
 */
class amounts
{
	/**
	 * Formats an amount: small ones keep the decimals that matter.
	 *
	 * @param \phpbb\language\language	$language
	 * @param float						$dollars
	 * @return string
	 */
	public static function format(\phpbb\language\language $language, $dollars)
	{
		$decimals = $dollars > 0 && $dollars < 0.1 ? 4 : 2;

		return $language->lang('ACP_BRYXFR_AIASSISTANT_AMOUNT', number_format($dollars, $decimals, $language->lang('ACP_BRYXFR_AIASSISTANT_DECIMAL_POINT'), ''));
	}
}
