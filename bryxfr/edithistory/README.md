# Edit History (bryxfr/edithistory)

Garde les versions précédentes des messages modifiés, montre les différences entre deux versions et permet aux modérateurs de restaurer une ancienne version.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/edithistory/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Edit History**.
3. ACP › Général › Configuration du forum › Paramètres des messages, section **Historique des modifications** : réglages.

## Fonctionnement

- À chaque modification qui change le texte, le titre ou les options de mise en forme d’un message (BBCode, smileys, liens automatiques), la version remplacée est enregistrée avec sa date, son auteur, la date du remplacement et la personne qui l’a remplacée. Une modification qui ne change que d’autres options (signature, notification…) n’est pas enregistrée.
- Sur un message qui a des versions précédentes, un bouton **Historique des modifications** apparaît avec le nombre de versions.
- La page `/edithistory/{id}` (`app.php/edithistory/{id}` sans réécriture des adresses) liste la version actuelle puis les précédentes, de la plus récente à la plus ancienne. Pour chacune, le volet « Changements apportés par la version suivante » montre les différences mot à mot (texte retiré barré sur fond rouge, texte ajouté sur fond vert).
- **Restaurer cette version** remplace le texte et le titre du message par ceux de la version choisie, comme une modification ordinaire : la version actuelle reste dans l’historique, la raison « Version du … restaurée » est affichée, les pièces jointes et la visibilité du message ne changent pas.
- Si le message a été modifié pendant la lecture de l’historique, la restauration est refusée et la page doit être relue. Restaurer une version identique à la version actuelle ne crée pas de nouvelle modification.
- Quand le modérateur n’est pas l’auteur du message, phpBB ajoute la restauration au journal de modération, comme toute modification.
- La page d’historique n’est pas indexée par les moteurs de recherche.

## Réglages

- **Les auteurs peuvent lire l’historique de leurs messages** (non par défaut) : lecture seule, sans restauration.
- **Versions conservées par message** (25 par défaut) : les plus anciennes sont supprimées au-delà.
- **Conserver les versions**, en jours (0 par défaut, sans limite) : une tâche planifiée supprime une fois par jour les versions remplacées depuis plus longtemps. Elle supprime aussi les versions des messages qui n’existent plus.

## Permissions

- Lecture : modérateurs ayant `m_edit` dans le forum du message, et l’auteur si le réglage le permet. Le forum doit rester lisible (`f_read`, mot de passe du forum) ; un message non approuvé ou supprimé n’est lisible qu’avec `m_approve`, sauf pour son auteur quand le forum lui affiche ses messages en attente.
- Restauration : `m_edit` dans le forum, plus `m_lock` si la modification du message est verrouillée, jamais pendant le test des permissions d’un autre membre.
- Les robots n’ont jamais accès à l’historique.
- Aucune nouvelle permission n’est ajoutée.

## Noms

- Table `phpbb_bryxfr_edithistory`, routes `bryxfr_edithistory_view` et `bryxfr_edithistory_restore`, réglages `bryxfr_edithistory_author`, `bryxfr_edithistory_max`, `bryxfr_edithistory_days` et `bryxfr_edithistory_purge_last`, tâche planifiée `bryxfr.edithistory.cron.purge`.

## Suppression des messages

- Les versions d’un message supprimé définitivement, ou d’un sujet supprimé, sont effacées avec lui. Un message supprimé de façon réversible garde son historique.

## Désactivation et suppression des données

- La désactivation retire le bouton et la page ; les versions restent en base. La suppression des données retire la table et les réglages.

## Limites

- Seules les modifications faites après l’installation sont enregistrées.
- Les pièces jointes et les sondages ne sont pas versionnés.
- Pour un très long texte, la comparaison se fait ligne par ligne, ou en bloc au-delà d’une certaine taille, afin de garder la page rapide.
