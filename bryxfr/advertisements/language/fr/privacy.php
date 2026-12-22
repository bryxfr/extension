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
	'BRYXFR_ADS_PRIVACY'					=> 'Publicité',
	'BRYXFR_ADS_PRIVACY_WHY'				=> 'Pourquoi de la publicité ?',
	'BRYXFR_ADS_PRIVACY_WHY_EXPLAIN'		=> 'Faire vivre « %s » a un coût. La publicité aide à le payer.',
	'BRYXFR_ADS_PRIVACY_ADSENSE'			=> 'Google AdSense',
	'BRYXFR_ADS_PRIVACY_ADSENSE_EXPLAIN'	=> 'Des annonces de Google peuvent s’afficher. Quand la loi exige votre accord, le script publicitaire n’est chargé qu’après celui-ci ; seul le message de consentement de Google est chargé avant, pour vous demander votre choix. Google peut alors recevoir votre adresse IP, des informations sur votre navigateur et votre appareil, l’adresse de la page et des identifiants conservés dans des cookies, pour afficher les annonces, les mesurer, lutter contre la fraude et, si vous l’acceptez, les personnaliser. Vous pouvez refuser, ou changer d’avis à tout moment. <a href="https://policies.google.com/technologies/partner-sites" rel="noopener" target="_blank">Utilisation par Google des informations des sites partenaires</a>',
	'BRYXFR_ADS_PRIVACY_IMAGES'				=> 'Images publicitaires',
	'BRYXFR_ADS_PRIVACY_IMAGES_EXPLAIN'		=> 'Elles sont servies par ce forum, sans cookie publicitaire ni partenaire.',
	'BRYXFR_ADS_PRIVACY_REMOTE'				=> 'Images publicitaires',
	'BRYXFR_ADS_PRIVACY_REMOTE_EXPLAIN'		=> 'Certaines viennent du site d’un annonceur, qui reçoit alors votre adresse IP et des informations sur votre navigateur.',
	'BRYXFR_ADS_PRIVACY_STATS'				=> 'Comptage',
	'BRYXFR_ADS_PRIVACY_STATS_EXPLAIN'		=> 'Nous comptons les affichages et les clics des images par emplacement, sans cookie, sans adresse IP ni autre information sur vous.',
	'BRYXFR_ADS_PRIVACY_BLOCKERS'			=> 'Bloqueurs de publicité',
	'BRYXFR_ADS_PRIVACY_BLOCKERS_EXPLAIN'	=> 'Un test fait dans votre navigateur vérifie si les publicités sont bloquées, pour vous afficher un message. Son résultat ne nous est pas envoyé. Si vous fermez le message, ce choix est conservé 7 jours dans votre navigateur. Le forum reste entièrement utilisable avec un bloqueur.',
));
