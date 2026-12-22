# Site Menu (bryxfr/sitemenu)

Ajoute sous l’en-tête du forum une barre de liens personnalisés, avec sous-menus, boutons, icônes et visibilité selon le niveau du visiteur, gérée depuis l’ACP. Le menu est vide à l’installation.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/sitemenu/`.
2. ACP › Personnalisation › Gérer les extensions : activer **Site Menu**.
3. ACP › Extensions › Bryxfr › Menu du site : ajouter les liens.

## Menu

- La barre s’affiche entre l’en-tête et la barre de navigation (événement `overall_header_navbar_before` de prosilver et des styles qui en héritent), seulement quand le visiteur a au moins un lien à voir.
- **Zone de gauche** : liens et sous-menus, sur trois niveaux au plus. Un sous-menu s’ouvre au clic, sans JavaScript (élément `<details>`). Avec JavaScript, un seul sous-menu reste ouvert, et un clic ailleurs ou la touche Échap le ferme.
- **Zone de droite** : liens, boutons ou icônes, sans sous-menu.
- Sur petit écran, la barre passe à la ligne et les sous-menus s’ouvrent dans la page.

## Liens

- **Libellé** : 64 caractères au plus. Il sert aussi d’infobulle et de nom accessible pour une icône seule.
- **Adresse** :
  - soit une adresse complète en `http://` ou `https://`, soit un chemin du site commençant par un seul `/` ;
  - sans espace et 255 caractères au plus ; `javascript:` et `//` sont refusés ;
  - sans adresse, un lien de la zone de gauche sert de titre à son sous-menu.
- **Icône** : facultative ; nom d’une icône Font Awesome 4 (fournie par prosilver), comme `home`, `fa-book` ou `fa fa-envelope`.
- **Ouverture dans un nouvel onglet**.
- **Emplacement** : dans la barre ou dans un autre lien de la zone de gauche, zone gauche ou droite, affichage en lien, bouton ou icône seule.
- **Afficher le lien** : oui ou non ; **visible par** tout le monde (invités compris), les membres, les modérateurs, les administrateurs ou les fondateurs. Chaque niveau comprend les suivants, et un lien masqué masque ses sous-liens.
- Dans l’ACP, la liste montre les deux zones avec l’arborescence. On peut monter, descendre, modifier, afficher ou masquer, et supprimer avec confirmation un lien sans sous-lien.
- Le menu compte 100 liens au plus. Chaque ajout, modification, affichage, masquage et suppression est inscrit dans le journal d’administration.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_sitemenu` : peut gérer le menu du site | administrateur (Divers) | rôles Administrateur standard et complet |

## Noms

- Table `phpbb_bryxfr_sitemenu`, cache `_bryxfr_sitemenu`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr, classes CSS `bryxfr-sitemenu-*`.

## Désactivation et suppression des données

- La désactivation retire la barre et le module ACP. La suppression des données retire la table, la permission, le module et vide le cache du forum.

## Limites

- La barre est placée par un événement de prosilver. Un style qui ne dérive pas de prosilver ne l’affiche pas.
