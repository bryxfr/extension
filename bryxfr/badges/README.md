# Badges and Levels (bryxfr/badges)

Donne aux membres des points selon leur participation, des niveaux de « Nouveau venu » à « Légende » et des badges pour leurs étapes, affichés dans les sujets, dans les profils et sur une page dédiée. Permet aussi aux membres de réagir aux messages avec six émojis, montre qui a réagi et met en avant les messages les plus appréciés des longs sujets.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/badges/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Badges and Levels**.
3. ACP › Général › Configuration du forum › Fonctionnalités du forum, sections **Badges et niveaux** et **Réactions** : réglages.

Après l’installation, la tâche planifiée compte les sujets de tous les membres (500 membres par passage). Tant que ce premier comptage n’est pas fini, personne n’est notifié d’un changement de niveau, pour ne pas notifier tout le forum à l’installation.

## Activer ou désactiver une fonction

- **Niveaux et badges** sur Non : les niveaux, les badges, leur page et leurs notifications disparaissent. Les points restent comptés, pour être justes si la fonction est remise en marche ; les niveaux passés entre-temps ne sont pas notifiés.
- **Réactions aux messages** sur Non : la barre, la liste, l’encadré des messages les plus appréciés et les nouvelles notifications disparaissent. Les réactions déjà données sont gardées et comptent toujours dans les points.

## Mise à jour depuis Reactions

Depuis la version 1.0.4, cette extension remplace `bryxfr/reactions`. Après la copie des fichiers, sauvegarder la base de données, puis désactiver et activer **Badges and Levels** seulement (sans « Supprimer les données »). Sur un forum qui n’avait que Reactions, activer simplement Badges and Levels.

Les réactions, réglages, permissions, notifications et préférences des membres sont repris, et Reactions disparaît de la liste des extensions installées. Son dossier peut ensuite être supprimé. Si Reactions était désactivée ou absente d’un forum qui avait déjà Badges and Levels, les réactions sont sur Non après la mise à jour.

## Points

- 1 point par message, d’après le compteur de messages de phpBB (forums qui comptent les messages).
- 2 points par sujet lancé et visible, dans un forum qui compte les messages (réglable de 0 à 100).
- 1 point par réaction reçue d’un autre membre sur un message visible (réglable de 0 à 100).

## Niveaux

| Niveau | À partir de |
|---|---|
| Nouveau venu | l’inscription |
| Membre actif | 10 points |
| Habitué | 50 points |
| Confirmé | 200 points |
| Expert | 1 000 points |
| Légende | 5 000 points |

Le niveau s’affiche sous le rang de l’auteur dans les sujets (désactivable) et dans le profil. Un membre qui atteint un niveau supérieur reçoit la notification « J’atteins un nouveau niveau » (désactivable dans son panneau de l’utilisateur). S’il active aussi l’e-mail pour cette notification, il reçoit un e-mail dans sa langue avec ses points et le lien vers la page des badges.

## Badges

- Messages : 1, 100, 500, 1 000 et 5 000 messages.
- Sujets : 10 et 50 sujets lancés.
- Réactions reçues : 10, 100 et 500 (affichés sur la page des badges seulement quand les réactions sont activées).
- Ancienneté : un, deux et cinq ans d’inscription.

Les badges obtenus s’affichent dans le profil. La page `/badges` (`app.php/badges` sans réécriture des adresses) explique les points, les niveaux et les badges, et montre à chaque membre sa progression.

## Réactions

- Six réactions : J’aime 👍, J’adore ❤️, Drôle 😂, Waouh 😮, Triste 😢 et En colère 😠. Un membre a au plus une réaction par message : il peut l’ajouter, la changer ou la retirer (un clic sur sa réaction la retire).
- Sous chaque message, une barre montre le nombre de chaque réaction ; au survol, les noms des derniers membres qui l’ont choisie. Le bouton **Réagir** ouvre le choix des émojis.
- Les réactions s’enregistrent sans recharger la page, par un formulaire (POST) : le focus reste sur le bouton utilisé et le résultat est annoncé aux lecteurs d’écran. Sans JavaScript, le formulaire fonctionne aussi et ramène au message. Un double clic ne change la réaction qu’une fois.
- **Qui a réagi ?** ouvre sous le message un panneau avec les derniers membres de chaque réaction, chargé à la première ouverture. Son lien mène à la liste complète, du plus récent au plus ancien, filtrable par réaction et paginée (50 par page). Adresse `/reactions/{id}` (`app.php/reactions/{id}` sans réécriture des adresses). Un seul panneau reste ouvert ; un clic ailleurs ou Échap le ferme.
- Sur la première page d’un sujet d’au moins 20 messages (réglable), un encadré **Messages les plus appréciés** liste, avec un extrait, les trois messages qui ont reçu le plus de réactions (réglable, au moins deux réactions par message). Les citations et le contenu masqué ne figurent pas dans l’extrait. La liste est gardée cinq minutes en cache et renouvelée à chaque réaction dans le sujet.
- L’auteur du message reçoit une notification « Quelqu’un a réagi à l’un de mes messages » (désactivable dans son panneau de l’utilisateur). Une seule notification par message : tant qu’elle n’est pas lue, elle est mise à jour avec les derniers membres et remonte en tête de liste ; une fois lue, seule une nouvelle réaction la renouvelle. Elle disparaît si toutes les réactions sont retirées, ou avec le message. L’auteur peut aussi la recevoir par courriel en l’activant dans ses préférences de notification.

### Règles

- Réservé aux membres inscrits ayant la permission `u_bryxfr_reactions`, jamais aux robots ni aux invités, ni pendant le test des permissions d’un autre membre.
- Pas de réaction à ses propres messages.
- Seulement sur les messages approuvés des forums lisibles. Dans un sujet ou un forum verrouillé, seuls les modérateurs du forum peuvent encore réagir.
- Limite de 30 réactions ajoutées, changées ou retirées par minute et par membre (réglable, 0 sans limite).
- Les compteurs et la liste restent visibles par tous ceux qui peuvent lire le message.
- Les réactions d’un message supprimé définitivement, des messages d’un sujet supprimé et d’un membre supprimé sont effacées avec eux.

### Permission

- `u_bryxfr_reactions` (onglet Divers des permissions utilisateur) : accordée à l’installation au groupe des utilisateurs inscrits et aux rôles « Fonctionnalités standard » et « Toutes les fonctionnalités ».

### Pour les autres extensions

L’événement `bryxfr.badges.reaction_after` est déclenché après chaque ajout, changement ou retrait, avec les variables `post_id`, `poster_id` (auteur du message), `user_id` (membre qui a réagi), `old` et `new` (type de réaction, vide quand il n’y en a pas).

## Compteurs

- Les compteurs sont gardés dans la table des utilisateurs : rien n’est recompté à l’affichage.
- Une réaction est comptée dès qu’elle est ajoutée ou retirée, via l’événement `bryxfr.badges.reaction_after`.
- Les sujets lancés et les réactions reçues des membres concernés sont recomptés exactement à chaque changement : nouveau sujet ; messages ou sujets supprimés, approuvés, désapprouvés, supprimés de façon réversible ou restaurés ; changement d’auteur par un modérateur ; messages déplacés, scindés ou fusionnés. Les niveaux sont vérifiés au passage, ce qui notifie aussi un membre dont le message vient d’être approuvé.
- Chaque nuit, la tâche planifiée recompte tous les membres (500 par passage) puis met les niveaux à jour.

## Noms

- Colonnes `user_bryxfr_badges_topics`, `user_bryxfr_badges_reactions` et `user_bryxfr_badges_level` de la table des utilisateurs, route `bryxfr_badges_page`, réglages `bryxfr_badges_post_level`, `bryxfr_badges_topic_points`, `bryxfr_badges_reaction_points`, `bryxfr_badges_ready`, `bryxfr_badges_resync_from` et `bryxfr_badges_resync_last`, tâche planifiée `bryxfr.badges.cron.resync`, notification `bryxfr.badges.notification.type.level`, interrupteur `bryxfr_badges_enabled`.
- Réactions : table `phpbb_bryxfr_reactions`, routes `bryxfr_badges_reactions_react` (`/reactions/{id}/react`, POST) et `bryxfr_badges_reactions_who`, réglages `bryxfr_reactions_enabled`, `bryxfr_reactions_top_posts`, `bryxfr_reactions_top_count` et `bryxfr_reactions_rate`, permission `u_bryxfr_reactions`, notification `bryxfr.badges.notification.type.reaction`, entrées de cache `_bryxfr_reactions_*`. Les noms `bryxfr_reactions` viennent de l’ancienne extension et sont gardés pour ne perdre aucune donnée.

## Désactivation et suppression des données

- La désactivation retire les niveaux, les badges, la page, les réactions et les notifications. La suppression des données retire les colonnes, **toutes les réactions**, la permission, les réglages, les notifications, les préférences de notification des membres et les e-mails de notification gardés par phpBB.

## Limites

- Les changements faits pendant que l’extension est désactivée, ou par un outil qui ne passe pas par les fonctions de phpBB, ne sont rattrapés qu’au recompte de la nuit.
- Le lien de l’e-mail suit l’adresse `/badges` de l’extension.
- La barre s’affiche dans les styles basés sur prosilver ; un style très différent peut demander une adaptation de la feuille de style.
