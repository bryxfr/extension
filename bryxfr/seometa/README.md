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
- Aperçus de partage (réglables) : `og:site_name`, `og:type`, `og:title`, `og:description`, `og:url`, `og:locale`, `og:image` si une image est réglée, et carte Twitter (`summary`, ou `summary_large_image` avec une image).
- Données structurées (réglables) : `WebSite` sur l’index, `DiscussionForumPosting` sur la page qui affiche le premier message d’un sujet (titre, extrait, date, auteur, nombre de réponses).
- L’adresse de la page est l’adresse canonique de phpBB (`U_CANONICAL`) : une extension qui réécrit les liens de phpBB réécrit aussi celle-ci.
- Aucune requête SQL n’est ajoutée : tout vient des données déjà chargées par phpBB pour la page.

## Contenus jamais repris

- Le contenu des BBCodes `quote`, `attachment`, `spoiler` et `hidden` ne va jamais dans une description. Une autre extension peut changer cette liste avec l’événement `bryxfr.seometa.removed_bbcodes` (variable `removed_bbcodes`).

## Noms

- Réglages `bryxfr_seometa_opengraph`, `bryxfr_seometa_jsonld` et `bryxfr_seometa_image`, bloc de template `bryxfr_seometa`, variable `BRYXFR_SEOMETA_JSONLD`.

## Désactivation et suppression des données

- La désactivation retire les balises. La suppression des données retire les trois réglages.
