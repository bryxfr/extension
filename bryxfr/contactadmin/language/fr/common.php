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
	'BRYXFR_CONTACTADMIN'					=> 'Contacter les administrateurs',
	'BRYXFR_CONTACTADMIN_EXPLAIN'			=> 'Ce formulaire permet d’écrire à l’équipe du forum. Tous les champs sont obligatoires.',
	'BRYXFR_CONTACTADMIN_DISABLED'			=> 'La page de contact n’est pas disponible.',
	'BRYXFR_CONTACTADMIN_SENT'				=> 'Votre message a été envoyé à l’équipe du forum. Merci.',
	'BRYXFR_CONTACTADMIN_NAME'				=> 'Votre nom',
	'BRYXFR_CONTACTADMIN_EMAIL'				=> 'Votre adresse e-mail',
	'BRYXFR_CONTACTADMIN_EMAIL_EXPLAIN'		=> 'La réponse sera envoyée à cette adresse.',
	'BRYXFR_CONTACTADMIN_REASON'			=> 'Motif',
	'BRYXFR_CONTACTADMIN_REASON_CHOOSE'		=> 'Choisissez un motif',
	'BRYXFR_CONTACTADMIN_CONSENT'			=> 'J’accepte que l’équipe du forum conserve mon nom, mon adresse e-mail, mon adresse IP et ce message pour me répondre (voir la <a href="%s">politique de confidentialité</a>).',
	'BRYXFR_CONTACTADMIN_FROM'				=> 'De',

	'BRYXFR_CONTACTADMIN_EMAIL_CONFIRM'		=> 'Confirmez votre adresse e-mail',
	'BRYXFR_CONTACTADMIN_EMAIL_MISMATCH'	=> 'Les deux adresses e-mail ne sont pas identiques.',
	'BRYXFR_CONTACTADMIN_EMAIL_INVALID_EMAIL'	=> 'Saisissez une adresse e-mail valide.',
	'BRYXFR_CONTACTADMIN_EMAIL_TAKEN_EMAIL'	=> 'Cette adresse e-mail appartient à un membre : connectez-vous pour écrire à l’équipe.',
	'BRYXFR_CONTACTADMIN_USERNAME_TAKEN_USERNAME'	=> 'Ce nom appartient à un membre : choisissez-en un autre, ou connectez-vous.',
	'BRYXFR_CONTACTADMIN_TOO_MANY_ATTEMPTS'	=> 'Vous avez dépassé le nombre d’essais de la confirmation visuelle.',
	'BRYXFR_CONTACTADMIN_FILE'				=> 'Fichier',
	'BRYXFR_CONTACTADMIN_FILE_EXPLAIN'		=> 'Facultatif. Un fichier, de %s au plus, d’un type permis sur le forum.',
	'BRYXFR_CONTACTADMIN_COPY'				=> 'M’envoyer une copie de cet e-mail',

	'BRYXFR_CONTACTADMIN_NAME_LENGTH'		=> 'Votre nom doit compter entre %1$d et %2$d caractères.',
	'BRYXFR_CONTACTADMIN_SUBJECT_LENGTH'	=> 'Le sujet doit compter entre %1$d et %2$d caractères.',
	'BRYXFR_CONTACTADMIN_MESSAGE_LENGTH'	=> 'Le message doit compter entre %1$d et %2$d caractères.',
	'BRYXFR_CONTACTADMIN_REASON_MISSING'	=> 'Choisissez un motif dans la liste.',
	'BRYXFR_CONTACTADMIN_CONSENT_MISSING'	=> 'Cochez la case pour accepter la conservation de votre message et de vos coordonnées.',
	'BRYXFR_CONTACTADMIN_LIMIT'				=> array(
		1	=> 'Vous pouvez envoyer %d message par heure. Réessayez plus tard.',
		2	=> 'Vous pouvez envoyer %d messages par heure. Réessayez plus tard.',
	),

	'BRYXFR_CONTACTADMIN_METHOD_EMAIL'		=> 'E-mail',
	'BRYXFR_CONTACTADMIN_METHOD_PM'			=> 'Message privé',
	'BRYXFR_CONTACTADMIN_METHOD_TOPIC'		=> 'Sujet',
	'BRYXFR_CONTACTADMIN_PROBLEM_PM_OFF'	=> 'les messages privés sont désactivés sur le forum',
	'BRYXFR_CONTACTADMIN_PROBLEM_SENDER'	=> 'le compte d’envoi manque ou n’est pas valide',
	'BRYXFR_CONTACTADMIN_PROBLEM_RECIPIENT'	=> 'il n’y a aucun destinataire',
	'BRYXFR_CONTACTADMIN_PROBLEM_FORUM'		=> 'le forum manque ou n’accepte pas de messages',
));
