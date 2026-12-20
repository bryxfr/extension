<?php
/**
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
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
	'LOG_BRYXFR_SEOURLS_HTACCESS_ADD_FAILED'	=> '<strong>SEO Urls : les règles n’ont pas pu être écrites dans le fichier .htaccess</strong><br />» Les liens lisibles restent désactivés. Ajoutez à la main les lignes de contrib/htaccess.txt, puis réactivez l’extension.',
	'LOG_BRYXFR_SEOURLS_HTACCESS_KEEP_FAILED'	=> '<strong>SEO Urls : les redirections n’ont pas pu être écrites dans le fichier .htaccess</strong><br />» Les adresses lisibles déjà partagées peuvent ne plus fonctionner.',

	// Anciennes clés (1.0.11 et avant), gardées pour les entrées déjà inscrites au journal critique.
	'LOG_SEOURLS_HTACCESS_ADD_FAILED'	=> '<strong>SEO Urls : les règles n’ont pas pu être écrites dans le fichier .htaccess</strong><br />» Les liens lisibles restent désactivés. Ajoutez à la main les lignes de contrib/htaccess.txt, puis réactivez l’extension.',
	'LOG_SEOURLS_HTACCESS_KEEP_FAILED'	=> '<strong>SEO Urls : les redirections n’ont pas pu être écrites dans le fichier .htaccess</strong><br />» Les adresses lisibles déjà partagées peuvent ne plus fonctionner.',
));
