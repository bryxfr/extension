# Contact Admin (bryxfr/contactadmin)

Page de contact complète pour joindre l’équipe du forum, avec envoi par e-mail, message privé ou sujet, et journal des demandes.

Idée inspirée de l’extension GPL `rmcgirr83/contactadmin` ; le code est entièrement nouveau.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Envoi par e-mail : e-mails activés dans l’ACP.

## Installation

1. Copier l’extension dans `ext/bryxfr/contactadmin/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Contact Admin**.
3. ACP › Extensions › Bryxfr › Contact Admin : motifs, envoi, compte d’envoi, forum, conservation.

## Fonctionnement

- Page `/contactadmin` (`app.php/contactadmin` sans réécriture des adresses). Quand l’extension est utilisée (réglage « Utiliser cette page de contact »), le lien « Nous contacter » du pied de page et `memberlist.php?mode=contactadmin` y mènent.
- Invités : nom et adresse e-mail, saisie deux fois. Membres : nom et adresse de leur compte.
- Réglages facultatifs pour les invités : vérifier le nom (règles des noms d’utilisateur, nom non pris par un membre) et l’adresse e-mail (ni prise par un membre, ni bannie).
- Motif (si une liste est réglée), sujet (3 à 120 caractères), message (10 à 10 000 caractères), case de consentement liée à la politique de confidentialité (réglable).
- Confirmation visuelle avec le plugin anti-spam du forum : personne, invités (par défaut) ou tout le monde ; nombre d’essais par session réglable (0 pour aucune limite).
- Limite : 3 messages par heure par adresse IP ou par membre (réglable de 1 à 50).
- L’adresse e-mail d’un invité est vérifiée par phpBB (format, adresses bannies et, si activé, domaine).
- Les robots n’ont pas accès à la page.
- Avec l’envoi par e-mail, un membre peut cocher « M’envoyer une copie de cet e-mail ».
- Avec l’envoi par message privé ou en sujet et le réglage « Permettre un fichier », un fichier peut être joint par les utilisateurs qui ont le droit d’en joindre là (forum choisi : permissions « Peut joindre des fichiers » du forum et de l’utilisateur ; message privé : pièces jointes des messages privés activées et permission de l’utilisateur). Les extensions et la taille permises sont celles du forum. Le fichier appartient au compte d’envoi.
- Événement `bryxfr.contactadmin.submit_before` (`subject`, `message`, `is_guest`, `errors`) : une autre extension peut ajouter ses propres vérifications.

## Envoi

- **E-mail** (par défaut) : à tous les administrateurs, à l’adresse de contact du forum ou aux fondateurs, dans leur langue, avec « Répondre à » vers l’expéditeur.
- **Message privé** : envoyé par le compte d’envoi choisi aux administrateurs ou aux fondateurs.
- **Sujet** : publié par le compte d’envoi dans le forum choisi, approuvé d’office. Choisir un forum lisible par l’équipe seulement.
- Si le message privé ou le sujet ne peut pas être envoyé (compte ou forum invalide, messages privés désactivés, aucun destinataire), la demande part par e-mail et une ligne du journal des erreurs en donne la raison, au plus une fois par heure.
- Chaque demande est d’abord enregistrée : même non remise, elle reste lisible dans l’ACP.

## Journal des demandes

- ACP › Extensions › Bryxfr › Demandes de contact : date, sujet, motif, expéditeur, adresse e-mail et IP, mode d’envoi ou « Non remise » avec le lien vers le sujet créé, message dépliable, état ; filtres Toutes, Ouvertes, Répondues, Closes avec leur nombre ; suppression des demandes cochées.
- Suivi d’une demande : état, note de l’équipe (3 000 caractères au plus, visible seulement dans l’ACP), lien vers la réponse (adresse `http(s)://` ou chemin du forum commençant par `/`), date du suivi ; suppression de la demande. Suivis et suppressions sont inscrits au journal d’administration.
- Les demandes sont supprimées automatiquement après la durée de conservation (30 jours par défaut, 1 à 365), par une tâche cron quotidienne.

## Permissions et vie privée

- L’ACP demande la permission `a_board`.
- Sont conservés pour chaque demande : nom, adresse e-mail, adresse IP, motif, sujet et message, pendant la durée de conservation choisie.

## Noms

- Table `phpbb_bryxfr_contactadmin_requests`, réglages `bryxfr_contactadmin_*`, événement `bryxfr.contactadmin.submit_before`, réglage long `bryxfr_contactadmin_reasons`, route `bryxfr_contactadmin_form`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr, tâche cron `bryxfr.contactadmin.cron.purge`, modèle d’e-mail `language/{langue}/email/contactadmin.txt`.

## Désactivation et suppression des données

- La désactivation rend au forum son formulaire de contact. La suppression des données retire la table des demandes, les réglages et le module ACP.

## Limites

- Pas de fichier joint avec l’envoi par e-mail. Si un message privé ou un sujet ne peut pas être envoyé et que la demande part par e-mail, le fichier n’est pas transmis (il reste en pièce jointe orpheline, retirée par phpBB).
- Le texte du message privé ou du sujet est rédigé dans la langue de l’expéditeur.
- Le compte d’envoi doit être un membre actif ; un compte dédié (« Contact ») est conseillé.
