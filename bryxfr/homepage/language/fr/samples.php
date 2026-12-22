<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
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
	'BRYXFR_HOMEPAGE_SAMPLE_WELCOME_TITLE'	=> 'Bienvenue !',
	'BRYXFR_HOMEPAGE_SAMPLE_WELCOME'		=> 'Bienvenue sur notre forum. Parcourez les derniers sujets, présentez-vous et rejoignez la discussion.

[b]Nouveau ici ?[/b] Inscrivez-vous pour répondre, créer des sujets et suivre les discussions qui vous intéressent.',
	'BRYXFR_HOMEPAGE_SAMPLE_CONTEXT_TITLE'	=> 'À propos du forum',
	'BRYXFR_HOMEPAGE_SAMPLE_CONTEXT'		=> 'Utilisez ce bloc pour présenter le forum, ses règles ou les prochains événements. Modifiez ce texte dans le panneau de contrôle d’administration, sous Extensions › Bryxfr › Panneau d’accueil.',
));
