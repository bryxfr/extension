<?php
/**
 *
 * Whois. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_WHOIS_EXPLAIN'				=> 'Recherche de noms de domaine et d’adresses IP dans les registres, pour les administrateurs, les modérateurs et les utilisateurs autorisés.',
	'ACP_BRYXFR_WHOIS_LIMITS'				=> 'Limites',
	'ACP_BRYXFR_WHOIS_USER_LIMIT'			=> 'Recherches par utilisateur et par heure',
	'ACP_BRYXFR_WHOIS_USER_LIMIT_EXPLAIN'	=> 'Les résultats gardés en cache (six heures) ne sont pas comptés.',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT'			=> 'Recherches par heure pour tout le forum',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT_EXPLAIN'	=> 'Évite que le forum soit bloqué par les registres.',
));
