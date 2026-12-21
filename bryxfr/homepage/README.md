# Home Panel (bryxfr/homepage)

Affiche un panneau d’accueil au-dessus des forums de l’index, avec des blocs que l’administrateur active et ordonne : bannière de bienvenue, barre de liens rapides, actualités du forum et texte de présentation.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/homepage/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Home Panel**.
3. ACP › Extensions › Bryxfr › Home Panel.

À l’installation, les textes d’exemple des blocs Bienvenue et Présentation sont écrits dans la langue par défaut du forum (anglais quand l’extension n’a pas cette langue). Le panneau est affiché d’emblée avec les blocs Bienvenue et Derniers sujets.

## Blocs

- **Bienvenue** : bannière pleine largeur avec un titre et un texte facultatif (BBCode, émoticônes et liens).
- **Liens rapides** : barre de boutons pleine largeur, jusqu’à 20 liens, un par ligne sous la forme `libellé | adresse`. L’adresse commence par `https://` ou `http://`, par `/` (adresse du site) ou par `./` (page du forum) ; toute autre forme est refusée.
- **Actualités** : de 1 à 50 éléments, au choix **nouveaux sujets**, **sujets actifs** (réponses les plus récentes, lien vers le dernier message) ou **messages récents** (un par sujet, lien vers le message), avec le forum, l’auteur et la date. On peut limiter le bloc à certains forums. Seuls les forums que le visiteur peut lire sont pris, avec les mêmes exclusions que les flux du forum (forums protégés par un mot de passe et forums exclus des flux). La liste est gardée cinq minutes en cache pour chaque ensemble de forums lisibles.
- **Présentation** : second texte avec BBCode, par exemple pour les règles ou les événements.

`{SITENAME}` est remplacé par le nom du forum dans les titres et les textes.

Chaque bloc a une case « Afficher », un ordre et un titre facultatif (titre par défaut sinon). Les liens rapides et la présentation sans contenu ne sont pas affichés ; un bloc d’actualités vide l’indique.

## Mise en page

- La bannière de bienvenue et la barre de liens occupent toujours toute la largeur.
- **Blocs côte à côte** : les autres blocs sont rangés deux par ligne et passent l’un sous l’autre sur les petits écrans.
- **Pleine largeur** : un bloc sous l’autre.
- Couleurs de prosilver, ou de Night Mode quand il est activé (ses variables CSS sont reprises si elles existent).

## Performances

Les réglages sont gardés dans le cache de phpBB : l’index n’interroge pas la base pour le panneau. L’entrée est renouvelée à l’enregistrement.

## Aperçu

Le bas de la page de réglages montre le panneau enregistré en largeur mobile et en largeur ordinateur. L’aperçu reste disponible quand le panneau est masqué sur l’index. Il est réservé aux administrateurs qui peuvent modifier les réglages du forum (`a_board`), à l’adresse `/homepage/preview`.

## Noms

- Réglage `bryxfr_homepage_enabled`, `config_text` `bryxfr_homepage_settings` (JSON), route `bryxfr_homepage_preview`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr, entrées de cache `_bryxfr_homepage_settings` et `_bryxfr_homepage_news_*`.

## Désactivation et suppression des données

- La désactivation retire le panneau et le module ACP. La suppression des données retire les réglages et les textes.
