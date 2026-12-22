# Journal des modifications

## 1.0.4

- Badges and Levels reprend l’extension Reactions 1.0.2, avec toutes ses fonctions (issue #71).
- Données conservées : réactions, réglages, permission `u_bryxfr_reactions`, notifications et préférences des membres, adresses `/reactions/{id}`. L’ancienne extension est retirée de la liste des extensions installées et ne peut plus être activée.
- À faire après la mise à jour : désactiver puis activer Badges and Levels dans l’ACP. D’ici là, l’ancienne extension continue de fonctionner.
- Nouveaux réglages « Niveaux et badges » et « Réactions aux messages » : chaque fonction s’active ou se désactive séparément. À la mise à jour, les réactions restent comme elles étaient : actives si Reactions était activée, désactivées sinon. Elles sont actives sur une nouvelle installation.
- Les réactions reçues restent recomptées quand les réactions sont désactivées.
- L’événement pour les autres extensions s’appelle `bryxfr.badges.reaction_after` (avant : `bryxfr.reactions.reaction_after`).
- Suppression des données étendue aux réactions ; elle vide aussi le cache du forum.
- Migrations `v104_reactions` et `v104_merge`.

## 1.0.3

- Requête de suppression des e-mails de notification écrite selon les règles d’EPV (avertissement « potential SQL injection » levé ; la valeur était déjà un entier).

## 1.0.2

- Compteurs recomptés exactement à chaque changement qui les touche : nouveau sujet, messages et sujets supprimés, approuvés, désapprouvés, supprimés de façon réversible ou restaurés, changement d’auteur, messages déplacés, scindés ou fusionnés. La tâche planifiée recompte toujours chaque jour tous les membres.
- Sujets lancés comptés seulement dans les forums qui comptent les messages, comme les messages eux-mêmes.
- Réactions reçues recomptées d’après l’extension Reactions quand elle est activée (messages visibles, hors réactions à ses propres messages) : les réactions antérieures à l’installation et celles des messages supprimés sont maintenant justes.
- Un membre dont le message est approuvé plus tard est notifié s’il change de niveau.
- E-mail « Vous passez au niveau … » pour les membres qui l’activent dans leurs préférences de notification, écrit dans la langue du membre, avec ses points et le lien vers la page des badges.
- Correction : la suppression des données retire aussi les e-mails de notification déjà envoyés gardés par phpBB.
- Migration `v101` : un recompte complet après la mise à jour, sans notifier les niveaux qu’il change.

## 1.0.1

- La suppression des données efface aussi les préférences de notification des membres pour le type de l’extension (issue #22).

## 1.0.0

- Points selon les messages, les sujets lancés et, avec l’extension Reactions, les réactions reçues ; points par sujet et par réaction réglables.
- Six niveaux de « Nouveau venu » à « Légende », affichés sous le rang dans les sujets (désactivable) et dans les profils.
- Treize badges (messages, sujets, réactions, ancienneté) dans les profils.
- Page `/badges` avec les règles, les niveaux, les badges et la progression du membre.
- Notification à l’atteinte d’un nouveau niveau, jamais pendant le premier comptage.
- Compteurs gardés dans la table des utilisateurs et recomptage nocturne des sujets par lots.
