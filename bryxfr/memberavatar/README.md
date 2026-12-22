# Member Avatar (bryxfr/memberavatar)

> **Extension reprise par Avatar Resize 1.0.2** (`bryxfr/avatarresize`). Ne pas la désactiver avant la reprise : voir « Passage depuis Member Avatar » dans le `README.md` d’Avatar Resize. Ce dossier sera ensuite supprimé.

Affiche un petit avatar rond devant chaque nom d’utilisateur dans la liste des membres et sur la page de l’équipe.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/memberavatar/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Member Avatar**.

Il n’y a rien à régler.

## Fonctionnement

- Liste des membres (tous les membres, vue d’un groupe, résultats de la recherche de membres) et page de l’équipe : une vignette ronde de 32 pixels devant le nom.
- Le réglage du forum **Activer les avatars** (ACP › Configuration générale › Paramètres des avatars) et la préférence du membre **Afficher les avatars** (UCP › Préférences du forum) sont respectés : si l’un des deux est désactivé, rien n’est affiché.
- Un membre sans avatar reçoit une pastille ronde avec la première lettre de son nom, dans la couleur de son groupe par défaut.
- La page de profil d’un membre ne change pas : elle affiche déjà l’avatar en grand.
- La vignette est produite par la fonction d’avatar de phpBB : tous les types d’avatars (envoyé, galerie, distant, Gravatar ou ajouté par une extension) et l’événement `core.get_avatar_after` s’appliquent comme ailleurs. Ses dimensions sont réduites à 32 pixels en gardant les proportions (un Gravatar est demandé directement à cette taille).
- Les images sont chargées en différé par le navigateur (`loading="lazy"`) : les longues listes restent légères.

## Styles

- Événements de template de prosilver utilisés : `memberlist_body_username_prepend`, `memberlist_team_username_prepend` et `overall_header_head_append`. Les styles dérivés de prosilver affichent aussi les vignettes.

## Noms

- Variables de template `BRYXFR_MEMBERAVATAR` et `S_BRYXFR_MEMBERAVATAR`, classes CSS `bryxfr-memberavatar*`.

## Désactivation et suppression des données

- L’extension n’enregistre aucune donnée : la désactiver retire les vignettes, et supprimer ses données ne change rien d’autre.
