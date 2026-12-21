# Reactions (bryxfr/reactions)

Permet aux membres de réagir aux messages avec six émojis, montre qui a réagi et met en avant les messages les plus appréciés des longs sujets.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/reactions/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Reactions**.
3. ACP › Général › Configuration du forum › Fonctionnalités du forum, section **Réactions** : réglages.

## Fonctionnement

- Six réactions : J’aime 👍, J’adore ❤️, Drôle 😂, Waouh 😮, Triste 😢 et En colère 😠. Un membre a au plus une réaction par message : il peut l’ajouter, la changer ou la retirer (un clic sur sa réaction la retire).
- Sous chaque message, une barre montre le nombre de chaque réaction ; au survol, les noms des derniers membres qui l’ont choisie. Le bouton **Réagir** ouvre le choix des émojis.
- Les réactions s’enregistrent sans recharger la page, par un formulaire (POST) : le focus reste sur le bouton utilisé et le résultat est annoncé aux lecteurs d’écran. Sans JavaScript, le formulaire fonctionne aussi et ramène au message. Un double clic ne change la réaction qu’une fois.
- **Qui a réagi ?** ouvre sous le message un panneau avec les derniers membres de chaque réaction, chargé à la première ouverture. Son lien mène à la liste complète, du plus récent au plus ancien, filtrable par réaction et paginée (50 par page). Adresse `/reactions/{id}` (`app.php/reactions/{id}` sans réécriture des adresses). Un seul panneau reste ouvert ; un clic ailleurs ou Échap le ferme.
- Sur la première page d’un sujet d’au moins 20 messages (réglable), un encadré **Messages les plus appréciés** liste, avec un extrait, les trois messages qui ont reçu le plus de réactions (réglable, au moins deux réactions par message). Les citations et le contenu masqué ne figurent pas dans l’extrait. La liste est gardée cinq minutes en cache et renouvelée à chaque réaction dans le sujet.
- L’auteur du message reçoit une notification « Quelqu’un a réagi à l’un de mes messages » (désactivable dans son panneau de l’utilisateur). Une seule notification par message : tant qu’elle n’est pas lue, elle est mise à jour avec les derniers membres et remonte en tête de liste ; une fois lue, seule une nouvelle réaction la renouvelle. Elle disparaît si toutes les réactions sont retirées, ou avec le message. L’auteur peut aussi la recevoir par courriel en l’activant dans ses préférences de notification.

## Règles

- Réservé aux membres inscrits ayant la permission `u_bryxfr_reactions`, jamais aux robots ni aux invités, ni pendant le test des permissions d’un autre membre.
- Pas de réaction à ses propres messages.
- Seulement sur les messages approuvés des forums lisibles. Dans un sujet ou un forum verrouillé, seuls les modérateurs du forum peuvent encore réagir.
- Limite de 30 réactions ajoutées, changées ou retirées par minute et par membre (réglable, 0 sans limite).
- Les compteurs et la liste restent visibles par tous ceux qui peuvent lire le message.

## Permissions

- `u_bryxfr_reactions` (onglet Divers des permissions utilisateur) : accordée à l’installation au groupe des utilisateurs inscrits et aux rôles « Fonctionnalités standard » et « Toutes les fonctionnalités ».

## Pour les autres extensions

L’événement `bryxfr.reactions.reaction_after` est déclenché après chaque ajout, changement ou retrait, avec les variables `post_id`, `poster_id` (auteur du message), `user_id` (membre qui a réagi), `old` et `new` (type de réaction, vide quand il n’y en a pas). Une extension comme Badges peut ainsi compter les réactions reçues sans dépendre de celle-ci.

## Noms

- Table `phpbb_bryxfr_reactions`, routes `bryxfr_reactions_react` (`/reactions/{id}/react`, POST) et `bryxfr_reactions_who`, réglages `bryxfr_reactions_top_posts`, `bryxfr_reactions_top_count` et `bryxfr_reactions_rate`, permission `u_bryxfr_reactions`, notification `bryxfr.reactions.notification.type.reaction`, entrées de cache `_bryxfr_reactions_*`.

## Suppressions

- Les réactions d’un message supprimé définitivement, des messages d’un sujet supprimé et d’un membre supprimé sont effacées avec eux.

## Désactivation et suppression des données

- La désactivation retire la barre, la liste et les notifications. La suppression des données retire la table, les réglages, la permission, les notifications, les préférences de notification des membres et les courriels de notification gardés par phpBB.

## Limites

- La barre s’affiche dans les styles basés sur prosilver ; un style très différent peut demander une adaptation de la feuille de style.
