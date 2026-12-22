# Journal des modifications

## 1.0.2

- Onglets de la page d’administration redessinés : barre de boutons, onglet ouvert bien visible, survol, contour au clavier et icônes ; sur téléphone, l’icône passe au-dessus du nom et tous les onglets restent visibles (issue #79).
- Liste « Qui a réagi ? » : même style pour les filtres, avec les couleurs du forum ou de Theme Editor.

## 1.0.1

- Une page pour l’extension : ACP › Extensions › Bryxfr › **Member Toolkit**, avec les onglets Avatars, Niveaux et badges, Réactions (issue #78). Les réglages quittent les Paramètres des avatars et les Fonctionnalités du forum ; leurs valeurs ne changent pas.
- Page des niveaux et badges : les niveaux deviennent des cartes, comme les badges ; ce qui est obtenu est mis en évidence, et le reste se lit mieux (plus de texte estompé).
- Liste « Qui a réagi ? » : filtres plus lisibles et colonnes alignées. Les fenêtres des réactions prennent la couleur de fond de Theme Editor.
- Migration `v101_page`. À faire après la mise à jour : désactiver puis activer Member Toolkit dans l’ACP.

## 1.0.0

- Première version (issue #73) : réunit Avatar Resize 1.0.2 et Badges and Levels 1.0.4 en une seule extension, avec toutes leurs fonctions : redimensionnement des avatars, avatars devant les noms, niveaux et badges, réactions.
- Un interrupteur pour chaque fonction, aux mêmes endroits de l’ACP (Paramètres des avatars et Fonctionnalités du forum). Les quatre sont activées à l’installation, y compris les avatars devant les noms.
- Noms propres à l’extension pour la table, les colonnes, les réglages, la permission, les routes, les notifications, les classes CSS et l’événement `bryxfr.membertoolkit.reaction_after`. Les adresses `/badges` et `/reactions/{id}` ne changent pas.
- Aucune reprise des données des anciennes extensions : leurs restes éventuels ne sont ni lus ni effacés, et ne gênent pas l’installation.
- Commande `bryxfr:membertoolkit:optimize-avatars` (avant : `bryxfr:avatarresize:optimize`).
