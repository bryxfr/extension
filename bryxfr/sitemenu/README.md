# Site Menu (bryxfr/sitemenu)

Prolonge l’en-tête du forum par une barre de navigation : pages du forum, espace membre, autres adresses, sous-menus déroulants, séparateurs, boutons, icônes et visibilité selon le visiteur, gérée depuis l’administration. Le menu est vide à l’installation.

## Prérequis

- phpBB 3.3.2 ou supérieur (3.3.x), PHP 7.2 ou supérieur, extension PHP `json`.

## Installation

1. Copier l’extension dans `ext/bryxfr/sitemenu/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Site Menu**.
3. Extensions › Bryxfr › Menu du forum : ajouter les liens un par un, ou « Ajouter les pages du forum » pour partir d’un menu complet.

## Menu

- La barre s’affiche juste sous l’en-tête, qu’elle prolonge, et au-dessus de la barre de navigation (événement `overall_header_navbar_before` de prosilver et des styles qui en héritent). Elle n’apparaît que si le visiteur a au moins un lien à voir.
- **Couleurs** : celles réglées dans l’Éditeur de thèmes du forum sont reprises, par paires lisibles : les catégories pour la barre ; les liens, le fond de page, les lignes et la barre de navigation pour les sous-menus ; les boutons. Sans couleur réglée, la barre est bleue et ses boutons sont orange. Elles suivent aussi Night Mode.
- **Zone de gauche** : liens et sous-menus, sur trois niveaux au maximum. Un sous-menu s’ouvre au survol, au clavier ou par son bouton ▾, et se ferme par un clic ailleurs ou la touche Échap. Le lien qui le porte garde sa propre adresse.
- **Zone de droite** : comme celle de gauche, sous-menus compris, qui s’ouvrent alors vers la gauche.
- **Sous 1 000 pixels de large** : la zone de gauche se replie dans un bouton « Menu », et ses sous-menus s’ouvrent dans la page, un seul à la fois par niveau. La zone de droite reste visible. Sur téléphone, ses boutons et ses titres de sous-menu sont réduits à leur icône, s’ils en ont une, et ses sous-menus prennent la largeur de la barre.
- **Page en cours** : son lien est marqué d’un trait, ainsi que le lien dont le sous-menu le contient. Sur une page du forum sans lien dans le menu, c’est le lien vers l’accueil du forum qui est marqué. Les adresses réécrites par SEO Suite sont reconnues.
- **Sans JavaScript** : les sous-menus s’ouvrent au survol et au clavier, et le bouton « Menu » affiche tous les liens.

## Liens

- **Type de lien** :
  - **Adresse** : une adresse complète en `http://` ou `https://`, ou un chemin du site commençant par un seul `/`, sans espace et de 255 caractères au maximum ; le nom du site peut avoir des accents ; `javascript:` et `//` sont refusés ;
  - **Page du forum** : accueil, FAQ, contact, conditions, confidentialité, recherches, membres, équipe, qui est en ligne, profil, messages privés, panneaux de contrôle, connexion, inscription et déconnexion. phpBB donne l’adresse et le libellé, dans la langue du visiteur, et le lien ne s’affiche que si le visiteur peut ouvrir la page : la connexion pour un invité, la déconnexion pour un membre, « PCM » pour un modérateur ;
  - **Titre de sous-menu** : sans adresse. Il ne s’affiche que si son sous-menu a un lien visible ;
  - **Séparateur** : une ligne dans un sous-menu, avec ou sans titre. Il disparaît quand il n’a plus rien à séparer.
- **Libellé** : 64 caractères au maximum (un émoji peut en prendre 9), facultatif pour une page du forum et un séparateur. Il sert aussi d’infobulle et de nom accessible pour une icône seule.
- **Icône** : facultative, parmi les icônes gratuites de Font Awesome 7. Elle se choisit dans la liste (`solid/house`, `regular/star`, `brands/github`) ou se saisit par son nom (`house`), ses classes (`fa-solid fa-house`) ou le code copié de fontawesome.com, avec un aperçu. Les noms de Font Awesome 4 (`home`, `star-o`) sont convertis.
- **Ouverture dans un nouvel onglet**.
- **Emplacement** : dans la barre, à gauche ou à droite, ou dans un autre lien, dont il suit la zone. Dans la barre, le lien s’affiche en lien, bouton ou icône seule (ces deux-là ont la même hauteur) ; dans un sous-menu, il garde toujours son libellé.
- **Afficher le lien** : oui ou non ; **visible par** tout le monde (invités compris), les membres, les modérateurs, les administrateurs ou les fondateurs, chaque niveau comprenant les suivants, ou par les invités uniquement. Un lien masqué masque ses sous-liens. Masquer un lien ne protège pas sa page.
- Dans l’administration, la liste montre les deux zones avec l’arborescence et l’état de chaque lien. On peut monter, descendre, modifier, afficher ou masquer un lien, lui ajouter un sous-lien, et le supprimer avec ses sous-liens après confirmation.
- **Ajouter les pages du forum** : ce bouton ajoute en une fois, à la suite des liens déjà présents, l’accueil, un sous-menu « Communauté », le contact et, à droite, un sous-menu « Espace membre ». Les pages déjà présentes comme pages du forum ne sont pas répétées. Le bouton disparaît quand il n’en manque aucune.
- Le menu compte 100 liens au maximum. Chaque ajout, modification, déplacement, affichage, masquage et suppression est inscrit dans le journal d’administration, comme les changements d’apparence.

## Apparence

L’onglet « Apparence » de la page a trois options :

- **Barre sombre** (désactivée) : fond presque noir, quel que soit le thème, au lieu de la couleur des catégories ;
- **Libellés en capitales** (désactivée) : dans la barre seulement ;
- **Nom du forum au début de la barre** (désactivée) : il mène à l’accueil du forum.

## Icônes

- phpBB ne fournit que la police de Font Awesome 4. Les icônes de Font Awesome Free 7.3.1 sont dans `icons/`, un fichier par style, et sont dessinées en SVG dans la page : rien de plus à charger pour les visiteurs. Ces fichiers ne sont lus que pour mettre le menu en cache et dans l’administration.
- `php tools/fontawesome.php`, à la racine du dépôt, refait ces fichiers à partir du paquet npm d’une nouvelle version. Les deux icônes dont le nom dépasse 40 caractères sont écartées.
- Licence : icônes de Fonticons, Inc., [CC BY 4.0](https://fontawesome.com/license/free), texte dans `icons/font-awesome.txt`.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_sitemenu` : peut gérer le menu du forum | administrateur (Divers) | rôles Administrateur standard et complet |

## Noms

- Paramètres `bryxfr_sitemenu_dark`, `bryxfr_sitemenu_uppercase` et `bryxfr_sitemenu_name`. Dans la table, une page du forum a pour adresse `board:` suivi de son nom (liste dans `pages.php`).
- Table `phpbb_bryxfr_sitemenu`, cache `_bryxfr_sitemenu_links`, pages d’administration dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr, classes CSS `bryxfr-sitemenu-*`.

## Désactivation et suppression des données

- La désactivation retire la barre et le module d’administration. La suppression des données retire la table, les paramètres, la permission, le module et vide le cache du forum.

## Limites

- La barre est placée par un événement de prosilver. Un style qui ne dérive pas de prosilver ne l’affiche pas.
