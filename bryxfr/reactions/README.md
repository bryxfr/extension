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
- Les réactions s’enregistrent sans recharger la page. Sans JavaScript, les liens fonctionnent aussi et ramènent au message.
- **Qui a réagi ?** ouvre la liste des membres, du plus récent au plus ancien, filtrable par réaction et paginée (50 par page). Adresse `/reactions/{id}` (`app.php/reactions/{id}` sans réécriture des adresses).
- Sur la première page d’un sujet d’au moins 20 messages (réglable), un encadré **Messages les plus appréciés** liste les trois messages qui ont reçu le plus de réactions (réglable). La liste est gardée cinq minutes en cache et renouvelée à chaque réaction dans le sujet.
- L’auteur du message reçoit une notification « Quelqu’un a réagi à l’un de mes messages » (désactivable dans son panneau de l’utilisateur). Une seule notification par message, renouvelée à chaque réaction avec les derniers membres ; elle disparaît si toutes les réactions sont retirées.

## Règles

- Réservé aux membres inscrits ayant la permission `u_bryxfr_reactions`, jamais aux robots ni aux invités.
- Pas de réaction à ses propres messages.
- Seulement sur les messages approuvés des forums lisibles. Dans un sujet ou un forum verrouillé, seuls les modérateurs du forum peuvent encore réagir.
- Limite de 30 réactions ajoutées, changées ou retirées par minute et par membre (réglable, 0 sans limite).
- Les compteurs et la liste restent visibles par tous ceux qui peuvent lire le message.

## Permissions

- `u_bryxfr_reactions` (onglet Divers des permissions utilisateur) : accordée à l’installation au groupe des utilisateurs inscrits et aux rôles « Fonctionnalités standard » et « Toutes les fonctionnalités ».

## Pour les autres extensions

L’événement `bryxfr.reactions.reaction_after` est déclenché après chaque ajout, changement ou retrait, avec les variables `post_id`, `poster_id` (auteur du message), `user_id` (membre qui a réagi), `old` et `new` (type de réaction, vide quand il n’y en a pas). Une extension comme Badges peut ainsi compter les réactions reçues sans dépendre de celle-ci.

## Noms

- Table `phpbb_bryxfr_reactions`, routes `bryxfr_reactions_react` et `bryxfr_reactions_who`, réglages `bryxfr_reactions_top_posts`, `bryxfr_reactions_top_count` et `bryxfr_reactions_rate`, permission `u_bryxfr_reactions`, notification `bryxfr.reactions.notification.type.reaction`, entrées de cache `_bryxfr_reactions_*`.

## Suppressions

- Les réactions d’un message supprimé définitivement, des messages d’un sujet supprimé et d’un membre supprimé sont effacées avec eux.

## Désactivation et suppression des données

- La désactivation retire la barre, la liste et les notifications. La suppression des données retire la table, les réglages, la permission et les notifications.

## Limites

- Les réactions ne sont pas envoyées par courriel.
- La barre s’affiche dans les styles basés sur prosilver ; un style très différent peut demander une adaptation de la feuille de style.
