# SEO Meta (bryxfr/seometa)

Tout le référencement du forum dans une seule extension :

- **Balises** : description, aperçus de partage (Open Graph, carte Twitter) et données structurées schema.org sur l’index, les forums et les sujets ;
- **Adresses lisibles** (SEO Urls) : `/f3-nom-du-forum`, `/t12-titre-du-sujet`, `/u5`… ;
- **Plan du site** : `/sitemap.xml` ;
- **Robots** : `/robots.txt`, robots d’IA et robots indésirables.

Depuis la version 1.0.3, elle remplace les extensions SEO Urls, Sitemap et Robots.

## Prérequis

- phpBB 3.3.19 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Adresses lisibles : Apache avec `mod_rewrite` et le `.htaccess` de phpBB (avec `RewriteEngine on`) à la racine du forum. Autres serveurs web : traduire `contrib/htaccess.txt` à la main.
- Robots d’IA : groupe « Robots d’IA » de phpBB 3.3.15 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/seometa/`.
2. ACP › Personnaliser › Gestion des extensions : activer **SEO Meta**.
3. Les balises sont actives aussitôt. Les trois autres fonctions sont désactivées sur une nouvelle installation, à activer une par une :

| Fonction | Où l’activer et la régler |
|---|---|
| Balises | ACP › Général › Paramètres du forum, section **Balises de référencement** |
| Plan du site | ACP › Général › Paramètres du forum, section **Plan du site** |
| Adresses lisibles | ACP › Extensions › Bryxfr › **SEO Urls** |
| `robots.txt` et robots | ACP › Extensions › Bryxfr › **Robots** |

Supprimer l’éventuel fichier `robots.txt` à la racine du forum : sinon le serveur web le sert à la place de celui de l’extension.

## Passage depuis SEO Urls, Sitemap et Robots

1. Sauvegarder la base de données du forum.
2. Envoyer SEO Meta 1.0.3 ou supérieure **sans supprimer** les dossiers `seourls`, `sitemap` et `robots`, et **sans désactiver** ces trois extensions.
3. Gestion des extensions : désactiver **SEO Meta**, puis l’activer de nouveau.
4. Supprimer ensuite les trois anciens dossiers.

- La reprise garde les réglages, la permission, les pages de l’ACP, les règles du `.htaccess` et toutes les adresses. Les trois anciennes extensions disparaissent de la liste des extensions actives : il n’y a rien à désactiver ni à supprimer de leur côté.
- Une fonction n’est active après la reprise que si son ancienne extension l’était. Si l’une d’elles a été désactivée avant, l’activer dans la page indiquée ci-dessus : ses réglages sont toujours là.
- Dossier d’une ancienne extension active supprimé trop tôt : tout le forum répond par une erreur 500. Vider le dossier `cache/production/` par FTP, puis désactiver et réactiver SEO Meta.

## Balises

- `<meta name="description">` :
  - index : la description du forum (Paramètres du forum) ;
  - forum : la description du forum, sinon celle du forum entier ;
  - sujet : un extrait du premier message (celui de la page quand le premier message n’y est pas), sans citations, pièces jointes, smileys ni BBCode, censuré, coupé sur un mot à 160 caractères.
- Aperçus de partage (réglables) : `og:site_name`, `og:type`, `og:title`, `og:description`, `og:url`, `og:locale`, `og:image` et carte Twitter (`summary`, ou `summary_large_image` avec une image).
- Image de partage d’un sujet : la première image `[img]` (adresse `http(s)`) des messages de la page, sinon l’image réglée. Les pièces jointes ne sont jamais retenues : elles passent par `download/file.php`, que les robots ne lisent pas.
- Données structurées (réglables) : `WebSite` sur l’index, `DiscussionForumPosting` sur la page qui affiche le premier message d’un sujet (titre, extrait, date, auteur, image, nombre de réponses et de vues, et les réponses qui suivent sur la page en `Comment`, extraits de 300 caractères). L’auteur n’est donné que par son nom : les profils ne sont pas destinés aux moteurs de recherche.
- Pages minces : une catégorie, un lien ou un forum sans sujet visible reçoit `<meta name="robots" content="noindex, follow">` et perd son adresse canonique, qui contredirait la consigne ; ses liens restent suivis.
- L’adresse de la page est l’adresse canonique de phpBB (`U_CANONICAL`), donc l’adresse lisible quand elles sont actives.
- Aucune requête SQL n’est ajoutée : tout vient des données déjà chargées par phpBB pour la page.

### Image de partage

- Fichier PNG, JPEG, GIF ou WebP envoyé depuis les Paramètres du forum (2 Mio et 4000 pixels par côté au plus), vérifié par les classes d’envoi de phpBB. L’envoi a besoin de JavaScript dans le navigateur de l’administrateur : le formulaire de phpBB n’envoie pas de fichier de lui-même.
- Il est enregistré sous un nom aléatoire dans `files/bryxfr_seometa/`, hors du dossier de l’extension : une mise à jour n’y touche pas. L’image remplacée est effacée à l’affichage suivant de la page des réglages.
- Le dossier `files/` reste fermé : l’image est servie par la route `/seometa/image/{fichier}`, avec un cache d’un an.
- Une adresse réglée avant la version 1.0.2 reste utilisée jusqu’à son remplacement.

### Contenus jamais repris

- Le contenu des BBCodes `quote`, `attachment`, `img`, `spoiler` et `hidden` ne va jamais dans une description. Une autre extension peut changer cette liste avec l’événement `bryxfr.seometa.removed_bbcodes` (variable `removed_bbcodes`).

## Adresses lisibles

L’activation écrit les règles de `contrib/htaccess.txt` dans le `.htaccess` du forum, juste après `RewriteEngine on`, entre `# BEGIN bryxfr/seourls` et `# END bryxfr/seourls` (marqueurs gardés de SEO Urls, pour reconnaître le bloc déjà en place). Le fichier est modifié sous verrou, copié d’abord dans `.htaccess.bryxfr-seourls.bak`, puis relu ; les autres règles sont gardées. Si le fichier ne peut pas être écrit, les liens lisibles restent désactivés et une entrée du journal critique le signale : coller les lignes à la main, puis « Régénérer les règles ».

- C’est le numéro qui compte ; le titre ne sert qu’à la lecture. Un nom de forum ou un titre de sujet n’est écrit que pour les lecteurs autorisés à le voir (`f_list`, `f_read`, `m_approve` pour un sujet non approuvé) ; les groupes cachés ne donnent jamais leur nom.
- Les anciennes adresses phpBB des pages publiques, les titres erronés, les majuscules et les barres obliques finales sont redirigés par une 301 vers l’adresse attendue (jamais pour les formulaires ni les requêtes AJAX).
- Un lien vers un message mène à la page de son sujet avec son ancre (`#p45`) ; « afficher ce message » d’un membre ignoré garde `/p45`.
- Les identifiants de session et les paramètres de tri et de recherche restent des paramètres de requête, y compris ceux que phpBB ajoute à un lien (version imprimable, favori, dossiers de messages privés).
- Les pièces jointes gardent l’adresse `download/file.php` de phpBB.

### Hébergeurs qui réécrivent le `.htaccess`

Le panneau de certains hébergeurs (LWS, o2switch…) écrit ses propres lignes dans le `.htaccess` (version de PHP, redirection HTTPS, cache) et peut effacer ou couper le bloc de l’extension : les adresses lisibles aboutissent alors à une erreur 404.

- Seul le bloc entre `# BEGIN bryxfr/seourls` et `# END bryxfr/seourls` est remplacé ; toutes les autres lignes sont gardées. Une ligne ajoutée par l’hébergeur à l’intérieur du bloc est déplacée juste au-dessus.
- Le bloc est placé après le `RewriteEngine on` de phpBB, avant la règle qui envoie les requêtes vers `app.php`, même si l’hébergeur ajoute son propre `RewriteEngine On` plus haut.
- ACP › Extensions › Bryxfr › SEO Urls : état des règles, bloc attendu et bouton « Régénérer les règles ». Un avertissement apparaît sur l’index de l’ACP quand les règles sont absentes ou modifiées.
- Si les règles disparaissent (bloc effacé, fichier supprimé ou illisible), les liens lisibles sont coupés automatiquement : le forum utilise les adresses phpBB au lieu de renvoyer des erreurs 404. Ils reviennent tout seuls dès que les règles sont de retour (bouton « Régénérer les règles » ou lignes collées à la main). Chaque changement est noté dans le journal. Le contrôle ne relit le `.htaccess` que lorsque sa date de modification ou sa taille change.
- Des règles modifiées ou déplacées laissent les liens actifs : seul l’avertissement de l’ACP le signale.

## Plan du site

- `/sitemap.xml` : index des fichiers du plan du site, chacun avec la date de sa plus récente entrée (`lastmod`).
- `/sitemap-1.xml`, `/sitemap-2.xml`… : l’accueil, puis les forums et catégories, puis les sujets approuvés, avec la date de leur dernier message (`lastmod`).
- Seul ce qu’un invité peut voir y figure : forums et catégories avec les permissions `f_list` et `f_read` du compte invité, sans mot de passe, sans liens ; sujets approuvés de ces forums, sans les sujets déplacés (traces).
- 10 000 adresses par fichier par défaut (100 à 50 000). Les sujets sont lus une seule fois par durée de cache pour connaître le nombre de fichiers, le sujet après lequel commence chaque fichier et la date de chacun : un fichier est ensuite lu à partir de sa place, sans parcourir les sujets des fichiers précédents, ce qui reste rapide sur un grand forum.
- Les fichiers sont gardés en cache (60 minutes par défaut) : un nouveau sujet apparaît au plus tard après ce délai. Un changement de permissions, de forum, de déplacement, de suppression ou de visibilité de sujets renouvelle tout de suite le plan du site.
- Forum désactivé : phpBB affiche son message habituel à la place du plan du site.
- Les réponses portent `X-Robots-Tag: noindex` (le plan du site n’est pas une page à montrer dans les résultats) et sont gardées une heure par les navigateurs et les proxys ; un fichier absent répond 404 sans être gardé.
- Les liens suivent les adresses lisibles quand elles sont actives.

## Robots

- Servi à l’adresse `/robots.txt` du forum (route `app.php/robots.txt`). Le fichier `.htaccess` de phpBB envoie les adresses inconnues à `app.php` : `/robots.txt` fonctionne donc aussi sans la réécriture des adresses de phpBB.
- Texte brut UTF-8, mis en cache une heure, avec ETag (réponse 304 si le fichier n’a pas changé). Le cache est vidé à chaque enregistrement des réglages.
- Désactivé, l’adresse répond « page introuvable » (404).
- Les robots ne lisent que le `robots.txt` à la racine du domaine. Pour un forum dans un sous-dossier (par exemple `/forum/`), l’ACP le signale : copier l’aperçu dans le `robots.txt` du domaine, ou faire servir celui du forum par le serveur web.

Ordre du fichier :

1. un groupe qui interdit tout le forum aux robots refusés (robots indésirables, puis robots d’IA s’ils sont refusés) ;
2. le groupe `User-agent: *` avec les règles phpBB (ou `Disallow:` vide s’il n’y a aucune règle) ;
3. les règles personnalisées ;
4. les lignes `Sitemap:`.

### Réglages

- **Servir robots.txt** : oui ou non.
- **Fermer les pages privées de phpBB** : interdit `adm/`, `bin/`, `cache/`, `config/`, `docs/`, `files/`, `includes/`, `install/`, `language/`, `phpbb/`, `store/`, `vendor/`, `cron.php`, `mcp.php`, `memberlist.php`, `posting.php`, `report.php`, `search.php`, `ucp.php`, `viewonline.php` et `download/file.php` (avatars autorisés), sous le chemin du forum.
- **Règles personnalisées** : une par ligne, champs `User-agent`, `Allow`, `Disallow`, `Crawl-delay`, `Sitemap`, `Clean-param`, `Host` ou commentaire `#` ; 10 000 caractères au plus. Les lignes placées avant toute ligne `User-agent` s’appliquent à tous les robots.
- **Refuser les robots d’IA** : les robots du groupe « Robots d’IA » (ACP › Général › Robots) sont refusés, avec leur nom tel que phpBB le reconnaît (`GPTBot/` donne `GPTBot`). La liste suit celle de phpBB : elle comprend aussi `Applebot` et `facebookexternalhit` (aperçus de liens). Retirer un robot du groupe dans l’ACP de phpBB pour le laisser passer.
- **Robots indésirables** : un nom par ligne (lettres, chiffres, point, tiret, tiret bas ; 200 lignes au plus). Préremplie à l’installation avec `AhrefsBot`, `SemrushBot`, `MJ12bot`, `DotBot`, `BLEXBot`, `DataForSeoBot`, `serpstatbot` et `SeekportBot`.
- **Refuser l’accès aux robots refusés** (désactivé par défaut) : répond « 403 Forbidden » aux invités dont la signature de navigateur contient le nom d’un robot indésirable, et aux robots d’IA reconnus par phpBB quand ils sont refusés. Les membres inscrits ne sont jamais refusés et `robots.txt` reste lisible.
- **Adresses des plans du site** : adresses complètes `http(s)://`, 50 au plus.
- **Ajouter le plan du site du forum** : ajoute `…/sitemap.xml` quand le plan du site est servi.

Chaque enregistrement est inscrit dans le journal d’administration.

Les robots de phpBB (ACP › Général › Robots) ne sont jamais modifiés par l’extension.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_robots` : peut gérer robots.txt et les robots | administrateur (Divers) | rôles Administrateur standard et complet |

La page SEO Urls demande la permission `a_server` de phpBB, les Paramètres du forum `a_board`.

## Événements

- `bryxfr.seometa.removed_bbcodes` (variable `removed_bbcodes`) : BBCodes dont le contenu reste hors des descriptions.
- `bryxfr.seometa.sitemap_modify_entries` (variables `file` et `entries`) : modifier les entrées d’un fichier du plan du site avant leur mise en cache. Chaque entrée a `type` (`index`, `forum`, `topic`), `id`, `loc` et `lastmod` ; les sujets ont aussi `forum_id` et `title`. Une entrée sans `loc` est retirée.

## Noms

- Réglages `bryxfr_seometa_*`, `bryxfr_seourls_*`, `bryxfr_sitemap_*` et `bryxfr_robots_*` : les trois derniers gardent le nom de leur ancienne extension, pour ne rien perdre.
- Routes `bryxfr_seometa_*`, entrées de cache `_bryxfr_sitemap_*` et `_bryxfr_robots`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.
- Bloc de template `bryxfr_seometa`, variables `BRYXFR_SEOMETA_JSONLD` et `S_BRYXFR_SEOMETA_NOINDEX`.

## Désactivation et suppression des données

- La désactivation retire les balises, le plan du site, `robots.txt`, le refus d’accès et les pages de l’ACP. Les adresses lisibles, si elles sont actives, deviennent des redirections 301 vers les adresses de phpBB (entre `# BEGIN bryxfr/seourls readable addresses redirected` et son marqueur END) : celles déjà partagées ou indexées continuent de fonctionner. « Désactiver les adresses lisibles » dans l’ACP fait de même.
- La suppression des données retire tous les réglages, la permission, les pages de l’ACP et l’image envoyée, et vide le cache du forum. Les redirections du `.htaccess` et sa copie `.bak` restent.
- Après une désactivation en ligne de commande (`extension:disable`), lancer `cache:purge`.

## Limites

- Le plan du site lit au plus 50 titres de sujets pour les adresses lisibles : les suivants y figurent par leur numéro (`/t12`), redirigé vers l’adresse complète.
