# Activity Overview (bryxfr/activity24hours)

Bloc « Activité au cours des dernières 24 heures » (ou de la période choisie) sur l’index du forum : combien d’utilisateurs sont passés, ce qui a été écrit, le record, et qui est passé.

Idée inspirée de l’extension GPL `rmcgirr83/activity24hours` ; le code est entièrement nouveau.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/activity24hours/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Activity Overview**.
3. ACP › Configuration générale › Paramètres du forum, section **Aperçu de l’activité** : durée et unité de la période.

## Fonctionnement

- Le bloc s’affiche sous les statistiques de l’index, pour les utilisateurs qui ont la permission **Peut voir l’aperçu de l’activité** (onglet Divers des permissions utilisateur).
- Le bloc reprend, dans l’ordre :
  1. le total des utilisateurs en ligne sur la période, détaillé en membres enregistrés, membres invisibles, robots et invités ;
  2. les nouveaux membres (comptes actifs), messages et sujets approuvés de la période ;
  3. le record d’utilisateurs en ligne sur la période, avec sa date ;
  4. la liste des utilisateurs connectés sur la période : membres puis robots, triés par nom, avec la couleur de leur groupe.
- Membres et robots actifs : leur dernière visite ou une session encore ouverte tombe dans la période. Au-delà de 200 noms, les suivants sont comptés (« et N autres »).
- Membres invisibles : comptés pour tous ; leur nom, en italique, n’est affiché qu’aux utilisateurs qui ont la permission phpBB **Peut voir les utilisateurs invisibles** (`u_viewonline`), et à eux-mêmes.
- Invités : adresses IP distinctes des sessions d’invités encore enregistrées sur la période.
- Record : plus grand nombre de membres, robots et invités actifs sur une période ; il repart de zéro quand la durée de la période change.
- Période : 24 heures par défaut, réglable en heures, jours ou semaines, 31 jours au plus (7 jours pour un bloc « Activité au cours des 7 derniers jours »).

## Performances

- Les chiffres sont calculés au plus une fois toutes les cinq minutes et gardés en cache ; rien n’est calculé pour un utilisateur qui n’a pas la permission.
- Messages, sujets et membres sont comptés à partir d’un repère d’identifiant trouvé par recherche dichotomique sur la clé primaire, sans parcourir toute la table.
- La migration ajoute un index `bryxfr_a24h_lastvisit` sur `users.user_lastvisit`, retiré à la suppression des données.

## Permissions et vie privée

- `u_bryxfr_activity24hours_view` : accordée à l’installation aux rôles « Fonctionnalités standards » et « Toutes les fonctionnalités » et au groupe des utilisateurs inscrits. À donner aux invités si le bloc doit être public.
- Les membres invisibles restent invisibles pour ceux qui ne peuvent pas les voir.

## Noms

- Réglages `bryxfr_activity24hours_period`, `bryxfr_activity24hours_unit`, `bryxfr_activity24hours_record`, `bryxfr_activity24hours_record_time` et `bryxfr_activity24hours_record_period`, permission `u_bryxfr_activity24hours_view`, index `bryxfr_a24h_lastvisit`, entrée de cache `_bryxfr_activity24hours`.

## Désactivation et suppression des données

- La désactivation retire le bloc. La suppression des données retire les réglages, le record, la permission et l’index.

## Limites

- phpBB supprime les sessions d’invités à leur expiration : seuls les invités dont la session est encore conservée sont comptés.
- Le comptage suppose que les identifiants des messages, sujets et membres croissent avec leur date, ce qui est le cas sur un forum. Après une importation qui crée des messages anciens avec de nouveaux identifiants, les chiffres peuvent être approximatifs pendant une période.
- Les chiffres peuvent avoir jusqu’à cinq minutes de retard.
