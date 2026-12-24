<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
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
	'BRYXFR_AIASSISTANT_ABOUT'			=> 'À propos de l’assistant IA',
	'BRYXFR_AIASSISTANT_BADGE'			=> 'IA',
	'BRYXFR_AIASSISTANT_BADGE_EXPLAIN'	=> 'Message écrit par une intelligence artificielle',
	'BRYXFR_AIASSISTANT_NOTICE_TALK'	=> 'Dans ce forum, une intelligence artificielle répond aux messages des membres de 18 ans ou plus.',
	'BRYXFR_AIASSISTANT_NOTICE_ANSWERS'	=> 'Dans ce forum, une intelligence artificielle peut répondre aux membres de 18 ans ou plus : écrivez %s dans votre message pour l’appeler.',

	'BRYXFR_AIASSISTANT_WRITING'			=> 'L’assistant écrit sa réponse. Vous pouvez quitter cette page : la réponse sera publiée dans ce sujet.',
	'BRYXFR_AIASSISTANT_READING'			=> 'L’assistant lit ce sujet. S’il peut vous aider, sa réponse sera publiée ici.',
	'BRYXFR_AIASSISTANT_LATER'				=> 'L’assistant n’est pas disponible pour le moment. Sa réponse sera publiée dans ce sujet dès que possible.',
	'BRYXFR_AIASSISTANT_FAILED'				=> 'L’assistant n’a pas pu répondre à ce message. Pour réessayer, écrivez un nouveau message.',
	'BRYXFR_AIASSISTANT_BUDGET'				=> 'L’assistant a atteint sa limite du mois avant de pouvoir répondre à ce message.',
	'BRYXFR_AIASSISTANT_READY'				=> 'L’assistant a répondu.',
	'BRYXFR_AIASSISTANT_SHOW_ANSWER'		=> 'Voir la réponse',
	'BRYXFR_AIASSISTANT_READ_CONDITIONS'	=> 'Lire les conditions',

	'BRYXFR_AIASSISTANT_OBJECTION_PERMISSION'	=> 'Vous n’avez pas l’autorisation de discuter avec l’assistant.',
	'BRYXFR_AIASSISTANT_OBJECTION_MINOR'		=> 'L’assistant est réservé aux personnes de 18 ans ou plus : il ne peut pas vous répondre.',
	'BRYXFR_AIASSISTANT_OBJECTION_CONDITIONS'	=> 'L’assistant ne peut pas encore vous répondre : vous devez d’abord accepter ses conditions.',
	'BRYXFR_AIASSISTANT_OBJECTION_OFFER'		=> 'L’assistant peut répondre à votre sujet si vous acceptez ses conditions.',
	'BRYXFR_AIASSISTANT_OBJECTION_LIMIT'		=> array(
		1	=> 'Vous avez atteint la limite d’un message par jour pour l’assistant. Réessayez plus tard.',
		2	=> 'Vous avez atteint la limite de %d messages par jour pour l’assistant. Réessayez plus tard.',
	),

	'BRYXFR_AIASSISTANT_ANSWER_NOTE'	=> 'Réponse écrite par une intelligence artificielle : vérifiez-la avant de vous y fier.',
	'BRYXFR_AIASSISTANT_TOPIC_NOTE'		=> 'Sujet écrit par une intelligence artificielle.',
	'BRYXFR_AIASSISTANT_SOURCES'		=> 'Sources',
	'BRYXFR_AIASSISTANT_UNUSABLE'		=> 'La réponse n’a pas la forme attendue.',
	'BRYXFR_AIASSISTANT_NO_ACCOUNT'		=> 'Le compte de l’assistant n’existe plus.',

	'BRYXFR_AIASSISTANT_WHAT'			=> 'Ce que fait l’assistant',
	'BRYXFR_AIASSISTANT_WHAT_EXPLAIN'	=> '%1$s n’est pas une personne : c’est une intelligence artificielle, qui utilise %2$s, un modèle de la société Anthropic. Dans certains forums, elle discute avec les membres, répond à leurs sujets, même sans être appelée, et écrit des sujets. Dans les sujets, ses messages portent la mention « IA ».',
	'BRYXFR_AIASSISTANT_MISTAKES'		=> 'L’assistant peut se tromper : vérifiez ce qu’il écrit. Pour une question de santé, de droit ou d’argent, consultez un professionnel.',
	'BRYXFR_AIASSISTANT_ADULTS'			=> 'Réservé aux adultes',
	'BRYXFR_AIASSISTANT_ADULTS_EXPLAIN'	=> 'Sur %s, l’assistant est réservé aux personnes de 18 ans ou plus. Il ne répond qu’aux membres qui ont accepté les conditions de cette page, et ne lit que leurs messages.',

	'BRYXFR_AIASSISTANT_DATA'			=> 'Vos données',
	'BRYXFR_AIASSISTANT_DATA_SENT'		=> 'Pour vous répondre, l’assistant envoie à Anthropic le titre du sujet, ceux de sujets proches des forums ouverts à tous, vos messages dans ce sujet et ceux des autres membres qui ont accepté ces conditions. Il peut y ajouter des extraits de messages que ces membres ont publiés dans les forums ouverts à tous.',
	'BRYXFR_AIASSISTANT_DATA_NOT_SENT'	=> 'Il n’envoie ni votre nom d’utilisateur, ni votre adresse e-mail, ni votre adresse IP, ni vos messages privés.',
	'BRYXFR_AIASSISTANT_DATA_PLACE'		=> 'Anthropic conserve ces données aux États-Unis, selon ses propres règles.',
	'BRYXFR_AIASSISTANT_DATA_POLICY'	=> 'Lire la politique de confidentialité d’Anthropic',
	'BRYXFR_AIASSISTANT_DATA_ADVICE'	=> 'N’écrivez pas d’informations personnelles dans vos messages : elles seraient envoyées avec le reste.',

	'BRYXFR_AIASSISTANT_CHOICE'			=> 'Votre accord',
	'BRYXFR_AIASSISTANT_CHOICE_EXPLAIN'	=> array(
		1	=> 'L’assistant vous répondra si vous acceptez les deux points ci-dessous. Il répond à un message par jour et par membre. Vous pourrez retirer votre accord sur cette page à tout moment.',
		2	=> 'L’assistant vous répondra si vous acceptez les deux points ci-dessous. Il répond à %d messages au maximum par jour et par membre. Vous pourrez retirer votre accord sur cette page à tout moment.',
	),
	'BRYXFR_AIASSISTANT_I_AM_ADULT'		=> 'J’ai 18 ans ou plus.',
	'BRYXFR_AIASSISTANT_I_AGREE'		=> 'J’accepte que mes messages soient envoyés à Anthropic, aux États-Unis, comme indiqué ci-dessus.',
	'BRYXFR_AIASSISTANT_ACCEPT'			=> 'Accepter',
	'BRYXFR_AIASSISTANT_ACCEPTED'		=> 'Vous avez accepté ces conditions. Si vous retirez votre accord, l’assistant ne vous répondra plus et ne lira plus vos messages.',
	'BRYXFR_AIASSISTANT_WITHDRAW'		=> 'Retirer mon accord',
	'BRYXFR_AIASSISTANT_CHECK_BOTH'		=> 'Cochez les deux cases pour accepter les conditions.',
));
