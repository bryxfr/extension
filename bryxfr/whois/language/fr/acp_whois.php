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
	'ACP_BRYXFR_WHOIS_EXPLAIN'				=> 'La page Whois recherche les noms de domaine et les adresses IP dans les registres. Elle est ouverte aux administrateurs, aux modérateurs et aux utilisateurs autorisés.',
	'ACP_BRYXFR_WHOIS_LIMITS'				=> 'Limites',
	'ACP_BRYXFR_WHOIS_USER_LIMIT'			=> 'Recherches par utilisateur et par heure',
	'ACP_BRYXFR_WHOIS_USER_LIMIT_EXPLAIN'	=> 'Les résultats conservés en cache (six heures) ne sont pas comptés.',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT'			=> 'Recherches par heure pour tout le forum',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT_EXPLAIN'	=> 'Évite que les registres bloquent le forum.',
));
