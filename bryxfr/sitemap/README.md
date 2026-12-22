# Sitemap (bryxfr/sitemap)

> **Extension reprise par SEO Meta 1.0.3** (`bryxfr/seometa`). Ne pas la désactiver avant la reprise : voir « Passage depuis SEO Urls, Sitemap et Robots » dans le `README.md` de SEO Meta. Ce dossier sera ensuite supprimé.

Plan du site XML de l’accueil du forum, des forums et des sujets qu’un invité peut lire.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/sitemap/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Sitemap**.
3. ACP › Configuration générale › Paramètres du forum, section **Plan du site** : adresses par fichier et durée du cache.
4. Déclarer le plan du site aux moteurs de recherche, par exemple en ajoutant au fichier `robots.txt` du domaine la ligne `Sitemap: https://exemple.fr/sitemap.xml` (ou `/app.php/sitemap.xml` sans réécriture des adresses).

## Fonctionnement

- `/sitemap.xml` : index des fichiers du plan du site, chacun avec la date de sa plus récente entrée (`lastmod`).
- `/sitemap-1.xml`, `/sitemap-2.xml`… : l’accueil, puis les forums et catégories, puis les sujets approuvés, avec la date de leur dernier message (`lastmod`).
- Seul ce qu’un invité peut voir y figure : forums et catégories avec les permissions `f_list` et `f_read` du compte invité, sans mot de passe, sans liens ; sujets approuvés de ces forums, sans les sujets déplacés (traces).
- 10 000 adresses par fichier par défaut (100 à 50 000). Les sujets sont lus une seule fois par durée de cache pour connaître le nombre de fichiers, le sujet après lequel commence chaque fichier et la date de chacun : un fichier est ensuite lu à partir de sa place, sans parcourir les sujets des fichiers précédents, ce qui reste rapide sur un grand forum.
- Les fichiers sont gardés en cache (60 minutes par défaut) : un nouveau sujet apparaît au plus tard après ce délai. Un changement de permissions, de forum, de déplacement, de suppression ou de visibilité de sujets renouvelle tout de suite le plan du site.
- Forum désactivé : phpBB affiche son message habituel à la place du plan du site.
- Les réponses portent `X-Robots-Tag: noindex` (le plan du site n’est pas une page à montrer dans les résultats) et sont gardées une heure par les navigateurs et les proxys ; un fichier absent répond 404 sans être gardé.
- Les liens sont produits par `append_sid()` : une extension qui réécrit les liens de phpBB (par exemple `bryxfr/seourls`) s’applique aussi au plan du site.

## Événement

- `bryxfr.sitemap.modify_entries` (variables `file` et `entries`) : modifier les entrées d’un fichier avant leur mise en cache. Chaque entrée a `type` (`index`, `forum`, `topic`), `id`, `loc` et `lastmod` ; les sujets ont aussi `forum_id` et `title`. Une entrée sans `loc` est retirée.

## Noms

- Routes `bryxfr_sitemap_index` et `bryxfr_sitemap_page`, réglages `bryxfr_sitemap_urls_per_file`, `bryxfr_sitemap_cache_time` et `bryxfr_sitemap_generation`, entrées de cache `_bryxfr_sitemap_*`.

## Désactivation et suppression des données

- La désactivation retire les adresses du plan du site (erreur 404). La suppression des données retire les réglages ; le cache se vide à son expiration ou avec « Purger le cache ».

## Limites

- Sans réécriture des adresses, une adresse de sujet est `viewtopic.php?t=…`. Avec une extension de réécriture qui ajoute le titre du sujet dans l’adresse, celle-ci peut avoir besoin de l’événement `bryxfr.sitemap.modify_entries` pour connaître les titres sans requête supplémentaire.
