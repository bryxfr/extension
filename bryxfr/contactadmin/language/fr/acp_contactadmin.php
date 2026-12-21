<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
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
	'ACP_BRYXFR_CONTACTADMIN_SETTINGS_EXPLAIN'		=> 'Page de contact pour les invités et les membres, qui remplace le formulaire de contact de phpBB, et façon dont les demandes parviennent à l’équipe.',
	'ACP_BRYXFR_CONTACTADMIN_PAGE'					=> 'Page de contact',
	'ACP_BRYXFR_CONTACTADMIN_ENABLED'				=> 'Utiliser cette page de contact',
	'ACP_BRYXFR_CONTACTADMIN_ENABLED_EXPLAIN'		=> 'Le lien « Nous contacter » et le formulaire de contact de phpBB mènent à cette page.',
	'ACP_BRYXFR_CONTACTADMIN_REASONS'				=> 'Motifs',
	'ACP_BRYXFR_CONTACTADMIN_REASONS_EXPLAIN'		=> 'Un motif par ligne, 50 au plus. Laisser vide pour ne demander aucun motif.',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA'				=> 'Confirmation visuelle',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_EXPLAIN'		=> 'Utilise le plugin anti-spam choisi dans Mesures anti-spam.',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_0'				=> 'Personne',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_1'				=> 'Invités',
	'ACP_BRYXFR_CONTACTADMIN_CAPTCHA_2'				=> 'Tout le monde',
	'ACP_BRYXFR_CONTACTADMIN_CONSENT'				=> 'Demander le consentement',
	'ACP_BRYXFR_CONTACTADMIN_CONSENT_EXPLAIN'		=> 'Une case à cocher, avec un lien vers la politique de confidentialité du forum, avant l’envoi.',
	'ACP_BRYXFR_CONTACTADMIN_HOURLY_LIMIT'			=> 'Messages par heure',
	'ACP_BRYXFR_CONTACTADMIN_HOURLY_LIMIT_EXPLAIN'	=> 'Nombre maximal de messages envoyés en une heure depuis une adresse IP ou par un membre.',

	'ACP_BRYXFR_CONTACTADMIN_DELIVERY'				=> 'Envoi',
	'ACP_BRYXFR_CONTACTADMIN_METHOD'				=> 'Envoyer les demandes par',
	'ACP_BRYXFR_CONTACTADMIN_METHOD_EXPLAIN'		=> 'Un message privé ou un sujet est envoyé par le compte ci-dessous. S’il ne peut pas l’être, la demande part par e-mail et le journal des erreurs en donne la raison, au plus une fois par heure.',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS'			=> 'Destinataires',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_EXPLAIN'	=> 'Qui reçoit les e-mails et les messages privés. L’adresse de contact du forum ne reçoit que des e-mails ; les messages privés vont alors aux administrateurs.',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_ADMINS'		=> 'Tous les administrateurs',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_CONTACT'	=> 'Adresse de contact du forum',
	'ACP_BRYXFR_CONTACTADMIN_RECIPIENTS_FOUNDERS'	=> 'Fondateurs',
	'ACP_BRYXFR_CONTACTADMIN_BOT'					=> 'Compte d’envoi',
	'ACP_BRYXFR_CONTACTADMIN_BOT_EXPLAIN'			=> 'Nom d’utilisateur du compte membre qui envoie les messages privés et publie les sujets, par exemple un compte « Contact » dédié.',
	'ACP_BRYXFR_CONTACTADMIN_BOT_UNKNOWN'			=> 'Le compte d’envoi n’existe pas ou n’est pas un membre actif.',
	'ACP_BRYXFR_CONTACTADMIN_BOT_REQUIRED'			=> 'Un compte d’envoi est nécessaire pour envoyer les demandes par message privé ou en sujets.',
	'ACP_BRYXFR_CONTACTADMIN_FORUM'					=> 'Forum des sujets',
	'ACP_BRYXFR_CONTACTADMIN_FORUM_EXPLAIN'			=> 'Forum où chaque demande devient un sujet. Choisir un forum lisible par l’équipe seulement.',
	'ACP_BRYXFR_CONTACTADMIN_FORUM_NONE'			=> 'Aucun forum',
	'ACP_BRYXFR_CONTACTADMIN_FORUM_REQUIRED'		=> 'Choisissez un forum pour envoyer les demandes en sujets.',

	'ACP_BRYXFR_CONTACTADMIN_LOG'					=> 'Journal des demandes',
	'ACP_BRYXFR_CONTACTADMIN_RETENTION'				=> 'Conserver les demandes',
	'ACP_BRYXFR_CONTACTADMIN_RETENTION_EXPLAIN'		=> 'Les demandes plus anciennes sont supprimées une fois par jour.',
	'ACP_BRYXFR_CONTACTADMIN_RETENTION_NOTE'		=> array(
		1	=> 'Les demandes sont conservées %d jour.',
		2	=> 'Les demandes sont conservées %d jours.',
	),
	'ACP_BRYXFR_CONTACTADMIN_TOTAL'					=> array(
		0	=> 'Aucune demande.',
		1	=> '%d demande.',
		2	=> '%d demandes.',
	),
	'ACP_BRYXFR_CONTACTADMIN_NO_REQUEST'			=> 'Aucune demande n’a été reçue.',
	'ACP_BRYXFR_CONTACTADMIN_REQUEST'				=> 'Demande',
	'ACP_BRYXFR_CONTACTADMIN_SENDER'				=> 'Expéditeur',
	'ACP_BRYXFR_CONTACTADMIN_DELIVERED'				=> 'Envoyée par',
	'ACP_BRYXFR_CONTACTADMIN_MESSAGE'				=> 'Message',
	'ACP_BRYXFR_CONTACTADMIN_NOT_DELIVERED'			=> 'Non remise',
	'ACP_BRYXFR_CONTACTADMIN_DELETE_CONFIRM'		=> 'Supprimer les demandes cochées ?',
	'ACP_BRYXFR_CONTACTADMIN_DELETED'				=> 'Les demandes cochées ont été supprimées.',

	'ACP_BRYXFR_CONTACTADMIN_GUESTS'				=> 'Invités',
	'ACP_BRYXFR_CONTACTADMIN_CHECK_NAME'			=> 'Vérifier le nom des invités',
	'ACP_BRYXFR_CONTACTADMIN_CHECK_NAME_EXPLAIN'	=> 'Le nom suit les règles des noms d’utilisateur (longueur, caractères) et ne doit pas appartenir à un membre.',
	'ACP_BRYXFR_CONTACTADMIN_CHECK_EMAIL'			=> 'Vérifier l’adresse e-mail des invités',
	'ACP_BRYXFR_CONTACTADMIN_CHECK_EMAIL_EXPLAIN'	=> 'L’adresse ne doit ni appartenir à un membre ni être bannie. Les invités la saisissent toujours deux fois.',
	'ACP_BRYXFR_CONTACTADMIN_MAX_ATTEMPTS'			=> 'Essais de la confirmation visuelle',
	'ACP_BRYXFR_CONTACTADMIN_MAX_ATTEMPTS_EXPLAIN'	=> 'Nombre maximal d’essais par session. 0 pour aucune limite.',
	'ACP_BRYXFR_CONTACTADMIN_ATTACHMENTS'			=> 'Permettre un fichier',
	'ACP_BRYXFR_CONTACTADMIN_ATTACHMENTS_EXPLAIN'	=> 'Un fichier joint à une demande envoyée par message privé ou en sujet, pour les utilisateurs qui peuvent y joindre des fichiers (permissions du forum et de l’utilisateur, ou pièces jointes des messages privés). Pas avec les e-mails.',

	'ACP_BRYXFR_CONTACTADMIN_STATUS'				=> 'État',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_ALL'			=> 'Toutes',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_OPEN'			=> 'Ouverte',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_ANSWERED'		=> 'Répondue',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_CLOSED'			=> 'Close',
	'ACP_BRYXFR_CONTACTADMIN_STATUS_INVALID'		=> 'Choisissez un état.',
	'ACP_BRYXFR_CONTACTADMIN_FOLLOW_UP'				=> 'Suivi',
	'ACP_BRYXFR_CONTACTADMIN_NOTE'					=> 'Note de l’équipe',
	'ACP_BRYXFR_CONTACTADMIN_NOTE_EXPLAIN'			=> 'Visible seulement sur cette page, %d caractères au plus.',
	'ACP_BRYXFR_CONTACTADMIN_NOTE_TOO_LONG'			=> 'La note doit avoir %d caractères au plus.',
	'ACP_BRYXFR_CONTACTADMIN_URL'					=> 'Lien vers la réponse',
	'ACP_BRYXFR_CONTACTADMIN_URL_EXPLAIN'			=> 'Adresse commençant par http:// ou https://, ou chemin du forum commençant par /.',
	'ACP_BRYXFR_CONTACTADMIN_URL_INVALID'			=> 'Le lien vers la réponse n’est pas valide.',
	'ACP_BRYXFR_CONTACTADMIN_HANDLED'				=> 'Suivie le %s',
	'ACP_BRYXFR_CONTACTADMIN_TOPIC'					=> 'Sujet',
	'ACP_BRYXFR_CONTACTADMIN_EDIT'					=> 'Suivre',
	'ACP_BRYXFR_CONTACTADMIN_REQUEST_SAVED'			=> 'Le suivi de la demande a été enregistré.',
	'ACP_BRYXFR_CONTACTADMIN_REQUEST_NOT_FOUND'		=> 'Cette demande n’existe pas.',
));
