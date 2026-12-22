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

	'ACP_BRYXFR_SEOSUITE_ROBOTS'					=> 'SEO Suite : robots',
	'ACP_BRYXFR_SEOSUITE_ROBOTS_SETTINGS'			=> 'SEO Suite : robots',

	'ACP_BRYXFR_SEOSUITE_URLS'						=> 'SEO Suite : adresses',
	'ACP_BRYXFR_SEOSUITE_URLS_HTACCESS'				=> 'SEO Suite : adresses',
	'ACP_BRYXFR_SEOSUITE_URLS_HTACCESS_EXPLAIN'		=> 'Les adresses lisibles ont besoin des règles de l’extension dans le fichier .htaccess du forum, entre « # BEGIN bryxfr/seosuite » et « # END bryxfr/seosuite ». Le panneau d’un hébergeur (version de PHP, redirection HTTPS, cache) peut réécrire ce fichier et les retirer. La régénération ne remplace que le bloc de l’extension : toutes les autres lignes sont gardées, et les lignes ajoutées dans le bloc sont déplacées au-dessus.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_INTACT'			=> 'Les règles de SEO Suite sont en place dans le fichier .htaccess.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_MISSING'		=> 'Les règles de SEO Suite sont absentes du fichier .htaccess : les liens lisibles sont coupés (adresses phpBB) jusqu’au retour des règles.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_ALTERED'		=> 'Les règles de SEO Suite ont été modifiées dans le fichier .htaccess (lignes changées ou déplacées, marqueur seul) : certaines adresses lisibles peuvent ne plus fonctionner.',
	'ACP_BRYXFR_SEOSUITE_URLS_STATE_UNREADABLE'		=> 'Le fichier .htaccess du forum ne peut pas être lu : les règles de SEO Suite ne peuvent pas être vérifiées et les liens lisibles sont coupés.',
	'ACP_BRYXFR_SEOSUITE_URLS_LINKS_OFF'			=> 'Les liens lisibles sont désactivés car les règles n’ont pas pu être écrites. Régénérez les règles pour les activer.',
	'ACP_BRYXFR_SEOSUITE_URLS_SWITCHED_OFF'			=> 'Les adresses lisibles sont désactivées : le forum utilise les adresses de phpBB. Les activer écrit les règles ci-dessous dans le fichier .htaccess.',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_ON'				=> 'Activer les adresses lisibles',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_OFF'				=> 'Désactiver les adresses lisibles',
	'ACP_BRYXFR_SEOSUITE_URLS_TURNED_OFF'			=> 'Les adresses lisibles sont désactivées. Celles déjà partagées sont redirigées vers les adresses de phpBB.',
	'ACP_BRYXFR_SEOSUITE_URLS_TURN_OFF_FAILED'		=> 'Les adresses lisibles sont désactivées, mais le fichier .htaccess n’a pas pu être écrit : celles déjà partagées ne sont pas redirigées.',
	'ACP_BRYXFR_SEOSUITE_URLS_CHECK'				=> 'Vérifier les règles',
	'ACP_BRYXFR_SEOSUITE_URLS_RULES'				=> 'Règles de l’extension',
	'ACP_BRYXFR_SEOSUITE_URLS_EXPECTED'				=> 'Bloc attendu',
	'ACP_BRYXFR_SEOSUITE_URLS_EXPECTED_EXPLAIN'		=> 'Si le fichier ne peut pas être écrit, collez ces lignes à la main juste après la ligne « RewriteEngine on » de phpBB, avant la règle qui envoie les requêtes vers app.php.',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATE'			=> 'Régénérer les règles',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATED'			=> 'Les règles de SEO Suite sont en place dans le fichier .htaccess.',
	'ACP_BRYXFR_SEOSUITE_URLS_REGENERATE_FAILED'	=> 'Le fichier .htaccess n’a pas pu être écrit : les liens lisibles sont désactivés. Collez le bloc attendu à la main, puis régénérez de nouveau les règles.',

	'LOG_BRYXFR_SEOSUITE_ROBOTS_SAVED'				=> '<strong>Réglages des robots modifiés</strong>',

	'LOG_BRYXFR_SEOSUITE_URLS_LINKS_OFF'			=> '<strong>SEO Suite : les règles ont disparu du fichier .htaccess</strong><br />» Les liens lisibles sont coupés jusqu’au retour des règles (ACP › Extensions › Bryxfr › SEO Suite : adresses).',
	'LOG_BRYXFR_SEOSUITE_URLS_LINKS_ON'				=> '<strong>SEO Suite : les règles sont de retour dans le fichier .htaccess, liens lisibles réactivés</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_TURNED_OFF'			=> '<strong>SEO Suite : adresses lisibles désactivées</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_REGENERATED'	=> '<strong>SEO Suite : règles du fichier .htaccess régénérées</strong>',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_ADD_FAILED'	=> '<strong>SEO Suite : les règles n’ont pas pu être écrites dans le fichier .htaccess</strong><br />» Les liens lisibles restent désactivés. Ajoutez à la main les lignes de contrib/htaccess.txt, puis régénérez les règles (ACP › Extensions › Bryxfr › SEO Suite : adresses).',
	'LOG_BRYXFR_SEOSUITE_URLS_HTACCESS_KEEP_FAILED'	=> '<strong>SEO Suite : les redirections n’ont pas pu être écrites dans le fichier .htaccess</strong><br />» Les adresses lisibles déjà partagées peuvent ne plus fonctionner.',
));
