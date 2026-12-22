<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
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
	'BRYXFR_ADS_LABEL'		=> 'Advertisement',
	'BRYXFR_ADS_ADBLOCK'	=> 'Advertising helps pay for this board. Please consider allowing it here.',
	'BRYXFR_ADS_WHY'		=> 'Why advertising?',
	'BRYXFR_ADS_CLOSE'		=> 'Close',
));
