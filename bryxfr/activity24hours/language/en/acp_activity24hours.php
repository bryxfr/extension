<?php
/**
 *
 * Activity Overview. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}
$lang = array_merge($lang, array(
	'ACP_BRYXFR_ACTIVITY24HOURS'				=> 'Activity overview',
	'ACP_BRYXFR_ACTIVITY24HOURS_PERIOD'			=> 'Period',
	'ACP_BRYXFR_ACTIVITY24HOURS_PERIOD_EXPLAIN'	=> 'Length of the period shown in the activity block of the board index, in the unit below. The period is limited to 31 days; the record starts again when the period changes.',
	'ACP_BRYXFR_ACTIVITY24HOURS_UNIT'			=> 'Unit of the period',
	'ACP_BRYXFR_ACTIVITY24HOURS_HOURS'			=> 'Hours',
	'ACP_BRYXFR_ACTIVITY24HOURS_DAYS'			=> 'Days',
	'ACP_BRYXFR_ACTIVITY24HOURS_WEEKS'			=> 'Weeks',
));
