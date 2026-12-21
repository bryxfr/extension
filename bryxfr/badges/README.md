# Badges and Levels (bryxfr/badges)

Donne aux membres des points selon leur participation, des niveaux de « Nouveau venu » à « Légende » et des badges pour leurs étapes, affichés dans les sujets, dans les profils et sur une page dédiée.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Facultatif : l’extension Reactions (`bryxfr/reactions`) pour compter les réactions reçues.

## Installation

1. Copier l’extension dans `ext/bryxfr/badges/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Badges and Levels**.
3. ACP › Général › Configuration du forum › Fonctionnalités du forum, section **Badges et niveaux** : réglages.

Après l’installation, la tâche planifiée compte les sujets de tous les membres (500 membres par passage). Tant que ce premier comptage n’est pas fini, personne n’est notifié d’un changement de niveau, pour ne pas notifier tout le forum à l’installation.

## Points

- 1 point par message, d’après le compteur de messages de phpBB (forums qui comptent les messages).
- 2 points par sujet lancé (réglable de 0 à 100).
- 1 point par réaction reçue d’un autre membre (réglable de 0 à 100), seulement quand l’extension Reactions est activée.

## Niveaux

| Niveau | À partir de |
|---|---|
| Nouveau venu | l’inscription |
| Membre actif | 10 points |
| Habitué | 50 points |
| Confirmé | 200 points |
| Expert | 1 000 points |
| Légende | 5 000 points |

Le niveau s’affiche sous le rang de l’auteur dans les sujets (désactivable) et dans le profil. Un membre qui atteint un niveau supérieur reçoit la notification « J’atteins un nouveau niveau » (désactivable dans son panneau de l’utilisateur).

## Badges

- Messages : 1, 100, 500, 1 000 et 5 000 messages.
- Sujets : 10 et 50 sujets lancés.
- Réactions reçues : 10, 100 et 500 (affichés seulement quand l’extension Reactions est activée).
- Ancienneté : un, deux et cinq ans d’inscription.

Les badges obtenus s’affichent dans le profil. La page `/badges` (`app.php/badges` sans réécriture des adresses) explique les points, les niveaux et les badges, et montre à chaque membre sa progression.

## Compteurs

- Les compteurs sont gardés dans la table des utilisateurs : rien n’est recompté à l’affichage.
- Un sujet est compté dès qu’il est publié et visible ; une réaction dès qu’elle est ajoutée ou retirée, via l’événement `bryxfr.reactions.reaction_after` de l’extension Reactions (aucune dépendance : sans elle, l’événement n’arrive jamais).
- Chaque nuit, la tâche planifiée recompte les sujets visibles de chaque membre, ce qui corrige les suppressions, les déplacements, les approbations et les changements de visibilité, puis met les niveaux à jour.

## Noms

- Colonnes `user_bryxfr_badges_topics`, `user_bryxfr_badges_reactions` et `user_bryxfr_badges_level` de la table des utilisateurs, route `bryxfr_badges_page`, réglages `bryxfr_badges_post_level`, `bryxfr_badges_topic_points`, `bryxfr_badges_reaction_points`, `bryxfr_badges_ready`, `bryxfr_badges_resync_from` et `bryxfr_badges_resync_last`, tâche planifiée `bryxfr.badges.cron.resync`, notification `bryxfr.badges.notification.type.level`.

## Désactivation et suppression des données

- La désactivation retire les niveaux, les badges, la page et les notifications. La suppression des données retire les colonnes, les réglages et les notifications.

## Limites

- Les réactions reçues avant l’installation, ou pendant que l’extension est désactivée, ne sont pas comptées.
- Les réactions retirées avec un message supprimé ne sont pas décomptées.
