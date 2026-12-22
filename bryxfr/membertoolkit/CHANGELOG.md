# Journal des modifications

## 1.0.0

- Première version (issue #73) : réunit Avatar Resize 1.0.2 et Badges and Levels 1.0.4 en une seule extension, avec toutes leurs fonctions : redimensionnement des avatars, avatars devant les noms, niveaux et badges, réactions.
- Un interrupteur pour chaque fonction, aux mêmes endroits de l’ACP (Paramètres des avatars et Fonctionnalités du forum). Les quatre sont activées à l’installation, y compris les avatars devant les noms.
- Noms propres à l’extension pour la table, les colonnes, les réglages, la permission, les routes, les notifications, les classes CSS et l’événement `bryxfr.membertoolkit.reaction_after`. Les adresses `/badges` et `/reactions/{id}` ne changent pas.
- Aucune reprise des données des anciennes extensions : leurs restes éventuels ne sont ni lus ni effacés, et ne gênent pas l’installation.
- Commande `bryxfr:membertoolkit:optimize-avatars` (avant : `bryxfr:avatarresize:optimize`).
