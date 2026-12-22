# Journal des modifications

## 1.0.9

- Dernière version : l’extension est reprise par SEO Meta 1.0.3 (issue #65). Désactiver puis réactiver SEO Meta fait la reprise, sans désactiver celle-ci avant.
- Après la reprise, l’extension ne peut plus être activée. « Supprimer les données » garde les données, qui servent à SEO Meta.

## 1.0.8

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.7

- L’adresse `adm/index.php` de l’ACP n’est plus redirigée vers `adm/` (issue #59) : elle était prise pour l’index du forum. Les autres redirections ne changent pas.
- Dans l’ACP, les liens vers `index.php` gardent l’adresse de phpBB. Ouvrir l’ACP sans identifiant de session dans l’adresse mène de nouveau à l’index du forum, au lieu d’une boucle de redirection entre `/adm` et `/adm/`.

## 1.0.6

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v106`.

## 1.0.5

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « SEO Urls ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v105`.

## 1.0.4

- Index du forum à la racine (issue #27) : les liens vers `index.php` deviennent `./` (paramètres gardés, par exemple `./?sid=…` ou « marquer les forums lus »), et une demande GET de `/index.php` est redirigée par une 301 vers `/`, paramètres gardés. Aucune nouvelle règle `.htaccess` : Apache sert déjà `index.php` pour `/`. Jamais pour un formulaire, une requête AJAX ou quand les liens lisibles sont coupés.

## 1.0.3

- Liens lisibles coupés automatiquement quand les règles disparaissent du `.htaccess` (bloc effacé par l’hébergeur, fichier supprimé ou illisible), puis réactivés tout seuls quand elles reviennent (régénération dans l’ACP ou lignes collées à la main) : plus d’erreurs 404 en attendant le passage d’un administrateur (issue #24).
- Contrôle léger à chaque requête : la date de modification et la taille du `.htaccess` sont comparées à celles enregistrées dans la clé `bryxfr_seourls_htaccess` (non mise en cache) ; le fichier n’est relu que lorsqu’il a changé.
- Journal : `LOG_BRYXFR_SEOURLS_LINKS_OFF` (journal critique) et `LOG_BRYXFR_SEOURLS_LINKS_ON` (journal d’administration), seulement quand l’état change.
- Des règles modifiées ou déplacées laissent les liens actifs (avertissement ACP seulement). La suppression des données retire aussi la clé `bryxfr_seourls_htaccess`.

## 1.0.2

- Protection des règles du `.htaccess` contre les panneaux d’hébergeur (LWS, o2switch…) qui réécrivent ce fichier (issue #23) :
  - les lignes ajoutées par l’hébergeur à l’intérieur du bloc `# BEGIN/END bryxfr/seourls` ne sont plus supprimées : elles sont gardées juste au-dessus du nouveau bloc ;
  - le bloc est écrit après le `RewriteEngine on` de phpBB (le dernier avant la règle `app.php`), et non après un `RewriteEngine On` ajouté plus haut par l’hébergeur ; un bloc déjà bien placé reste à sa place.
- Nouveau module ACP « SEO Urls › Règles du .htaccess » (permission `a_server`) : état des règles (en place, absentes, modifiées ou déplacées, fichier illisible), bloc attendu à copier à la main, bouton « Régénérer les règles » protégé par une clé de formulaire et noté dans le journal d’administration (`LOG_BRYXFR_SEOURLS_HTACCESS_REGENERATED`). La régénération réactive les liens lisibles s’ils avaient été coupés par un échec d’écriture.
- Avertissement sur l’index de l’ACP quand les règles sont absentes ou modifiées, avec un lien vers le module.
- Migration `v102` (module ACP), service `bryxfr.seourls.htaccess`.

## 1.0.1

- Documentation en français : `README.md` et ce journal (issue #17). Aucun changement du code.

## 1.0.0

- Adresses lisibles, mots anglais : `/f3-forum-name`, `/f3p25-forum-name`, `/t12-topic-title`, `/t12p20-topic-title`, `/p45`, `/u5`, `/g7-group-name`, et mots fixes pour les autres pages (`/memberlist`, `/staff`, `/contact`, `/viewonline`, `/search`, `/login`, `/register`, `/terms`, `/privacy`, `/profile`, `/privmsg`, `/post`, `/report`, `/modcp`).
- Les liens écrits par phpBB (`append_sid()`, pagination, menu de saut, liens de tri de la liste des membres, noms d’utilisateur) utilisent les adresses lisibles ; les identifiants de session et les paramètres de tri et de recherche restent des paramètres de requête. Les paramètres que phpBB ajoute à un lien après `append_sid()` (version imprimable, favori, surveillance, résultats de sondage, dossiers de messages privés) sont gardés en paramètres de requête.
- Les adresses phpBB des pages publiques, les titres erronés ou anciens, les majuscules et les barres obliques finales sont redirigés par une 301 vers l’adresse attendue, après les contrôles de permissions de phpBB ; jamais pour l’envoi d’un formulaire ni une requête AJAX. Le lien canonique utilise l’adresse lisible.
- Titres seulement pour les lecteurs autorisés à les voir : les noms de forums demandent `f_list`, les titres de sujets `f_read` (et `m_approve` pour un sujet non approuvé ou supprimé en douceur) ; les groupes cachés ne donnent jamais leur nom ; un sujet fantôme ne donne jamais le titre du sujet déplacé.
- Un lien vers un message affiché sur la page courante du sujet mène à cette page avec l’ancre `#p45` de phpBB ; les autres liens de messages utilisent `/p45`, redirigé vers la page du sujet ; « afficher ce message » d’un membre ignoré garde `/p45?view=show`.
- Les pièces jointes gardent l’adresse `download/file.php` de phpBB ; l’adresse d’envoi des pièces jointes des pages de rédaction et de messages privés est rendue absolue.
- L’activation écrit les règles de `contrib/htaccess.txt` dans le `.htaccess` du forum, juste après `RewriteEngine on`, entre `# BEGIN bryxfr/seourls` et `# END bryxfr/seourls` : sous verrou exclusif, avec une copie dans `.htaccess.bryxfr-seourls.bak`, vérifiée en relisant le fichier (remis comme avant sinon). Les règles collées à la main sont reconnues et jamais doublées.
- La désactivation ou la suppression des données transforme les règles en redirections 301 vers les adresses de phpBB (paramètre `seourls=0`, pas de boucle de redirection avec des 301 en cache), entre `# BEGIN/END bryxfr/seourls readable addresses redirected`, forum dans un sous-dossier compris.
- Un échec d’écriture du `.htaccess` est noté dans le journal critique (`LOG_BRYXFR_SEOURLS_HTACCESS_ADD_FAILED`, `LOG_BRYXFR_SEOURLS_HTACCESS_KEEP_FAILED`).
- Aucun fichier du cœur de phpBB modifié, pas de vérification de version à distance.
