<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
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
	'ACP_CAT_BRYXFR'	=> 'Bryxfr',

	'ACP_BRYXFR_SEOSUITE'	=> 'SEO Suite',

	'ACP_BRYXFR_SEOSUITE_URLS_EXPLAIN'				=> 'Les adresses lisibles fonctionnent grâce à des règles placées dans le fichier .htaccess du forum, entre « # BEGIN bryxfr/seosuite » et « # END bryxfr/seosuite ». Le panneau de votre hébergeur peut réécrire ce fichier et les retirer, par exemple quand vous changez la version de PHP, la redirection HTTPS ou le cache. La régénération ne remplace que les règles de l’extension : toutes les autres lignes sont conservées, et celles ajoutées entre ces deux repères sont déplacées au-dessus.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_INTACT'			=> 'Les règles de SEO Suite sont en place dans le fichier .htaccess.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_MISSING'		=> 'Les règles de SEO Suite ne sont pas dans le fichier .htaccess. Tant qu’elles n’y sont pas, le forum utilise les adresses habituelles de phpBB.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_ALTERED'		=> 'Les règles de SEO Suite ont été modifiées dans le fichier .htaccess (lignes changées ou déplacées, ou repère manquant) : certaines adresses lisibles peuvent ne plus fonctionner.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_UNREADABLE'		=> 'Le fichier .htaccess du forum ne peut pas être lu. Les règles de SEO Suite ne peuvent pas être vérifiées et le forum utilise les adresses habituelles de phpBB.',
	'ACP_BRYXFR_SEOSUITE_URLS_LINKS_OFF'			=> 'Les adresses lisibles sont désactivées, car les règles n’ont pas pu être écrites. Régénérez les règles pour les activer.',
	'ACP_BRYXFR_SEOSUITE_URLS_SWITCHED_OFF'			=> 'Les adresses lisibles sont désactivées : le forum utilise les adresses habituelles de phpBB. Si vous les activez, les règles ci-dessous seront écrites dans le fichier .htaccess.',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_ON'				=> 'Activer les adresses lisibles',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_OFF'				=> 'Désactiver les adresses lisibles',
	'ACP_BRYXFR_SEOSUITE_URLS_TURNED_OFF'			=> 'Les adresses lisibles sont désactivées. Celles qui ont déjà été partagées sont redirigées vers les adresses de phpBB.',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_OFF_FAILED'		=> 'Les adresses lisibles sont désactivées, mais le fichier .htaccess n’a pas pu être modifié : celles qui ont déjà été partagées ne sont pas redirigées.',
	'ACP_BRYXFR_SEOSUITE_URLS_CHECK'				=> 'Vérifier les règles',
	'ACP_BRYXFR_SEOSUITE_URLS_RULES'				=> 'Règles de l’extension',
	'ACP_BRYXFR_SEOSUITE_URLS_EXPECTED_EXPLAIN'		=> 'Si le fichier ne peut pas être modifié, collez vous-même ces lignes juste après la ligne « RewriteEngine on » de phpBB, avant la règle qui envoie les adresses vers app.php.',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATE'			=> 'Régénérer les règles',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATED'			=> 'Les règles ont été régénérées et sont en place dans le fichier .htaccess.',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATE_FAILED'	=> 'Le fichier .htaccess n’a pas pu être modifié : les adresses lisibles sont désactivées. Collez-y vous-même les règles de l’extension, puis régénérez-les.',

	'LOG_BRYXFR_SEOSUITE_SETTINGS'					=> '<strong>Modification des paramètres de SEO Suite</strong>',
	'LOG_BRYXFR_SEOSUITE_ROBOTS_SAVED'				=> '<strong>Modification des paramètres des robots de SEO Suite</strong>',

	'LOG_BRYXFR_SEOSUITE_URLS_LINKS_OFF'			=> '<strong>Suspension des adresses lisibles : les règles de SEO Suite ont disparu du fichier .htaccess</strong><br />» Elles seront rétablies dès le retour des règles (Extensions › Bryxfr › SEO Suite › Adresses lisibles).',
	'LOG_BRYXFR_SEOSUITE_URLS_LINKS_ON'				=> '<strong>Rétablissement des adresses lisibles : les règles de SEO Suite sont de retour dans le fichier .htaccess</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_TURNED_OFF'			=> '<strong>Désactivation des adresses lisibles de SEO Suite</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_REGENERATED'	=> '<strong>Régénération des règles de SEO Suite dans le fichier .htaccess</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_ADD_FAILED'	=> '<strong>Les règles de SEO Suite n’ont pas pu être écrites dans le fichier .htaccess</strong><br />» Les adresses lisibles restent désactivées. Ajoutez vous-même les lignes de contrib/htaccess.txt, puis régénérez les règles (Extensions › Bryxfr › SEO Suite › Adresses lisibles).',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_KEEP_FAILED'	=> '<strong>Les redirections de SEO Suite n’ont pas pu être écrites dans le fichier .htaccess</strong><br />» Les adresses lisibles déjà partagées peuvent ne plus fonctionner.',
));
