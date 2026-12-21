# Contact Admin (bryxfr/contactadmin)

Page de contact complète pour joindre l’équipe du forum, avec envoi par e-mail, message privé ou sujet, et journal des demandes.

Idée inspirée de l’extension GPL `rmcgirr83/contactadmin` ; le code est entièrement nouveau.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Envoi par e-mail : e-mails activés dans l’ACP.

## Installation

1. Copier l’extension dans `ext/bryxfr/contactadmin/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Contact Admin**.
3. ACP › Extensions › Contact Admin › Réglages : motifs, envoi, compte d’envoi, forum, conservation.

## Fonctionnement

- Page `/contactadmin` (`app.php/contactadmin` sans réécriture des adresses). Quand l’extension est utilisée (réglage « Utiliser cette page de contact »), le lien « Nous contacter » du pied de page et `memberlist.php?mode=contactadmin` y mènent.
- Invités : nom et adresse e-mail. Membres : nom et adresse de leur compte.
- Motif (si une liste est réglée), sujet (3 à 120 caractères), message (10 à 10 000 caractères), case de consentement liée à la politique de confidentialité (réglable).
- Confirmation visuelle avec le plugin anti-spam du forum : personne, invités (par défaut) ou tout le monde.
- Limite : 3 messages par heure par adresse IP ou par membre (réglable de 1 à 50).
- L’adresse e-mail d’un invité est vérifiée par phpBB (format, adresses bannies et, si activé, domaine).
- Les robots n’ont pas accès à la page.

## Envoi

- **E-mail** (par défaut) : à tous les administrateurs, à l’adresse de contact du forum ou aux fondateurs, dans leur langue, avec « Répondre à » vers l’expéditeur.
- **Message privé** : envoyé par le compte d’envoi choisi aux administrateurs ou aux fondateurs.
- **Sujet** : publié par le compte d’envoi dans le forum choisi, approuvé d’office. Choisir un forum lisible par l’équipe seulement.
- Si le message privé ou le sujet ne peut pas être envoyé (compte ou forum invalide, messages privés désactivés, aucun destinataire), la demande part par e-mail et une ligne du journal des erreurs en donne la raison, au plus une fois par heure.
- Chaque demande est d’abord enregistrée : même non remise, elle reste lisible dans l’ACP.

## Journal des demandes

- ACP › Extensions › Contact Admin › Demandes : date, sujet, motif, expéditeur, adresse e-mail et IP, mode d’envoi ou « Non remise », message dépliable ; suppression des demandes cochées.
- Les demandes sont supprimées automatiquement après la durée de conservation (30 jours par défaut, 1 à 365), par une tâche cron quotidienne.

## Permissions et vie privée

- L’ACP demande la permission `a_board`.
- Sont conservés pour chaque demande : nom, adresse e-mail, adresse IP, motif, sujet et message, pendant la durée de conservation choisie.

## Noms

- Table `phpbb_bryxfr_contactadmin_requests`, réglages `bryxfr_contactadmin_*`, réglage long `bryxfr_contactadmin_reasons`, route `bryxfr_contactadmin_form`, module ACP `ACP_BRYXFR_CONTACTADMIN`, tâche cron `bryxfr.contactadmin.cron.purge`, modèle d’e-mail `language/{langue}/email/contactadmin.txt`.

## Désactivation et suppression des données

- La désactivation rend au forum son formulaire de contact. La suppression des données retire la table des demandes, les réglages et le module ACP.

## Limites

- Pas de pièce jointe dans la version 1.0.0.
- Le texte du message privé ou du sujet est rédigé dans la langue de l’expéditeur.
- Le compte d’envoi doit être un membre actif ; un compte dédié (« Contact ») est conseillé.
