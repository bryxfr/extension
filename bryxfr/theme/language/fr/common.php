<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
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
	'BRYXFR_THEME_PREVIEWING'				=> 'Aperçu du brouillon du thème « %s » : personne d’autre ne le voit.',
	'BRYXFR_THEME_BACK_TO_EDITOR'			=> 'Revenir à l’éditeur',
	'BRYXFR_THEME_PREVIEW_STOPPED'			=> 'Cette page ne peut pas s’afficher avec le brouillon',
	'BRYXFR_THEME_PREVIEW_STOPPED_EXPLAIN'	=> 'Les visiteurs ne voient rien de cette erreur, mais elle arriverait sur le forum si le brouillon était publié. Corrigez le template, puis attendez son enregistrement.',
	'BRYXFR_THEME_PREVIEW_FAILED'			=> 'Erreur : %1$s',
	'BRYXFR_THEME_PREVIEW_FAILED_AT'		=> 'Template « %2$s », ligne %3$d : %1$s',
));
