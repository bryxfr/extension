# SEO Urls (bryxfr/seourls)

> **Extension reprise par SEO Meta 1.0.3** (`bryxfr/seometa`). Ne pas la désactiver avant la reprise : voir « Passage depuis SEO Urls, Sitemap et Robots » dans le `README.md` de SEO Meta. Ce dossier sera ensuite supprimé.

Adresses lisibles pour phpBB : `/` pour l’index du forum (au lieu de `/index.php`), `/f3-nom-du-forum`, `/f3p25-nom-du-forum`, `/t12-titre-du-sujet`, `/t12p20-titre-du-sujet`, `/p45`, `/u5`, `/g7-nom-du-groupe`, et des mots pour les autres pages (`/memberlist`, `/staff`, `/contact`, `/viewonline`, `/search`, `/login`, `/register`, `/terms`, `/privacy`, `/profile`, `/privmsg`, `/post`, `/report`, `/modcp`).

## Prérequis

- phpBB 3.3.19 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Apache avec `mod_rewrite` et le `.htaccess` de phpBB (avec `RewriteEngine on`) à la racine du forum. Autres serveurs web : traduire `contrib/htaccess.txt` à la main.

## Installation

1. Copier l’extension dans `ext/bryxfr/seourls/`.
2. ACP › Personnaliser › Gestion des extensions : activer **SEO Urls**.

L’activation écrit les règles de `contrib/htaccess.txt` dans le `.htaccess` du forum, juste après `RewriteEngine on`, entre `# BEGIN bryxfr/seourls` et `# END bryxfr/seourls`. Le fichier est modifié sous verrou, copié d’abord dans `.htaccess.bryxfr-seourls.bak`, puis relu ; les autres règles sont gardées. Si le fichier ne peut pas être écrit, les liens lisibles restent désactivés et une entrée du journal critique le signale : coller les lignes de `contrib/htaccess.txt` à la main, puis activer de nouveau l’extension (les règles collées à la main sont reconnues).

## Hébergeurs qui réécrivent le `.htaccess`

Le panneau de certains hébergeurs (LWS, o2switch…) écrit ses propres lignes dans le `.htaccess` (version de PHP, redirection HTTPS, cache) et peut effacer ou couper le bloc de l’extension : les adresses lisibles aboutissent alors à une erreur 404.

- Seul le bloc entre `# BEGIN bryxfr/seourls` et `# END bryxfr/seourls` est remplacé ; toutes les autres lignes sont gardées. Une ligne ajoutée par l’hébergeur à l’intérieur du bloc est déplacée juste au-dessus.
- Le bloc est placé après le `RewriteEngine on` de phpBB, avant la règle qui envoie les requêtes vers `app.php`, même si l’hébergeur ajoute son propre `RewriteEngine On` plus haut.
- ACP › Extensions › Bryxfr › SEO Urls : état des règles, bloc attendu et bouton « Régénérer les règles ». Un avertissement apparaît sur l’index de l’ACP quand les règles sont absentes ou modifiées.
- Si les règles disparaissent (bloc effacé, fichier supprimé ou illisible), les liens lisibles sont coupés automatiquement : le forum utilise les adresses phpBB au lieu de renvoyer des erreurs 404. Ils reviennent tout seuls dès que les règles sont de retour (bouton « Régénérer les règles » ou lignes collées à la main). Chaque changement est noté dans le journal. Le contrôle ne relit le `.htaccess` que lorsque sa date de modification ou sa taille change.
- Des règles modifiées ou déplacées laissent les liens actifs : seul l’avertissement de l’ACP le signale.

## Fonctionnement

- C’est le numéro qui compte ; le titre ne sert qu’à la lecture. Un nom de forum ou un titre de sujet n’est écrit que pour les lecteurs autorisés à le voir (`f_list`, `f_read`, `m_approve` pour un sujet non approuvé) ; les groupes cachés ne donnent jamais leur nom.
- Les anciennes adresses phpBB des pages publiques, les titres erronés, les majuscules et les barres obliques finales sont redirigés par une 301 vers l’adresse attendue (jamais pour les formulaires ni les requêtes AJAX).
- Un lien vers un message mène à la page de son sujet avec son ancre (`#p45`) ; « afficher ce message » d’un membre ignoré garde `/p45`.
- Les identifiants de session et les paramètres de tri et de recherche restent des paramètres de requête, y compris ceux que phpBB ajoute à un lien (version imprimable, favori, dossiers de messages privés).
- Les pièces jointes gardent l’adresse `download/file.php` de phpBB.

## Désactivation et suppression des données

La désactivation ou la suppression des données transforme les règles en redirections 301 vers les adresses de phpBB (entre `# BEGIN bryxfr/seourls readable addresses redirected` et son marqueur END) : les adresses déjà partagées ou indexées continuent de fonctionner. La suppression des données retire aussi les clés de configuration `bryxfr_seourls_rules` et `bryxfr_seourls_htaccess`. La copie `.bak` du fichier `.htaccess` est laissée à l’administrateur.

## Notes

- Aucun fichier du cœur de phpBB n’est modifié.
- Pas de vérification de version à distance.
