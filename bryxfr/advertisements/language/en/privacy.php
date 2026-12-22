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
	'BRYXFR_ADS_PRIVACY'					=> 'Advertising',
	'BRYXFR_ADS_PRIVACY_WHY'				=> 'Why advertising?',
	'BRYXFR_ADS_PRIVACY_WHY_EXPLAIN'		=> 'Running “%s” has a cost. Advertising helps pay for it.',
	'BRYXFR_ADS_PRIVACY_ADSENSE'			=> 'Google AdSense',
	'BRYXFR_ADS_PRIVACY_ADSENSE_EXPLAIN'	=> 'Google advertisements may show. Where the law requires your consent, the advertising script only loads once you have agreed; only the consent message of Google loads before, to ask for your choice. Google may then receive your IP address, information about your browser and your device, the address of the page and identifiers kept in cookies, to show the advertisements, measure them, fight fraud and, if you accept it, personalise them. You may refuse, or change your mind at any time. <a href="https://policies.google.com/technologies/partner-sites" rel="noopener" target="_blank">How Google uses information from sites that use its services</a>',
	'BRYXFR_ADS_PRIVACY_IMAGES'				=> 'Advertising images',
	'BRYXFR_ADS_PRIVACY_IMAGES_EXPLAIN'		=> 'They are served by this board, without any advertising cookie or partner.',
	'BRYXFR_ADS_PRIVACY_REMOTE'				=> 'Advertising images',
	'BRYXFR_ADS_PRIVACY_REMOTE_EXPLAIN'		=> 'Some come from the site of an advertiser, which then receives your IP address and information about your browser.',
	'BRYXFR_ADS_PRIVACY_STATS'				=> 'Counting',
	'BRYXFR_ADS_PRIVACY_STATS_EXPLAIN'		=> 'We count the views and the clicks of the images for each place, without any cookie, IP address or other information about you.',
	'BRYXFR_ADS_PRIVACY_BLOCKERS'			=> 'Ad blockers',
	'BRYXFR_ADS_PRIVACY_BLOCKERS_EXPLAIN'	=> 'A test in your browser checks whether advertisements are blocked, to show you a message. Its result is not sent to us. If you close the message, this choice is kept in your browser for 7 days. The board stays fully usable with an ad blocker.',
));
