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
	'BRYXFR_WHOIS'					=> 'Whois',
	'BRYXFR_WHOIS_QUERY'			=> 'Nom de domaine ou adresse IP',
	'BRYXFR_WHOIS_QUERY_EXPLAIN'	=> 'Par exemple exemple.fr, 192.0.2.1 ou 2001:db8::1. Les données viennent des registres via RDAP.',
	'BRYXFR_WHOIS_SUBMIT'			=> 'Rechercher',
	'BRYXFR_WHOIS_NOT_ALLOWED'		=> 'Seuls les administrateurs et les modérateurs peuvent utiliser la recherche Whois.',

	'BRYXFR_WHOIS_EMPTY'			=> 'Saisissez un nom de domaine ou une adresse IP.',
	'BRYXFR_WHOIS_INVALID'			=> 'Ce n’est ni un nom de domaine ni une adresse IP valide.',
	'BRYXFR_WHOIS_PRIVATE'			=> 'Les adresses privées et réservées ne sont pas enregistrées : il n’y a rien à rechercher.',
	'BRYXFR_WHOIS_USER_LIMIT'		=> 'Vous avez atteint le nombre de recherches autorisées par heure. Réessayez plus tard.',
	'BRYXFR_WHOIS_BOARD_LIMIT'		=> 'Le forum a atteint le nombre de recherches autorisées par heure. Réessayez plus tard.',
	'BRYXFR_WHOIS_NO_SERVICE'		=> 'Aucun serveur RDAP n’est connu pour cette extension de domaine ou cette adresse.',
	'BRYXFR_WHOIS_UNAVAILABLE'		=> 'Le registre n’a pas pu être joint. Réessayez plus tard.',
	'BRYXFR_WHOIS_NOT_FOUND'		=> 'Le registre n’a aucune fiche pour cette recherche.',

	'BRYXFR_WHOIS_FIELD_HANDLE'		=> 'Identifiant',
	'BRYXFR_WHOIS_FIELD_RANGE'		=> 'Plage d’adresses',
	'BRYXFR_WHOIS_FIELD_CIDR'		=> 'Réseaux',
	'BRYXFR_WHOIS_FIELD_TYPE'		=> 'Type',
	'BRYXFR_WHOIS_FIELD_COUNTRY'	=> 'Pays',
	'BRYXFR_WHOIS_FIELD_PARENT'		=> 'Réseau parent',
	'BRYXFR_WHOIS_FIELD_DNSSEC'		=> 'DNSSEC',
	'BRYXFR_WHOIS_FIELD_STATUS'		=> 'État',
	'BRYXFR_WHOIS_EVENT_REGISTRATION'	=> 'Enregistré le',
	'BRYXFR_WHOIS_EVENT_EXPIRATION'		=> 'Expire le',
	'BRYXFR_WHOIS_EVENT_LAST_CHANGED'	=> 'Modifié le',
	'BRYXFR_WHOIS_EVENT_TRANSFER'		=> 'Transféré le',
	'BRYXFR_WHOIS_NAMESERVERS'		=> 'Serveurs de noms',
	'BRYXFR_WHOIS_CONTACTS'			=> 'Contacts',
	'BRYXFR_WHOIS_CONTACT'			=> 'Contact',
	'BRYXFR_WHOIS_COPY'				=> 'Copier',
	'BRYXFR_WHOIS_COPIED'			=> 'Résumé copié.',
	'BRYXFR_WHOIS_TEXT'				=> 'Résumé à copier',
	'BRYXFR_WHOIS_SOURCE'			=> 'Source : %1$s, consultée le %2$s.',

	'ACP_BRYXFR_WHOIS'						=> 'Recherches Whois',
	'ACP_BRYXFR_WHOIS_USER_LIMIT'			=> 'Recherches par utilisateur et par heure',
	'ACP_BRYXFR_WHOIS_USER_LIMIT_EXPLAIN'	=> 'Les résultats gardés en cache (six heures) ne sont pas comptés.',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT'			=> 'Recherches par heure pour tout le forum',
	'ACP_BRYXFR_WHOIS_BOARD_LIMIT_EXPLAIN'	=> 'Évite que le forum soit bloqué par les registres.',
));
