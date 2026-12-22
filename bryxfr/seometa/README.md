# SEO Meta (bryxfr/seometa)

Ajoute une description, des aperçus de partage (Open Graph, carte Twitter) et des données structurées schema.org à l’index du forum, aux forums et aux sujets.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/seometa/`.
2. ACP › Personnaliser › Gestion des extensions : activer **SEO Meta**.
3. ACP › Configuration générale › Paramètres du forum, section **Balises de référencement** : aperçus de partage, données structurées, image de partage.

## Fonctionnement

- `<meta name="description">` :
  - index : la description du forum (Paramètres du forum) ;
  - forum : la description du forum, sinon celle du forum entier ;
  - sujet : un extrait du premier message (celui de la page quand le premier message n’y est pas), sans citations, pièces jointes, smileys ni BBCode, censuré, coupé sur un mot à 160 caractères.
- Aperçus de partage (réglables) : `og:site_name`, `og:type`, `og:title`, `og:description`, `og:url`, `og:locale`, `og:image` et carte Twitter (`summary`, ou `summary_large_image` avec une image).
- Image de partage d’un sujet : la première image `[img]` (adresse `http(s)`) des messages de la page, sinon l’image réglée. Les pièces jointes ne sont jamais retenues : elles passent par `download/file.php`, que les robots ne lisent pas.
- Données structurées (réglables) : `WebSite` sur l’index, `DiscussionForumPosting` sur la page qui affiche le premier message d’un sujet (titre, extrait, date, auteur, image, nombre de réponses et de vues, et les réponses qui suivent sur la page en `Comment`, extraits de 300 caractères). L’auteur n’est donné que par son nom : les profils ne sont pas destinés aux moteurs de recherche.
- Pages minces : une catégorie, un lien ou un forum sans sujet visible reçoit `<meta name="robots" content="noindex, follow">` et perd son adresse canonique, qui contredirait la consigne ; ses liens restent suivis.
- L’adresse de la page est l’adresse canonique de phpBB (`U_CANONICAL`) : une extension qui réécrit les liens de phpBB réécrit aussi celle-ci.
- Aucune requête SQL n’est ajoutée : tout vient des données déjà chargées par phpBB pour la page.

## Image de partage

- Fichier PNG, JPEG, GIF ou WebP envoyé depuis les Paramètres du forum (2 Mio et 4000 pixels par côté au plus), vérifié par les classes d’envoi de phpBB. L’envoi a besoin de JavaScript dans le navigateur de l’administrateur : le formulaire de phpBB n’envoie pas de fichier de lui-même.
- Il est enregistré sous un nom aléatoire dans `files/bryxfr_seometa/`, hors du dossier de l’extension : une mise à jour n’y touche pas. L’image remplacée est effacée à l’affichage suivant de la page des réglages.
- Le dossier `files/` reste fermé : l’image est servie par la route `/seometa/image/{fichier}`, avec un cache d’un an.
- Une adresse réglée avant la version 1.0.2 reste utilisée jusqu’à son remplacement.

## Contenus jamais repris

- Le contenu des BBCodes `quote`, `attachment`, `img`, `spoiler` et `hidden` ne va jamais dans une description. Une autre extension peut changer cette liste avec l’événement `bryxfr.seometa.removed_bbcodes` (variable `removed_bbcodes`).

## Noms

- Réglages `bryxfr_seometa_opengraph`, `bryxfr_seometa_jsonld` et `bryxfr_seometa_image`, bloc de template `bryxfr_seometa`, variables `BRYXFR_SEOMETA_JSONLD` et `S_BRYXFR_SEOMETA_NOINDEX`.

## Désactivation et suppression des données

- La désactivation retire les balises. La suppression des données retire les trois réglages et l’image envoyée.
