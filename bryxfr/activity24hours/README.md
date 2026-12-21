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
- Invités : visiteurs distincts de la période, d’après les visites que l’extension enregistre elle-même. Un invité n’est connu que par une clé anonyme de 8 caractères tirée de son adresse et de son navigateur avec un sel changé chaque jour : ni l’adresse ni le navigateur ne sont enregistrés, et un invité revenu un autre jour compte une fois par jour.
- Visites : une ligne par visiteur, écrite à l’affichage d’une page puis mise à jour au plus toutes les 15 minutes ; les appels qui ne sont pas une navigation (scripts, préchargements) sont ignorés. Les visites plus anciennes que la période sont retirées une fois par jour.
- Record : plus grand nombre de membres, robots et invités actifs sur une période, pris dans un historique qui garde le plus grand total de chaque heure, par durée de période, pendant six semaines. Revenir à une durée déjà utilisée retrouve son record.
- Période : 24 heures par défaut, réglable en heures, jours ou semaines, 31 jours au plus (7 jours pour un bloc « Activité au cours des 7 derniers jours »).

## Performances

- Les chiffres sont recalculés en arrière-plan par la tâche planifiée de phpBB `bryxfr.activity24hours.cron.task.refresh` : toutes les 5 minutes pour une période d’un jour, moins souvent pour une longue période (une heure au plus). L’index les lit dans le cache et ne les calcule lui-même que s’ils manquent (cache vidé, tâches planifiées arrêtées).
- Messages, sujets et membres sont comptés à partir d’un repère d’identifiant trouvé par recherche dichotomique sur la clé primaire, sans parcourir toute la table.
- La migration ajoute un index `bryxfr_a24h_lastvisit` sur `users.user_lastvisit`, retiré à la suppression des données.
- L’enregistrement d’une visite coûte une lecture par clé primaire, et une écriture au plus toutes les 15 minutes par visiteur.

## Permissions et vie privée

- `u_bryxfr_activity24hours_view` : accordée à l’installation aux rôles « Fonctionnalités standards » et « Toutes les fonctionnalités » et au groupe des utilisateurs inscrits. À donner aux invités si le bloc doit être public.
- Les membres invisibles restent invisibles pour ceux qui ne peuvent pas les voir, y compris après la fin de leur session.
- Aucune adresse IP ni aucun navigateur n’est enregistré pour les invités ; le sel du jour précédent est remplacé, donc détruit.

## Noms

- Réglages `bryxfr_activity24hours_period`, `bryxfr_activity24hours_unit`, `bryxfr_activity24hours_salt` et `bryxfr_activity24hours_salt_day`, tables `bryxfr_a24h_visits` et `bryxfr_a24h_history`, permission `u_bryxfr_activity24hours_view`, index `bryxfr_a24h_lastvisit`, tâche planifiée `bryxfr.activity24hours.cron.task.refresh`, entrée de cache `_bryxfr_activity24hours`.

## Désactivation et suppression des données

- La désactivation retire le bloc et arrête l’enregistrement des visites. La suppression des données retire les réglages, les tables des visites et de l’historique, la permission, l’index et le cache.

## Limites

- Juste après l’installation ou la mise à jour, les invités ne sont comptés qu’à partir de leur première visite enregistrée.
- Un invité qui change d’adresse ou de navigateur compte deux fois ; deux invités peuvent, très rarement, partager une clé.
- Le comptage suppose que les identifiants des messages, sujets et membres croissent avec leur date, ce qui est le cas sur un forum. Après une importation qui crée des messages anciens avec de nouveaux identifiants, les chiffres peuvent être approximatifs pendant une période.
- Les chiffres peuvent avoir le retard de la durée entre deux calculs (5 minutes pour un jour, une heure au plus).
