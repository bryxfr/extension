<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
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
	'BRYXFR_POSTMODELS_SAMPLE_INTRODUCTION_TITLE'	=> 'Se présenter',
	'BRYXFR_POSTMODELS_SAMPLE_INTRODUCTION'			=> "Bonjour à tous,\n\nJe m’appelle {{Prénom}} et j’habite à {{Ville}}.\nJ’ai découvert {SITE_NAME} grâce à {{Comment vous nous avez connus}}.\nMes centres d’intérêt : {{Centres d’intérêt}}.\n\nÀ bientôt !",
	'BRYXFR_POSTMODELS_SAMPLE_ISSUE_TITLE'			=> 'Signaler un problème',
	'BRYXFR_POSTMODELS_SAMPLE_ISSUE'				=> "[b]Page :[/b] {{Adresse de la page}}\n[b]Ce qui se passe :[/b] {{Ce qui se passe}}\n[b]Ce qui était attendu :[/b] {{Ce qui était attendu}}\n[b]Navigateur :[/b] {{Navigateur}}\n\nConstaté le {DATE} à {TIME}.",
));
