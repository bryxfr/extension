# Home Panel (bryxfr/homepage)

Affiche un panneau d’accueil au-dessus des forums de l’index, avec des blocs que l’administrateur active et ordonne : message de bienvenue, liens rapides, derniers sujets et texte de présentation.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/homepage/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Home Panel**.
3. ACP › Extensions › Home Panel › Réglages.

À l’installation, les textes d’exemple des blocs Bienvenue et Présentation sont écrits dans la langue par défaut du forum (anglais quand l’extension n’a pas cette langue). Le panneau est affiché d’emblée avec les blocs Bienvenue et Derniers sujets.

## Blocs

- **Bienvenue** : texte avec BBCode, émoticônes et liens.
- **Liens rapides** : jusqu’à 20 liens, un par ligne sous la forme `libellé | adresse`. L’adresse commence par `https://` ou `http://`, par `/` (adresse du site) ou par `./` (page du forum) ; toute autre forme est refusée.
- **Derniers sujets** : de 1 à 20 sujets récents des forums que le visiteur peut lire, avec les mêmes exclusions que les flux du forum (forums protégés par un mot de passe et forums exclus des flux). La liste est gardée cinq minutes en cache pour chaque ensemble de forums lisibles.
- **Présentation** : second texte avec BBCode, par exemple pour les règles ou les événements.

Chaque bloc a une case « Afficher », un ordre et un titre facultatif (titre par défaut sinon). Un bloc sans contenu n’est pas affiché.

## Mise en page

- **Blocs côte à côte** : les blocs se partagent la largeur et passent l’un sous l’autre sur les petits écrans.
- **Pleine largeur** : un bloc sous l’autre.

## Aperçu

Le bas de la page de réglages montre le panneau enregistré en largeur mobile et en largeur ordinateur. L’aperçu reste disponible quand le panneau est masqué sur l’index. Il est réservé aux administrateurs qui peuvent modifier les réglages du forum (`a_board`), à l’adresse `/homepage/preview`.

## Noms

- Réglage `bryxfr_homepage_enabled`, `config_text` `bryxfr_homepage_settings` (JSON), route `bryxfr_homepage_preview`, module ACP `ACP_BRYXFR_HOMEPAGE`, entrées de cache `_bryxfr_homepage_news_*`.

## Désactivation et suppression des données

- La désactivation retire le panneau et le module ACP. La suppression des données retire les réglages et les textes.
