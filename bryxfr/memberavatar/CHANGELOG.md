# Journal des modifications

## 1.0.2

- Dernière version : l’extension est reprise par Avatar Resize 1.0.2 (issue #69). Désactiver puis activer Avatar Resize fait la reprise, sans désactiver celle-ci avant.
- Après la reprise, l’extension ne peut plus être activée.

## 1.0.1

- Vignette produite par la fonction d’avatar de phpBB, avec des dimensions réduites à 32 pixels en gardant les proportions : tous les types d’avatars et l’événement `core.get_avatar_after` s’appliquent comme dans le reste du forum, et un Gravatar est demandé à la bonne taille.
- Suivi : issue #57.

## 1.0.0

- Vignette ronde de 32 pixels devant chaque nom d’utilisateur dans la liste des membres (tous les membres, vue d’un groupe, résultats de recherche) et sur la page de l’équipe, selon le réglage « Activer les avatars » du forum et la préférence « Afficher les avatars » du membre.
- Pastille ronde avec la première lettre du nom pour les membres sans avatar, dans la couleur de leur groupe.
- Chargement différé des images ; aucun réglage, aucune table, aucune migration.
