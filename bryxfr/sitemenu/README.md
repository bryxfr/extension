# Site Menu (bryxfr/sitemenu)

Prolonge l’en-tête du forum par une barre de liens personnalisés, avec sous-menus déroulants, boutons, icônes et visibilité selon le niveau du visiteur, gérée depuis l’ACP. Le menu est vide à l’installation.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur, extension PHP `json`.

## Installation

1. Copier l’extension dans `ext/bryxfr/sitemenu/`.
2. ACP › Personnalisation › Gérer les extensions : activer **Site Menu**.
3. ACP › Extensions › Bryxfr › Menu du forum : ajouter les liens.

## Menu

- La barre s’affiche juste sous l’en-tête, qu’elle prolonge, et au-dessus de la barre de navigation (événement `overall_header_navbar_before` de prosilver et des styles qui en héritent). Elle n’apparaît que si le visiteur a au moins un lien à voir.
- **Couleurs** : celles réglées dans l’Éditeur de thèmes du forum sont reprises, par paires lisibles : les catégories pour la barre ; les liens, le fond de page, les lignes et la barre de navigation pour les sous-menus ; les boutons. Sans réglage, la barre est bleue et ses boutons sont orange.
- **Zone de gauche** : liens et sous-menus, sur trois niveaux au maximum. Un sous-menu s’ouvre au survol, au clavier ou par son bouton ▾, et se ferme par un clic ailleurs ou la touche Échap. Le lien qui le porte garde sa propre adresse.
- **Zone de droite** : liens, boutons ou icônes, sans sous-menu.
- **Sous 1 000 pixels de large** : la zone de gauche se replie dans un bouton « Menu », et ses sous-menus s’ouvrent dans la page, un seul à la fois par niveau. La zone de droite reste visible ; sur téléphone, ses boutons sont réduits à leur icône.
- **Page en cours** : son lien est marqué, ainsi que le lien dont le sous-menu le contient. Sur une page du forum sans lien dans le menu, c’est le lien vers l’accueil du forum qui est marqué. Les adresses réécrites par SEO Suite sont reconnues.
- **Sans JavaScript** : les sous-menus s’ouvrent au survol et au clavier, et le bouton « Menu » affiche tous les liens.

## Liens

- **Libellé** : 64 caractères au plus. Il sert aussi d’infobulle et de nom accessible pour une icône seule.
- **Adresse** :
  - soit une adresse complète en `http://` ou `https://`, soit un chemin du site commençant par un seul `/` ;
  - sans espace et 255 caractères au plus ; `javascript:` et `//` sont refusés ;
  - sans adresse, un lien de la zone de gauche sert de titre à son sous-menu.
- **Icône** : facultative, parmi les icônes gratuites de Font Awesome 7. Elle se choisit dans la liste (`solid/house`, `regular/star`, `brands/github`) ou se saisit par son nom (`house`), ses classes (`fa-solid fa-house`) ou le code copié de fontawesome.com, avec un aperçu. Les noms de Font Awesome 4 (`home`, `star-o`) sont convertis.
- **Ouverture dans un nouvel onglet**.
- **Emplacement** : dans la barre ou dans un autre lien de la zone de gauche, zone gauche ou droite. Dans la barre, le lien s’affiche en lien, bouton ou icône seule ; dans un sous-menu, il garde toujours son libellé.
- **Afficher le lien** : oui ou non ; **visible par** tout le monde (invités compris), les membres, les modérateurs, les administrateurs ou les fondateurs. Chaque niveau comprend les suivants, et un lien masqué masque ses sous-liens. Masquer un lien ne protège pas sa page.
- Dans l’ACP, la liste montre les deux zones avec l’arborescence et l’état de chaque lien. On peut monter, descendre, modifier, afficher ou masquer un lien, et supprimer avec confirmation un lien sans sous-lien.
- Le menu compte 100 liens au plus. Chaque ajout, modification, déplacement, affichage, masquage et suppression est inscrit dans le journal d’administration.

## Icônes

- phpBB ne fournit que la police de Font Awesome 4. Les icônes de Font Awesome Free 7.3.1 sont dans `icons/`, un fichier par style, et sont dessinées en SVG dans la page : rien de plus à charger pour les visiteurs. Ces fichiers ne sont lus que pour mettre le menu en cache et dans l’ACP.
- `php tools/fontawesome.php`, à la racine du dépôt, refait ces fichiers à partir du paquet npm d’une nouvelle version. Les deux icônes dont le nom dépasse 40 caractères sont écartées.
- Licence : icônes de Fonticons, Inc., [CC BY 4.0](https://fontawesome.com/license/free), texte dans `icons/font-awesome.txt`.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_sitemenu` : peut gérer le menu du forum | administrateur (Divers) | rôles Administrateur standard et complet |

## Noms

- Table `phpbb_bryxfr_sitemenu`, cache `_bryxfr_sitemenu_links`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr, classes CSS `bryxfr-sitemenu-*`.

## Désactivation et suppression des données

- La désactivation retire la barre et le module ACP. La suppression des données retire la table, la permission, le module et vide le cache du forum.

## Limites

- La barre est placée par un événement de prosilver. Un style qui ne dérive pas de prosilver ne l’affiche pas.
