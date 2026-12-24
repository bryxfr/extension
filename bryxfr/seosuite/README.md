# SEO Suite (bryxfr/seosuite)

Tout le référencement du forum dans une seule extension :

- **Balises** : description, aperçus de partage (Open Graph, carte Twitter) et données structurées schema.org sur l’accueil du forum, les forums et les sujets, et favicon du forum ;
- **Adresses lisibles** : `/f3-nom-du-forum`, `/t12-titre-du-sujet`, `/u5`… ;
- **Plan du site** : `/sitemap.xml` ;
- **Robots** : `/robots.txt`, robots d’IA et robots indésirables.

Jusqu’à la version 1.0.4, elle s’appelait SEO Meta (`bryxfr/seometa`). Les paramètres de SEO Meta, SEO Urls, Sitemap et Robots ne sont pas repris, et rien de ce qu’elles ont laissé dans la base de données n’est modifié ni supprimé.

## Prérequis

- phpBB 3.3.19 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Adresses lisibles : Apache avec `mod_rewrite` et le `.htaccess` de phpBB (avec `RewriteEngine on`) à la racine du forum. Autres serveurs web : traduire `contrib/htaccess.txt` à la main.
- Robots d’IA : groupe « Robots d’IA » de phpBB 3.3.15 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/seosuite/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **SEO Suite**.
3. Extensions › Bryxfr › **SEO Suite** : une seule page, avec un onglet par fonction. Les balises sont actives aussitôt ; les trois autres fonctions sont désactivées sur une nouvelle installation, et leur onglet porte alors la mention « Désactivé ».

| Onglet | Contenu | Permission |
|---|---|---|
| Balises et images | aperçus de partage, données structurées, image de partage, favicon | `a_board` |
| Adresses lisibles | activation, état des règles du `.htaccess` | `a_server` |
| Plan du site | activation et paramètres | `a_board` |
| Robots | `robots.txt`, robots d’IA et robots indésirables | `a_bryxfr_seosuite_robots` |

Un administrateur ne voit que les onglets auxquels ses permissions donnent droit.

Supprimer l’éventuel fichier `robots.txt` à la racine du forum : sinon le serveur web le sert à la place de celui de l’extension.

## Balises

- `<meta name="description">` :
  - index : la description du forum (Paramètres du forum) ;
  - forum : la description du forum, sinon celle du forum entier ;
  - sujet : un extrait du premier message (celui de la page quand le premier message n’y est pas), sans citations, pièces jointes, smileys ni BBCode, censuré, coupé sur un mot à 160 caractères.
- Aperçus de partage (réglables) : `og:site_name`, `og:type`, `og:title`, `og:description`, `og:url`, `og:locale`, `og:image` et carte Twitter (`summary`, ou `summary_large_image` avec une image).
- Image de partage d’un sujet : la première image `[img]` (adresse `http(s)`) des messages de la page, hors des contenus réservés à certains lecteurs, sinon l’image réglée. Les pièces jointes ne sont jamais retenues : elles passent par `download/file.php`, que les robots ne lisent pas.
- Données structurées (réglables) : `WebSite` sur l’accueil du forum, `DiscussionForumPosting` sur la page qui affiche le premier message d’un sujet (titre, extrait, date, auteur, image, nombre de réponses et de vues, et les réponses qui suivent sur la page en `Comment`, extraits de 300 caractères, sauf celles qui n’ont pas de texte). L’auteur n’est donné que par son nom : les profils ne sont pas destinés aux moteurs de recherche.
- Pages minces : une catégorie, un lien ou un forum sans sujet visible reçoit `<meta name="robots" content="noindex, follow">` et perd son adresse canonique, qui contredirait la consigne ; ses liens restent suivis.
- L’adresse de la page est l’adresse canonique de phpBB (`U_CANONICAL`), donc l’adresse lisible quand elles sont actives.
- Aucune requête SQL n’est ajoutée : tout vient des données déjà chargées par phpBB pour la page.

### Image de partage

- Fichier PNG, JPEG, GIF ou WebP envoyé depuis l’onglet **Balises et images** (2 Mio et 4000 pixels par côté au maximum), vérifié par les classes d’envoi de phpBB.
- Il est enregistré sous un nom aléatoire dans `files/bryxfr_seosuite/`, hors du dossier de l’extension : une mise à jour n’y touche pas. L’image remplacée est effacée aussitôt.
- Le dossier `files/` reste fermé : l’image est servie par la route `/seosuite/image/{fichier}`, et gardée un an par les navigateurs.

### Favicon

- Fichier ICO, PNG, JPEG, GIF, WebP ou SVG envoyé depuis le même onglet, à côté de l’image de partage et de la même façon : carré, 512 Kio au maximum, de 16 à 1024 pixels par côté. Un SVG n’a pas de limite de taille d’affichage.
- **Un PNG de 192 × 192 pixels convient à tous les usages.** [Google](https://developers.google.com/search/docs/appearance/favicon-in-search?hl=fr) demande une image carrée de plus de 48 pixels, sans WebP ni SVG parmi ses formats. Safari n’affiche les SVG que depuis la version 26.
- Il est déclaré (`<link rel="icon">`) sur les pages du forum, les fenêtres, les pages d’impression et l’administration. Un PNG l’est aussi en `<link rel="apple-touch-icon">`, pour l’écran d’accueil des appareils Apple, qui remplace la transparence par un fond.
- `/favicon.ico` renvoie le même fichier, pour les navigateurs et les robots qui le demandent sans lire la page (gardé un jour). Un vrai fichier `favicon.ico` à la racine du forum passe avant : le supprimer. Pour un forum dans un sous-dossier, cette adresse et le favicon de Google dépendent du site à la racine du domaine.
- Contrôle du contenu, que phpBB ne sait pas faire pour ces deux formats :
  - ICO : en-tête, puis chacune des images qu’il contient. Un PNG renommé en `.ico` est refusé : l’envoyer en `.png`.
  - SVG : dessin seulement. Un script, un événement, une animation, un lien, du HTML ou un appel à un autre fichier le font refuser ; l’exporter alors en « SVG simple ». De plus, les images sont servies avec une politique de sécurité (`Content-Security-Policy: … sandbox`) qui empêche tout script.
- Theme Editor : l’icône d’onglet d’un thème remplace ce favicon sur les pages du forum affichées avec ce thème. Un style qui déclare lui-même un favicon dans son `overall_header.html` doit perdre cette ligne.

### Contenus jamais repris

- Le contenu des BBCodes `quote`, `attachment`, `img`, `spoiler`, `hidden` et `mod` (note d’un modérateur) ne va jamais dans une description, celle d’un forum comprise, ni dans les données structurées. Une image placée dans `spoiler`, `hidden`, `mod` ou dans un BBCode ajouté à cette liste ne devient jamais l’image de partage. Une autre extension peut changer la liste avec l’événement `bryxfr.seosuite.removed_bbcodes` (variable `removed_bbcodes`).

## Adresses lisibles

L’activation écrit les règles de `contrib/htaccess.txt` dans le `.htaccess` du forum, juste après `RewriteEngine on`, entre `# BEGIN bryxfr/seosuite` et `# END bryxfr/seosuite`. Le fichier est modifié sous verrou, copié d’abord dans `.htaccess.bryxfr-seosuite.bak`, puis relu ; les autres règles sont gardées. Si le fichier ne peut pas être écrit, les liens lisibles restent désactivés et une entrée du journal critique le signale : coller les lignes à la main, puis « Régénérer les règles ».

- C’est le numéro qui compte ; le titre ne sert qu’à la lecture. Un nom de forum ou un titre de sujet n’est écrit que pour les lecteurs autorisés à le voir (`f_list`, `f_read`, `m_approve` pour un sujet non approuvé, mot de passe du forum donné) ; un groupe ne donne le sien qu’aux lecteurs qui peuvent ouvrir sa page (`u_viewprofile`), et un groupe caché à personne.
- Les anciennes adresses phpBB des pages publiques, les titres erronés, les majuscules et les barres obliques finales sont redirigés par une 301 vers l’adresse attendue (jamais pour les formulaires ni les requêtes AJAX).
- Un lien vers un message mène à la page de son sujet avec son ancre (`#p45`). Il garde `/p45`, dont la page est calculée pour chaque lecteur, quand les messages sont triés ou limités aux derniers jours, quand certains ne sont visibles que des modérateurs, et pour « afficher ce message » d’un membre ignoré.
- Un lien copié il y a longtemps mène toujours à son message, même si des messages plus anciens ont été supprimés ou déplacés depuis, ou si son sujet a été divisé ou fusionné avec un autre : un petit script demande au forum la page où il se trouve maintenant. Sans JavaScript, c’est l’ancienne page qui s’affiche.
- Un mot censuré est remplacé dans l’adresse comme dans le titre du sujet.
- Les navigateurs ne gardent pas les redirections : un titre modifié ou un message déplacé ne les fait pas tourner en rond.
- Les identifiants de session et les paramètres de tri et de recherche restent des paramètres de requête, y compris ceux que phpBB ajoute à un lien (version imprimable, favori, dossiers de messages privés).
- Les pièces jointes gardent l’adresse `download/file.php` de phpBB.
- Un bloc `bryxfr/seourls` laissé par l’ancienne extension SEO Urls est remplacé par le nouveau, jamais doublé. Tant que les adresses lisibles ne sont pas activées, le `.htaccess` n’est pas touché.

### Hébergeurs qui réécrivent le `.htaccess`

Le panneau de certains hébergeurs (LWS, o2switch…) écrit ses propres lignes dans le `.htaccess` (version de PHP, redirection HTTPS, cache) et peut effacer ou couper le bloc de l’extension : les adresses lisibles aboutissent alors à une erreur 404.

- Seul le bloc entre `# BEGIN bryxfr/seosuite` et `# END bryxfr/seosuite` est remplacé ; toutes les autres lignes sont gardées. Une ligne ajoutée par l’hébergeur à l’intérieur du bloc est déplacée juste au-dessus.
- Le bloc est placé après le `RewriteEngine on` de phpBB, avant la règle qui envoie les requêtes vers `app.php`, même si l’hébergeur ajoute son propre `RewriteEngine On` plus haut.
- Onglet **Adresses lisibles** : état des règles, bloc attendu et bouton « Régénérer les règles ». Un avertissement apparaît sur l’accueil de l’administration quand les règles sont absentes ou modifiées.
- Si les règles disparaissent (bloc effacé, fichier supprimé ou illisible), les liens lisibles sont coupés automatiquement : le forum utilise les adresses phpBB au lieu de renvoyer des erreurs 404. Ils reviennent tout seuls dès que les règles sont de retour (bouton « Régénérer les règles » ou lignes collées à la main). Chaque changement est noté dans le journal. Le contrôle ne relit le `.htaccess` que lorsque sa date de modification ou sa taille change.
- Des règles modifiées ou déplacées laissent les liens actifs : seul l’avertissement de l’administration le signale.

## Plan du site

- `/sitemap.xml` : index des fichiers du plan du site, chacun avec la date de sa plus récente entrée (`lastmod`).
- `/sitemap-1.xml`, `/sitemap-2.xml`… : l’accueil, puis les forums qui ont des sujets, puis les sujets approuvés, avec la date de leur dernier message (`lastmod`).
- Seul ce qu’un invité peut voir y figure : forums avec les permissions `f_list` et `f_read` du compte invité, sans mot de passe ; sujets approuvés de ces forums, sans les sujets déplacés (traces). Les catégories, les liens et les forums vides n’y sont pas : ce sont des pages minces, que les moteurs de recherche ne doivent pas retenir.
- 10 000 adresses par fichier par défaut (100 à 50 000). Les sujets sont lus une seule fois par durée de cache pour connaître le nombre de fichiers, le sujet après lequel commence chaque fichier et la date de chacun : un fichier est ensuite lu à partir de sa place, sans parcourir les sujets des fichiers précédents, ce qui reste rapide sur un grand forum.
- Les fichiers sont gardés en cache (60 minutes par défaut) : un nouveau sujet apparaît au plus tard après ce délai. Il est renouvelé tout de suite quand les permissions ou un forum changent, quand un sujet est supprimé, déplacé, masqué ou approuvé, quand son premier message est modifié (titre compris), et quand les adresses lisibles sont activées ou coupées.
- Forum désactivé : phpBB affiche son message habituel à la place du plan du site.
- Les réponses portent `X-Robots-Tag: noindex` (le plan du site n’est pas une page à montrer dans les résultats) et sont gardées une heure par celui qui les demande, jamais par un cache partagé ; un fichier absent répond 404 sans être gardé.
- Les liens suivent les adresses lisibles quand elles sont actives.

## Robots

- Servi à l’adresse `/robots.txt` du forum (route `app.php/robots.txt`). Le fichier `.htaccess` de phpBB envoie les adresses inconnues à `app.php` : `/robots.txt` fonctionne donc aussi sans la réécriture des adresses de phpBB.
- Texte brut UTF-8, mis en cache une heure, avec ETag (réponse 304 si le fichier n’a pas changé). Le cache est vidé à chaque enregistrement des paramètres.
- Désactivé, l’adresse répond « page introuvable » (404).
- Les robots ne lisent que le `robots.txt` à la racine du domaine. Pour un forum dans un sous-dossier (par exemple `/forum/`), l’administration le signale : copier l’aperçu dans le `robots.txt` du domaine, ou faire servir celui du forum par le serveur web.

Ordre du fichier :

1. un groupe qui interdit tout le forum aux robots refusés (robots indésirables, puis robots d’IA s’ils sont refusés) ;
2. le groupe `User-agent: *` avec les règles phpBB (ou `Disallow:` vide si elles sont désactivées) ;
3. les règles personnalisées ;
4. les lignes `Sitemap:`.

### Paramètres

- **Activer le fichier robots.txt** : oui ou non.
- **Interdire les pages privées de phpBB** : interdit `adm/`, `bin/`, `cache/`, `config/`, `docs/`, `files/`, `includes/`, `install/`, `language/`, `phpbb/`, `store/`, `vendor/`, `cron.php`, `mcp.php`, `memberlist.php`, `posting.php`, `report.php`, `search.php`, `ucp.php`, `viewonline.php` et `download/file.php` (avatars autorisés), sous le chemin du forum. Quand les adresses lisibles sont actives, celles des mêmes pages le sont aussi : `/memberlist`, `/staff`, `/contact`, `/viewonline`, `/search`, `/login`, `/register`, `/terms`, `/privacy`, `/profile`, `/privmsg`, `/post`, `/report`, `/modcp`, `/g5` et `/u5`. Seul le mot exact est interdit : `/contact` ne ferme pas une page `/contact-us` du site.
- **Règles personnalisées** : une par ligne, champs `User-agent`, `Allow`, `Disallow`, `Crawl-delay`, `Sitemap`, `Clean-param` (paramètres, puis un chemin facultatif), `Host` ou commentaire `#` ; 10 000 caractères au maximum. Les lignes placées avant toute ligne `User-agent` s’appliquent à tous les robots.
- **Refuser les robots d’IA** : les robots du groupe « Robots d’IA » (panneau de contrôle d’administration, Général › Robots) sont refusés, avec leur nom tel que phpBB le reconnaît (`GPTBot/` donne `GPTBot`). La liste suit celle de phpBB : elle comprend aussi `Applebot` et `facebookexternalhit` (aperçus de liens). Retirer un robot du groupe dans l’administration de phpBB pour le laisser passer.
- **Robots indésirables** : un nom par ligne (lettres, chiffres, point, tiret, tiret bas ; 200 lignes au maximum). Préremplie à l’installation avec `AhrefsBot`, `SemrushBot`, `MJ12bot`, `DotBot`, `BLEXBot`, `DataForSeoBot`, `serpstatbot` et `SeekportBot`.
- **Bloquer les robots refusés** (désactivé par défaut) : répond « 403 Forbidden » aux invités dont la signature de navigateur contient le nom d’un robot indésirable, et aux robots d’IA reconnus par phpBB quand ils sont refusés. Les membres inscrits ne sont jamais refusés et `robots.txt` reste lisible.
- **Adresses des plans du site** : adresses complètes `http(s)://`, 50 au maximum.
- **Ajouter le plan du site du forum** : ajoute `…/sitemap.xml` quand le plan du site est servi.

Chaque enregistrement est inscrit dans le journal d’administration.

Les robots de phpBB (panneau de contrôle d’administration, Général › Robots) ne sont jamais modifiés par l’extension.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_seosuite_robots` : peut gérer robots.txt et les robots | administrateur (Divers) | rôles Administrateur standard et complet |

Les autres onglets demandent des permissions de phpBB : `a_server` pour les adresses, `a_board` pour les balises et le plan du site.

## Événements

- `bryxfr.seosuite.removed_bbcodes` (variable `removed_bbcodes`) : BBCodes dont le contenu reste hors des descriptions.
- `bryxfr.seosuite.sitemap_modify_entries` (variables `file` et `entries`) : modifier les entrées d’un fichier du plan du site avant leur mise en cache. Chaque entrée a `type` (`index`, `forum`, `topic`), `id`, `loc` et `lastmod` ; les sujets ont aussi `forum_id` et `title`. Une entrée sans `loc` est retirée.

## Noms

- Paramètres `bryxfr_seosuite_*`, avec `urls_`, `sitemap_` et `robots_` pour ceux de ces trois fonctions.
- Le paramètre `seourls=0` des redirections garde son nom : des navigateurs peuvent l’avoir en cache.
- Routes `bryxfr_seosuite_*`, entrées de cache `_bryxfr_seosuite_sitemap_*` et `_bryxfr_seosuite_robots`, pages d’administration dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.
- Bloc de template `bryxfr_seosuite`, variables `BRYXFR_SEOSUITE_JSONLD`, `S_BRYXFR_SEOSUITE_NOINDEX`, `U_BRYXFR_SEOSUITE_FAVICON`, `BRYXFR_SEOSUITE_FAVICON_TYPE` et `S_BRYXFR_SEOSUITE_FAVICON_TOUCH`.

## Désactivation et suppression des données

- La désactivation retire les balises, le favicon, le plan du site, `robots.txt`, le refus d’accès et les pages d’administration. Les adresses lisibles, si elles sont actives, deviennent des redirections 301 vers les adresses de phpBB (entre `# BEGIN bryxfr/seosuite readable addresses redirected` et son marqueur END) : celles déjà partagées ou indexées continuent de fonctionner. « Désactiver les adresses lisibles » dans l’administration fait de même.
- La suppression des données retire tous les paramètres, la permission, les pages d’administration et les images envoyées, et vide le cache du forum. Les redirections du `.htaccess` et sa copie `.bak` restent.
