# Robots (bryxfr/robots)

> **Extension reprise par SEO Meta 1.0.3** (`bryxfr/seometa`). Ne pas la désactiver avant la reprise : voir « Passage depuis SEO Urls, Sitemap et Robots » dans le `README.md` de SEO Meta. Ce dossier sera ensuite supprimé.

Génère le fichier `robots.txt` du forum et gère les robots : pages privées de phpBB, robots d’IA, robots indésirables, règles personnalisées, plans du site et refus d’accès facultatif. Le tout se règle depuis l’ACP.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Le réglage des robots d’IA utilise le groupe « Robots d’IA » de phpBB 3.3.15 ou supérieur. Sans ce groupe, il reste sans effet.

## Installation

1. Copier l’extension dans `ext/bryxfr/robots/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Robots**.
3. ACP › Extensions › Bryxfr › Robots : vérifier les réglages et l’aperçu.
4. Supprimer l’éventuel fichier `robots.txt` à la racine du forum : sinon le serveur web le sert à la place de celui de l’extension.

## Fichier robots.txt

- Servi à l’adresse `/robots.txt` du forum (route `app.php/robots.txt`). Le fichier `.htaccess` de phpBB envoie les adresses inconnues à `app.php` : `/robots.txt` fonctionne donc aussi sans la réécriture des adresses de phpBB.
- Texte brut UTF-8, mis en cache une heure, avec ETag (réponse 304 si le fichier n’a pas changé). Le cache est vidé à chaque enregistrement des réglages.
- Désactivé, l’adresse répond « page introuvable » (404).
- Les robots ne lisent que le `robots.txt` à la racine du domaine. Pour un forum dans un sous-dossier (par exemple `/forum/`), l’ACP le signale : copier l’aperçu dans le `robots.txt` du domaine, ou faire servir celui du forum par le serveur web.

Ordre du fichier :

1. un groupe qui interdit tout le forum aux robots refusés (robots indésirables, puis robots d’IA s’ils sont refusés) ;
2. le groupe `User-agent: *` avec les règles phpBB (ou `Disallow:` vide s’il n’y a aucune règle) ;
3. les règles personnalisées ;
4. les lignes `Sitemap:`.

## Réglages

- **Servir robots.txt** : oui ou non.
- **Fermer les pages privées de phpBB** : interdit `adm/`, `bin/`, `cache/`, `config/`, `docs/`, `files/`, `includes/`, `install/`, `language/`, `phpbb/`, `store/`, `vendor/`, `cron.php`, `mcp.php`, `memberlist.php`, `posting.php`, `report.php`, `search.php`, `ucp.php`, `viewonline.php` et `download/file.php` (avatars autorisés), sous le chemin du forum.
- **Règles personnalisées** : une par ligne, champs `User-agent`, `Allow`, `Disallow`, `Crawl-delay`, `Sitemap`, `Clean-param`, `Host` ou commentaire `#` ; 10 000 caractères au plus. Les lignes placées avant toute ligne `User-agent` s’appliquent à tous les robots.
- **Refuser les robots d’IA** : les robots du groupe « Robots d’IA » (ACP › Général › Robots) sont refusés, avec leur nom tel que phpBB le reconnaît (`GPTBot/` donne `GPTBot`). La liste suit celle de phpBB : elle comprend aussi `Applebot` et `facebookexternalhit` (aperçus de liens). Retirer un robot du groupe dans l’ACP de phpBB pour le laisser passer.
- **Robots indésirables** : un nom par ligne (lettres, chiffres, point, tiret, tiret bas ; 200 lignes au plus). Préremplie à l’installation avec `AhrefsBot`, `SemrushBot`, `MJ12bot`, `DotBot`, `BLEXBot`, `DataForSeoBot`, `serpstatbot` et `SeekportBot`.
- **Refuser l’accès aux robots refusés** (désactivé par défaut) : répond « 403 Forbidden » aux invités dont la signature de navigateur contient le nom d’un robot indésirable, et aux robots d’IA reconnus par phpBB quand ils sont refusés. Les membres inscrits ne sont jamais refusés et `robots.txt` reste lisible.
- **Adresses des plans du site** : adresses complètes `http(s)://`, 50 au plus.
- **Ajouter le plan de l’extension Sitemap** : ajoute `…/sitemap.xml` quand l’extension `bryxfr/sitemap` est activée. Aucun lien n’existe entre les deux extensions sinon.

Chaque enregistrement est inscrit dans le journal d’administration.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_robots` : peut gérer robots.txt et les robots | administrateur (Divers) | rôles Administrateur standard et complet |

## Noms

- Réglages `bryxfr_robots_*` (tables `config` et `config_text`), cache `_bryxfr_robots`, route `bryxfr_robots_txt`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.

## Désactivation et suppression des données

- La désactivation retire `robots.txt`, le refus d’accès et le module ACP. La suppression des données retire tous les réglages, la permission et le module, et vide le cache du forum.
- Les robots de phpBB (ACP › Général › Robots) ne sont jamais modifiés par l’extension.

## Limites

- Après une désactivation en ligne de commande (`extension:disable`), lancer `cache:purge` : le forum garde sinon la route en cache. Depuis l’ACP, le cache est vidé automatiquement.
