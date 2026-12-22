# Journal des modifications

## 1.0.9

- Le menu et la page d’administration s’appellent « Menu du site » en français, comme dans la permission et le journal d’administration (issue #81).

## 1.0.8

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- « Vu par » devient « Visible par », « Affiché en » devient « Apparence » et « Dans » devient « Placer dans ».

## 1.0.7

- Fichiers communs des pages d’administration mis à jour avec les autres extensions (issue #79). Cette page n’a pas d’onglets : rien ne change à l’affichage.

## 1.0.6

- Page de l’ACP à la présentation commune des extensions bryxfr (issue #78).
- Les sous-menus prennent la couleur de fond de Theme Editor quand un thème en règle une.

## 1.0.5

- Les couleurs reprises de Night Mode sont retirées, l’extension étant supprimée du dépôt. L’apparence claire ne change pas (issue #64).

## 1.0.4

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.3

- Mode nuit : la barre et ses sous-menus prennent les couleurs de Night Mode (1.0.7 ou supérieur pour la barre). Les liens clairs restaient illisibles sur la barre claire (issue #61).

## 1.0.2

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v102`.

## 1.0.1

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Site Menu ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v101`.

## 1.0.0

- Barre de liens personnalisés sous l’en-tête, vide à l’installation : zone de gauche avec sous-menus sur trois niveaux, zone de droite sans sous-menu.
- Liens avec libellé, adresse contrôlée (http(s) ou chemin du site), icône Font Awesome, nouvel onglet, affichage en lien, bouton ou icône seule, visibilité par niveau (tous, membres, modérateurs, administrateurs, fondateurs).
- Gestion dans l’ACP : ajout, modification, ordre, affichage ou masquage, suppression avec confirmation, 100 liens au plus, journal d’administration.
- Permission `a_bryxfr_sitemenu`, menu en cache, suppression complète des données.
