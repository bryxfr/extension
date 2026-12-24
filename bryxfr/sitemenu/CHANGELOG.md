# Journal des modifications

## 1.0.22

Suite des corrections (issue #99).

- Le menu ne reste plus incomplet quand des visiteurs ouvrent une page pendant l’enregistrement des liens.
- Deux liens déplacés l’un dans l’autre au même moment reviennent dans la barre, au lieu de disparaître et de bloquer la page. De même pour un lien ajouté dans un lien supprimé au même instant.
- **Lecteurs d’écran** : un sous-menu ouvert par la souris ou le clavier est annoncé comme ouvert.
- **Administration** : après un déplacement, la liste revient au lien déplacé. La page proposée d’abord pour un nouveau lien est l’accueil du forum, et l’explication dit quand la page Accueil s’affiche : son adresse doit être indiquée dans les paramètres du forum.
- Le menu n’est plus imprimé.
- **Contrastes élevés de Windows** : les états qui n’étaient montrés que par une couleur de fond restent visibles.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- phpBB 3.3.2 au minimum : avec phpBB 3.3.0 et 3.3.1, l’activation s’arrêtait au milieu sur une erreur.
- `README.md` : mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.21

Corrections (issue #99).

- Un émoji dans le libellé ou l’adresse d’un lien est accepté, au lieu d’une erreur SQL qui faisait perdre la saisie.
- Le nom du site d’un lien peut avoir des accents (`https://été.fr`).
- Au clavier, un seul sous-menu est ouvert à la fois.
- Sur petit écran, la liste se referme même si « Menu » a été touché avant la fin du chargement de la page.
- À droite de la barre, la flèche d’un sous-menu de troisième niveau pointe du côté où il s’ouvre.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.20

Les boutons et les icônes seules de la barre ont la même taille (issue #94). Il suffit de vider le cache après la mise à jour.

- Même hauteur pour les deux : 32 pixels, au lieu de 34 pour les boutons et 41 pour les icônes ; 36 pixels sur tablette et téléphone. Un bouton réduit à son icône et une icône seule ont aussi la même largeur.
- Un cadre fin entoure les icônes seules. Il ressort au survol et sur la page en cours, à la place du trait.
- Tous les dessins ont la même taille : 14 pixels dans la barre, y compris celui du bouton « Menu », et 12 pixels dans les sous-menus.
- La barre garde la même hauteur, avec ou sans bouton.
- Correction : le bouton ▾ d’un sous-menu ne recouvre plus le bord du bouton ou de l’icône qui le précède.

## 1.0.19

Nouvelle présentation du menu, choisie par Bryx parmi trois (issue #94). Il suffit de vider le cache après la mise à jour.

- Les liens n’ont plus de fond : la barre garde une seule couleur. Un trait blanc, au bas de la barre, marque la page en cours ou le sous-menu qui la contient ; un trait plus discret marque le lien survolé. Dans la liste du téléphone, le trait est au début du lien.
- Libellés en minuscules et sans gras, à 12 pixels dans la barre et 11 pixels dans les sous-menus. L’option « Libellés en capitales » est désactivée par défaut.
- Les sous-menus s’ouvrent juste sous la barre.
- Migration `v1019` : le paramètre `bryxfr_sitemenu_uppercase` remplace `bryxfr_sitemenu_capitals`. Le menu fonctionne sans elle ; elle s’exécute à la prochaine activation de l’extension.

## 1.0.18

Plus de marge à l’intérieur des liens, pour que la barre se voie autour d’eux (issue #94). La taille des textes ne change pas. Il suffit de vider le cache après la mise à jour.

- Les liens de la barre ont 10 pixels de marge en haut et en bas et 14 pixels sur les côtés, au lieu de 6 et 9. La barre passe de 32 à 44 pixels de haut.
- Les lignes des sous-menus et les liens sur téléphone sont aussi un peu plus aérés.

## 1.0.17

Liens du menu encore plus petits, sur ordinateur et sur téléphone (issue #94). Il suffit de vider le cache après la mise à jour.

- Les libellés ne sont plus en gras. En capitales, ils ont la taille du titre des catégories du forum (10 pixels) ; dans les sous-menus, ils sont un peu plus petits que les liens de la barre de navigation.
- Lignes plus basses et sous-menus plus étroits. La barre passe de 35 à 32 pixels de haut.

## 1.0.16

Menu moins grand (issue #94). Il suffit de vider le cache après la mise à jour.

- La barre passe de 52 à 35 pixels de haut, et ses textes prennent la taille de ceux de la barre de navigation du forum.
- Les sous-menus sont plus étroits et leurs lignes plus basses.
- Sous 1 000 pixels de large, les liens restent un peu plus grands, pour les doigts.

## 1.0.15

Le menu peut porter toute la navigation du forum, espace membre compris, avec une présentation plus marquée (issue #91). Les liens déjà enregistrés sont conservés : il suffit de vider le cache après la mise à jour. Une nouvelle installation reste vide.

- Pages du forum à choisir dans une liste : phpBB donne leur adresse et leur libellé, dans la langue du visiteur, et le lien ne s’affiche que si le visiteur peut ouvrir la page. Connexion et inscription pour les invités ; profil, messages privés, panneaux de contrôle et déconnexion pour les membres.
- Séparateurs dans les sous-menus, avec ou sans titre. Ceux qui n’ont plus rien à séparer ne s’affichent pas.
- Sous-menus dans la zone de droite aussi. Sur téléphone, ils prennent la largeur de la barre.
- Liens visibles par les invités uniquement.
- Barre plus haute, libellés plus grands et en capitales, sous-menus plus larges, section par section.
- Administration : type de lien (adresse, page du forum, titre de sous-menu, séparateur), dont dépendent les champs affichés ; bouton qui ajoute un sous-lien ; bouton « Ajouter les pages du forum », qui ajoute un menu complet en une fois après confirmation.
- Nouvel onglet « Apparence » : barre sombre, libellés en capitales, nom du forum au début de la barre.
- Un lien se supprime avec ses sous-liens, après confirmation, au lieu d’un par un.
- Corrigé : un sous-lien suit la zone du lien qui le contient ; ouvrir un sous-menu ferme ceux de l’autre zone.
- Migration `v1015`, qui n’enregistre que les trois paramètres d’apparence : le menu fonctionne sans elle. Elle s’exécute à la prochaine activation de l’extension.

## 1.0.14

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1014_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.13

- Le menu et la page d’administration s’appellent « Menu du forum » en français, au lieu de « Menu du site », comme dans la permission et le journal d’administration. Rien ne change en anglais (issue #88).
- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v1013_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.12

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v1012_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.11

Couleurs du menu lisibles avec tous les modèles de l’Éditeur de thèmes : le contraste de chaque texte est d’au moins 4,5 (issue #84).

- La barre prend les couleurs des catégories du forum, au lieu de celles de l’en-tête.
- Le lien survolé et celui de la page en cours s’assombrissent sous un texte clair et s’éclaircissent sous un texte foncé.
- Les sous-menus prennent les couleurs des lignes et de la barre de navigation, au lieu d’un gris.

## 1.0.10

Nouveau fonctionnement du menu, sur le forum et dans l’administration (issue #83). Les liens déjà enregistrés sont conservés, sans migration : il suffit de vider le cache après la mise à jour. Une nouvelle installation reste vide.

- La barre prolonge l’en-tête du forum et prend ses couleurs, celles de l’Éditeur de thèmes comprises.
- Les sous-menus s’ouvrent au survol, au clavier ou par un bouton ▾, le troisième niveau sur le côté. Un lien qui a un sous-menu garde sa propre adresse, qui n’est plus répétée dans le sous-menu. Un sous-menu qui sortirait de la fenêtre s’ouvre de l’autre côté.
- Sous 1 000 pixels de large, la zone de gauche se replie dans un bouton « Menu » et ses sous-menus s’ouvrent dans la page. La zone de droite reste visible ; sur téléphone, ses boutons sont réduits à leur icône.
- Le lien de la page en cours est marqué, ainsi que le lien dont le sous-menu le contient. Sur une page du forum sans lien dans le menu, c’est le lien vers l’accueil du forum qui est marqué.
- Icônes de Font Awesome 7 (2 161 icônes gratuites, dont celles de Discord, X, Bluesky et TikTok), avec une liste et un aperçu à la saisie. Les noms de Font Awesome 4 déjà enregistrés sont convertis, sauf `tripadvisor` et `meanpath`, qui n’existent plus.
- Dans un sous-menu, un lien s’affiche toujours avec son libellé. Le titre d’un sous-menu dont tous les liens sont masqués au visiteur ne s’affiche plus.
- Administration : une seule liste pour les deux zones, avec l’état de chaque lien ; actions par boutons, envoyées en POST ; retour à la liste avec une confirmation après chaque enregistrement ; déplacements inscrits au journal d’administration.
- Sécurité : le libellé d’un lien est échappé dans le journal, la demande de confirmation et la liste « Placer dans ».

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
