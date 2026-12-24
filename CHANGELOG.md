# Journal des modifications

Les changements notables de l’environnement de test du dépôt
`bryxfr/extension` sont notés ici.
Format de version : `majeure.mineure.correctif`.

## [0.0.113] - 2026-12-23

### Corrigé
- Suite de la recherche des défauts des 13 extensions : relecture des corrections de la version 0.0.112, demandes envoyées au même moment, droits de lecture, PostgreSQL, SQLite et MySQL 8 (issue #99). Le détail est dans le `CHANGELOG.md` de chacune.
- Post Toolkit 1.1.21 : envoi au clavier, contenu masqué, saisie, collage, effacement et annulation dans l’éditeur visuel, BBCodes réservés, historique et notifications.
- Recycle Bin 1.0.13 : restaurations partielles ou interrompues, grands forums, messages très longs, ordre des forums et messages privés.
- Theme Editor 1.0.30 : périodes, publication, contrôle des templates, aperçu de l’atelier et fichiers du thème.
- SEO Suite 1.0.16 : redirections du `.htaccess`, liens vers un message, extraits, plan du site et `robots.txt`.
- AI Assistant 1.0.5 : appels de plusieurs membres, données envoyées, onglets Contenus et Publications.
- Member Toolkit 1.0.10 : réactions envoyées ensemble, notifications, compteurs et avatars.
- Home Panel 1.0.19, Site Menu 1.0.22 et Advertisements 1.0.17 : textes et période de l’accueil, menu et sous-menus, place des images.
- Automatic Polls 1.0.30, Board Reset 1.0.11, Night Mode 1.0.18 et Whois 1.0.10 : corrections.
- Les 13 extensions vident le cache de phpBB quand elles sont activées, désactivées ou supprimées en ligne de commande, et un bouton de l’administration fonctionne aussitôt après un retour en arrière du navigateur.
- phpBB 3.3.2 au minimum pour les extensions qui ajoutent des permissions à un rôle.
- Pages et panneaux des extensions : clavier, lecteurs d’écran, téléphone, réseau lent, contrastes élevés, impression et langues écrites de droite à gauche.

### Modifié
- Les fichiers `README.md` reprennent les mots du pack français de phpBB. Celui de la racine précise quoi faire sur le forum après un envoi en FTP.

## [0.0.112] - 2026-12-23

### Corrigé
- Recherche et correction des défauts des 13 extensions, analyse de sécurité comprise (issue #99). Le détail est dans le `CHANGELOG.md` de chacune.
- Post Toolkit 1.1.20 : contenu masqué, historique, éditeur visuel, mentions, modèles et images.
- Recycle Bin 1.0.12 : forums supprimés, messages déplacés ou fusionnés, messages privés et pièces jointes. Migration `v1012_owners`.
- SEO Suite 1.0.15 : contenu réservé, redirections, liens vers un message, `robots.txt` et plan du site.
- AI Assistant 1.0.4 : messages écrits pendant une réponse, données envoyées, onglet Textes et limites.
- Theme Editor 1.0.29 : adresses lisibles, atelier et publications programmées.
- Member Toolkit 1.0.9 : messages les plus appréciés, compteurs et notifications.
- Home Panel 1.0.18 : actualités, activité et liens rapides.
- Advertisements 1.0.16, Automatic Polls 1.0.29, Board Reset 1.0.10, Night Mode 1.0.17, Site Menu 1.0.21 et Whois 1.0.9 : corrections.

## [0.0.111] - 2026-12-23

### Ajouté
- Theme Editor 1.0.28 : assistant pour donner un style à un thème en quatre questions, à la création ou depuis l’atelier (dernière étape de l’issue #97).
- Night Mode 1.0.16 : couleurs de nuit de l’assistant (issue #97).

## [0.0.110] - 2026-12-23

### Modifié
- Theme Editor 1.0.27 : CSS, JavaScript et templates dans l’atelier, essai d’un template avant sa publication, retrait des anciens onglets (quatrième étape de l’issue #97).
- Night Mode 1.0.15 : couleurs de nuit de ces rubriques, éditeur de code lisible la nuit (issue #97).

## [0.0.109] - 2026-12-23

### Ajouté
- AI Assistant 1.0.3 : onglet « Profil » pour le nom, l’avatar, la couleur, le rang, la signature et les champs de profil de l’assistant (issue #90).

## [0.0.108] - 2026-12-23

### Modifié
- AI Assistant 1.0.2 : choix des réponses de l’assistant pour tous les forums ou forum par forum, et des types de sujets auxquels il répond (issue #90).

## [0.0.107] - 2026-12-23

### Modifié
- Theme Editor 1.0.26 : page « Mes thèmes », avec une vignette de chaque thème et le calendrier (fin de la troisième étape de l’issue #97).
- Night Mode 1.0.14 : couleurs de nuit de cette page (issue #97).

## [0.0.106] - 2026-12-23

### Modifié
- Site Menu 1.0.20 : les boutons et les icônes de la barre ont la même taille (issue #94).

### Corrigé
- Le fichier `VERSION`, vidé par erreur dans la version 0.0.105, contient de nouveau le numéro de version.

## [0.0.105] - 2026-12-23

### Ajouté
- Theme Editor 1.0.25 : versions publiées d’un thème, avec retour en arrière, et publication à une date (troisième étape de l’issue #97, première partie).

### Modifié
- Night Mode 1.0.13 : couleurs de nuit de ces nouveautés (issue #97).

## [0.0.104] - 2026-12-23

### Ajouté
- Theme Editor 1.0.24 : dans l’atelier, un clic sur une partie du forum ouvre ses paramètres ; le logo et les icônes y prennent leur place et l’onglet « Images » disparaît (deuxième étape de l’issue #97).

### Modifié
- Night Mode 1.0.12 : couleurs de nuit de ces nouveautés (issue #97).

## [0.0.103] - 2026-12-23

### Ajouté
- Theme Editor 1.0.23 : l’atelier, où le forum se modifie à côté de ses paramètres, prend la place de l’onglet « Couleurs » (première étape de l’issue #97, choisie par Bryx).

### Modifié
- Night Mode 1.0.11 : couleurs de nuit de l’atelier (issue #97).

## [0.0.102] - 2026-12-23

### Corrigé
- Theme Editor 1.0.22 : le thème s’applique à toutes les pages du forum, fenêtres simples et pages de refus comprises (demande de Bryx, issue #98).
- Member Toolkit 1.0.8 : miniatures d’avatar dans la fenêtre « Trouver un membre » (issue #98).

## [0.0.101] - 2026-12-23

### Modifié
- Site Menu 1.0.19 : nouvelle présentation du menu, plus simple, choisie par Bryx (issue #94).

## [0.0.100] - 2026-12-22

### Ajouté
- Advertisements 1.0.15 : onglet « Bloqueurs de publicité », bandeau aux visiteurs qui bloquent la publicité et partie « Publicité » de la politique de confidentialité (demande de Bryx, issue #95).

## [0.0.99] - 2026-12-22

### Modifié
- AI Assistant 1.0.1 : la clé d’API se saisit dans l’administration, où elle est chiffrée (demande de Bryx, issue #90).

## [0.0.98] - 2026-12-22

### Modifié
- Site Menu 1.0.18 : plus de marge à l’intérieur des liens de la barre (demande de Bryx, issue #94).

## [0.0.97] - 2026-12-22

### Ajouté
- AI Assistant 1.0.0 (`bryxfr/aiassistant`, « Assistant IA » en français) : compte du forum présenté comme une intelligence artificielle, qui utilise Claude, d’Anthropic, pour discuter, répondre aux questions, proposer de meilleurs textes et publier des sujets (demande de Bryx, issue #90).

### Modifié
- Home Panel 1.0.17 : ses textes peuvent être retravaillés avec AI Assistant (issue #90).

## [0.0.96] - 2026-12-22

### Modifié
- Site Menu 1.0.17 : liens plus petits et sans gras (demande de Bryx, issue #94).

## [0.0.95] - 2026-12-22

### Ajouté
- Theme Editor 1.0.21 : un thème s’active et se désactive tout seul à des dates choisies, dans le nouvel onglet « Programmation » (issue #93).

## [0.0.94] - 2026-12-22

### Modifié
- Site Menu 1.0.16 : barre et sous-menus moins grands (demande de Bryx, issue #94).

## [0.0.93] - 2026-12-22

### Ajouté
- Theme Editor 1.0.20 : export d’un thème entier dans un fichier, et import dans un nouveau thème ou à la place d’un thème existant (issue #92).

## [0.0.92] - 2026-12-22

### Modifié
- Site Menu 1.0.15 : pages du forum prêtes à l’emploi, espace membre, séparateurs, sous-menus à droite, onglet « Apparence » et présentation plus marquée (demande de Bryx, issue #91).

## [0.0.91] - 2026-12-22

### Modifié
- Menu *Extensions › Bryxfr* : Night Mode passe avant Advertisements (demande de Bryx, issue #89). Advertisements 1.0.14, Automatic Polls 1.0.28, Board Reset 1.0.9, Home Panel 1.0.16, Member Toolkit 1.0.7, Night Mode 1.0.10, Post Toolkit 1.1.19, Recycle Bin 1.0.11, SEO Suite 1.0.14, Site Menu 1.0.14, Theme Editor 1.0.19 et Whois 1.0.8.

## [0.0.90] - 2026-12-22

### Ajouté
- Retour de `bryxfr/nightmode`, en version 1.0.9 : mode nuit plus complet, du forum, de l’administration et des thèmes (issue #87).
- Outil `tools/nightmode.php` : écrit les deux feuilles sombres de Night Mode à partir de celles de phpBB. `README.md` explique comment s’en servir.

### Modifié
- Theme Editor 1.0.18 : les thèmes ont leur version de nuit quand Night Mode est activé.
- Post Toolkit 1.1.18 : l’éditeur de messages suit le changement d’apparence ; le texte de `[fx=outline]` n’est plus invisible.
- `CLAUDE.md` : Night Mode s’appelle « Mode nuit » dans l’administration en français.

## [0.0.89] - 2026-12-22

### Modifié
- Nouveaux noms dans l’administration en français (décision de Bryx, issue #88) : « Menu du forum » (Site Menu), « Éditeur de thèmes du forum » (Theme Editor), « Outils des membres » (Member Toolkit) et « Outils des posts » (Post Toolkit). `CLAUDE.md` les reprend.
- Menu *Extensions › Bryxfr* : Member Toolkit passe avant Post Toolkit. Advertisements 1.0.13, Automatic Polls 1.0.27, Board Reset 1.0.8, Home Panel 1.0.15, Member Toolkit 1.0.6, Post Toolkit 1.1.17, Recycle Bin 1.0.10, SEO Suite 1.0.13, Site Menu 1.0.13, Theme Editor 1.0.17 et Whois 1.0.7.

## [0.0.88] - 2026-12-22

### Ajouté
- Fichier commun `acp/menu_order.php` : l’ordre des extensions dans le menu de l’administration, à la place du tri alphabétique recopié dans chaque migration (issue #86). `README.md` explique comment placer une nouvelle extension.
- Le contrôle `shared` de `tools/check.php` vérifie que la liste est la même dans toutes les extensions.

### Modifié
Menu *Extensions › Bryxfr* dans l’ordre choisi par Bryx (issue #86) : Advertisements 1.0.12, Automatic Polls 1.0.26, Board Reset 1.0.7, Home Panel 1.0.14, Member Toolkit 1.0.5, Post Toolkit 1.1.16, Recycle Bin 1.0.9, SEO Suite 1.0.12, Site Menu 1.0.12, Theme Editor 1.0.16 et Whois 1.0.6.

## [0.0.87] - 2026-12-22

### Corrigé
Couleurs lisibles avec prosilver et les 24 modèles de l’Éditeur de thèmes (issue #85) : Advertisements 1.0.11, Home Panel 1.0.13, Member Toolkit 1.0.4, Post Toolkit 1.1.15 et Theme Editor 1.0.15. Avec un thème, les titres de section, les liens des messages et les onglets ne restent plus bleus.

## [0.0.86] - 2026-12-22

### Corrigé
Site Menu 1.0.11 : couleurs du menu lisibles avec tous les modèles de l’Éditeur de thèmes (issue #84).

## [0.0.85] - 2026-12-22

### Ajouté
- `tools/fontawesome.php` : écrit à nouveau les icônes de Site Menu à partir du paquet npm de Font Awesome Free, pour passer à une nouvelle version (issue #83).

### Modifié
Site Menu 1.0.10 : nouveau fonctionnement du menu, avec des sous-menus au survol et au clavier, un bouton « Menu » sur petit écran, la page en cours signalée, les icônes de Font Awesome 7 et une page d’administration revue (issue #83).

## [0.0.84] - 2026-12-22

### Modifié
Dans l’administration en français, quatre extensions portent un nom français (décision de Bryx, issue #81) : « Publicités » (Advertisements 1.0.10), « Panneau d’accueil » (Home Panel 1.0.12), « Menu du site » (Site Menu 1.0.9) et « Éditeur de thèmes » (Theme Editor 1.0.13). SEO Suite 1.0.11 cite l’éditeur de thèmes sous ce nom.

## [0.0.83] - 2026-12-22

### Ajouté
- Le contrôle `language` de `tools/check.php` vérifie la typographie des textes français : espaces insécables et apostrophes (issue #81).
- `CLAUDE.md` : section « Textes et traductions », avec le vocabulaire commun des extensions.

### Modifié
Textes français et anglais des 11 extensions revus, avec un seul vocabulaire aligné sur le pack français de phpBB (issue #81) : Advertisements 1.0.9, Automatic Polls 1.0.25, Board Reset 1.0.6, Home Panel 1.0.11, Member Toolkit 1.0.3, Post Toolkit 1.1.13, Recycle Bin 1.0.8, SEO Suite 1.0.10, Site Menu 1.0.8, Theme Editor 1.0.12 et Whois 1.0.5.

## [0.0.82] - 2026-12-22

### Modifié
Theme Editor 1.0.11 : la barre d’onglets est présente dès la liste des thèmes, et les filtres des listes de fichiers prennent le même esprit (issue #80).

## [0.0.81] - 2026-12-22

### Modifié
Onglets des pages d’administration redessinés dans la présentation commune des 11 extensions, dont chacune gagne une version corrective (issue #79). Les filtres de « Qui a réagi ? » (Member Toolkit 1.0.2) prennent le même style.

## [0.0.80] - 2026-12-22

### Ajouté
Contrôle `shared` de `tools/check.php` : les fichiers communs des pages d’administration sont les mêmes dans toutes les extensions qui les utilisent (issue #78).

### Modifié
Chaque extension a une seule entrée dans *Extensions › Bryxfr*, avec des onglets par fonction, et toutes les pages d’administration ont la même présentation (issue #78) : Advertisements 1.0.7, Automatic Polls 1.0.23, Board Reset 1.0.4, Home Panel 1.0.9, Member Toolkit 1.0.1, Post Toolkit 1.1.11, Recycle Bin 1.0.6, SEO Suite 1.0.8, Site Menu 1.0.6, Theme Editor 1.0.9 et Whois 1.0.3.

## [0.0.79] - 2026-12-22

### Sécurité
Advertisements 1.0.6, Theme Editor 1.0.8, SEO Suite 1.0.7 et Post Toolkit 1.1.10 ne proposent plus leurs fichiers aux caches partagés, qui pouvaient garder les cookies de session joints par phpBB (issue #77).

## [0.0.78] - 2026-12-22

### Modifié
Post Toolkit 1.1.9 reprend les fonctions d’Edit History, sans reprise de ses données. Le dossier `bryxfr/edithistory` est retiré (issue #74).

## [0.0.77] - 2026-12-22

### Modifié
SEO Suite 1.0.6 reçoit le favicon du forum, envoyé par fichier (issue #75).

## [0.0.76] - 2026-12-22

### Ajouté
Board Reset 1.0.3 peut garder les comptes des membres et les dates du forum, avec une case à cocher avant la remise à zéro (issue #76).

## [0.0.75] - 2026-12-22

### Modifié
Avatar Resize et Badges and Levels deviennent une seule extension, Member Toolkit (`bryxfr/membertoolkit` 1.0.0), sans reprise des données des anciennes. Les dossiers `bryxfr/avatarresize` et `bryxfr/badges` sont retirés (issue #73).

## [0.0.74] - 2026-12-22

### Modifié
BBCode Box devient Post Toolkit (`bryxfr/posttoolkit` 1.1.8) et SEO Meta devient SEO Suite (`bryxfr/seosuite` 1.0.5), sans reprise des données des anciennes extensions. Les dossiers `bryxfr/bbcodebox` et `bryxfr/seometa` sont retirés (issue #72).

## [0.0.73] - 2026-12-22

### Supprimé
Extension `bryxfr/activity24hours`, reprise par Home Panel (homepage 1.0.8, issue #70).

## [0.0.72] - 2026-12-22

### Supprimé
Extension `bryxfr/reactions`, reprise par Badges and Levels (badges 1.0.4, issue #71).

## [0.0.71] - 2026-12-22

### Modifié
Board Reset 1.0.2 laisse aussi en place les fichiers des styles et des langues ajoutés (issue #66).

## [0.0.70] - 2026-12-22

### Modifié
badges 1.0.4 reprend les fonctions et les données de Reactions, avec un interrupteur pour chaque fonction. Le dossier `bryxfr/reactions` (1.0.3) sera retiré une fois la reprise faite sur le forum en ligne : désactiver puis activer Badges and Levels dans l’ACP (issue #71).

## [0.0.69] - 2026-12-22

### Modifié
homepage 1.0.8 reprend Activity Overview : l’aperçu de l’activité devient un bloc de Home Panel. Le dossier `bryxfr/activity24hours` (1.0.4) sera retiré une fois la reprise faite sur le forum en ligne : désactiver puis activer Home Panel dans l’ACP (issue #70).

## [0.0.68] - 2026-12-22

### Supprimé
Extension `bryxfr/memberavatar`, reprise par Avatar Resize (avatarresize 1.0.2, issue #69).

## [0.0.67] - 2026-12-22

### Modifié
avatarresize 1.0.2 reprend Member Avatar, avec un interrupteur pour chaque fonction ; GD n’est plus exigé pour activer l’extension. Le dossier `bryxfr/memberavatar` (1.0.2) sera retiré une fois la reprise faite sur le forum en ligne : désactiver puis activer Avatar Resize dans l’ACP (issue #69).

## [0.0.66] - 2026-12-22

### Modifié
Board Reset 1.0.1 laisse les fichiers de toutes les extensions en place (issue #66).

## [0.0.65] - 2026-12-22

### Supprimé
Extensions `bryxfr/imagehost`, `bryxfr/mentions` et `bryxfr/postmodels`, reprises par BBCode Box (bbcodebox 1.1.7, issue #68).

## [0.0.64] - 2026-12-22

### Ajouté
Extension `bryxfr/boardreset` 1.0.0 (Board Reset) : remise du forum dans l’état d’une nouvelle installation de phpBB, après une sauvegarde vérifiée et une confirmation. L’activer n’efface rien (issue #66).

## [0.0.63] - 2026-12-22

### Supprimé
Extensions `bryxfr/seourls`, `bryxfr/sitemap` et `bryxfr/robots`, reprises par SEO Meta (seometa 1.0.4, issue #65).

## [0.0.62] - 2026-12-22

### Modifié
bbcodebox 1.1.7 reprend les fonctions et les données de imagehost 1.0.6, mentions 1.0.4 et postmodels 1.0.7, dont les dossiers seront retirés une fois la reprise faite sur le forum en ligne : désactiver puis activer BBCode Box dans l’ACP (issue #68).

## [0.0.61] - 2026-12-22

### Modifié
SEO Meta 1.0.3 reprend SEO Urls, Sitemap et Robots, avec leurs réglages et leurs adresses. Les trois anciennes extensions (seourls 1.0.9, sitemap 1.0.3, robots 1.0.4) restent dans le dépôt jusqu’à la reprise sur le forum (issue #65).

## [0.0.60] - 2026-12-22

### Supprimé
Fichier d’état du déploiement FTP (`bryxfr/.ftp-deploy-sync-state.json`), ajouté au `.gitignore` et exclu de l’envoi : seul le serveur garde le sien, que l’action tient à jour (issue #67).

## [0.0.59] - 2026-12-22

### Supprimé
Extensions `bryxfr/contactadmin` (Contact Admin) et `bryxfr/nightmode` (Night Mode), décision de Bryx. homepage 1.0.7, sitemenu 1.0.5 et theme 1.0.7 ne font plus référence à Night Mode (issue #64).

## [0.0.58] - 2026-12-22

### Modifié
Les images se choisissent par l’envoi d’un fichier, plus par une adresse à saisir : advertisements 1.0.5 (images des publicités), seometa 1.0.2 (image de partage) et theme 1.0.6 (champ d’adresse retiré). Les adresses déjà enregistrées restent utilisées (issue #63).

## [0.0.57] - 2026-12-22

### Corrigé
Theme Editor laisse Night Mode choisir les couleurs en mode nuit, et le journal de l’ACP inscrit le nom des pages à l’activation des extensions : advertisements 1.0.4, autopolls 1.0.22, bbcodebox 1.1.6, contactadmin 1.0.4, homepage 1.0.6, imagehost 1.0.5, postmodels 1.0.6, recyclebin 1.0.5, robots 1.0.3, seourls 1.0.8, sitemenu 1.0.4, theme 1.0.5, et nightmode 1.0.8 (issue #62).

## [0.0.56] - 2026-12-21

### Corrigé
Défauts trouvés par les tests élargis (issue #61) : imagehost 1.0.4 accepte les images WebP sous PHP 7.2 ; sitemenu 1.0.3, homepage 1.0.5 et nightmode 1.0.7 rendent la barre de liens et le panneau d’accueil lisibles en mode nuit.

## [0.0.55] - 2026-12-21

### Modifié
Dossier `Tools/` renommé `tools/`, en minuscules, choix de Bryx : lancer désormais `php tools/check.php` (issue #60).

## [0.0.54] - 2026-12-21

### Modifié
bryxfr/seourls 1.0.7 : `adm/index.php` n’est plus redirigé vers `adm/`, et l’ACP ouverte sans identifiant de session ne tourne plus en boucle (issue #59).

## [0.0.53] - 2026-12-21

### Ajouté
Dossier `Tools/` : le script `check.php` contrôle la syntaxe PHP, les `composer.json`, EPV et les packs de langue `en` et `fr` de toutes les extensions (issue #60).

## [0.0.52] - 2026-12-21

### Modifié
Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique, choix de Bryx : advertisements 1.0.3, autopolls 1.0.21, bbcodebox 1.1.5, contactadmin 1.0.3, homepage 1.0.4, imagehost 1.0.3, postmodels 1.0.5, recyclebin 1.0.4, robots 1.0.2, seourls 1.0.6, sitemenu 1.0.2, theme 1.0.4 (issue #58).

## [0.0.51] - 2026-12-21

### Modifié
Pages ACP des extensions bryxfr regroupées dans la catégorie « Bryxfr » de l’onglet Extensions : advertisements 1.0.2, autopolls 1.0.20, bbcodebox 1.1.4, contactadmin 1.0.2, homepage 1.0.3, imagehost 1.0.2, postmodels 1.0.4, recyclebin 1.0.3, robots 1.0.1, seourls 1.0.5, sitemenu 1.0.1, theme 1.0.3 (issue #58).

## [0.0.50] - 2026-12-21

### Modifié
bryxfr/memberavatar 1.0.1 : vignette produite par la fonction d’avatar de phpBB, aux proportions gardées (issue #57).

## [0.0.49] - 2026-12-21

### Modifié
bryxfr/reactions 1.0.2 : formulaires POST, panneau « Qui a réagi ? », notifications mises à jour et courriel en option, encadré avec extraits (issue #56).

## [0.0.48] - 2026-12-21

### Modifié
bryxfr/edithistory 1.0.1 : options de mise en forme enregistrées, restauration sans doublon ni test de permissions, messages en attente de l’auteur, nettoyage des versions orphelines (issue #55).

## [0.0.47] - 2026-12-21

### Modifié
bryxfr/whois 1.0.2 : lien rapide, adresses IP des journaux reliées, liens Whois de phpBB vers la page, bouton Copier (issue #54).

## [0.0.46] - 2026-12-21

### Modifié
bryxfr/seometa 1.0.1 : pages minces en noindex, image de partage tirée du sujet, données structurées complètes (issue #53).

## [0.0.45] - 2026-12-21

### Modifié
bryxfr/contactadmin 1.0.1 : suivi des demandes, contrôles des invités, essais de la confirmation visuelle, copie, fichier joint (issue #52).

## [0.0.44] - 2026-12-21

### Modifié
bryxfr/mentions 1.0.3 : la suppression des données retire aussi les e-mails de notification gardés par phpBB (issue #51).

## [0.0.43] - 2026-12-21

### Modifié
bryxfr/badges 1.0.3 : requête de purge des e-mails de notification conforme à EPV (issue #50).

## [0.0.42] - 2026-12-21

### Modifié
bryxfr/badges 1.0.2 : recomptes exacts à chaque changement, réactions recomptées, e-mail de passage de niveau, suppression des e-mails de notification à la purge (issue #50).

## [0.0.41] - 2026-12-21

### Modifié
bryxfr/activity24hours 1.0.3 : visites enregistrées, historique des records sur six semaines et tâche planifiée (issue #49).

## [0.0.40] - 2026-12-21

### Modifié
- Sitemap 1.0.2 : fichiers lus à partir de leur premier sujet, date propre à chaque fichier dans l’index, en-tête noindex (#48).

## [0.0.39] - 2026-12-21

### Modifié
- Advertisements 1.0.1 : AdSense chargé après consentement, blocs à taille fixe chargés à l’approche, comptage des affichages et clics des images (#47).

## [0.0.38] - 2026-12-21

### Modifié
- Night Mode 1.0.6 : icônes sombres des forums et des sujets, couleurs écrites éclaircies en apparence sombre, onglets synchronisés, couleur de barre mobile (#46).

## [0.0.37] - 2026-12-21

### Modifié
- Post Templates 1.0.3 : variables du destinataire, de l’adresse du message et liens BBCode, champs sécurisés, réponse rapide, aperçu et duplication dans l’ACP (#45).

## [0.0.36] - 2026-12-21

### Modifié
- Image Hosting 1.0.1 : images fixes en WebP, profil de couleurs gardé, animations gardées, limites d’envoi, panneau « Mes images » dans l’éditeur, filtre et suppression par adresse dans l’ACP (#44).

## [0.0.35] - 2026-12-21

### Modifié
- Extension `bryxfr/mentions` (Mentions) 1.0.2 : pseudo et couleur actuels,
  ennemis jamais avertis, notifications lues avec le sujet, avatars dans les
  suggestions (issue #43).

## [0.0.34] - 2026-12-21

### Modifié
- Extension `bryxfr/bbcodebox` (BBCode Box) 1.1.3 : effets `[fx=fade|fliph|flipv]`,
  texte défilant `[scroll]`, alias `[strike]` et trois polices de plus
  (issue #42).

## [0.0.33] - 2026-12-21

### Modifié
- Extension `bryxfr/homepage` (Home Panel) 1.0.2 : bannière de bienvenue, barre de
  liens rapides, actualités au choix (nouveaux sujets, sujets actifs,
  messages récents) par forum, réglages en cache (issue #41).

## [0.0.32] - 2026-12-21

### Modifié
- Extension `bryxfr/avatarresize` (Avatar Resize) 1.0.1 : métadonnées retirées
  sans réencodage, profil de couleurs gardé, refus des images piégées et
  commande pour les avatars déjà envoyés (issue #40).

## [0.0.31] - 2026-12-21

### Modifié
- Extension `bryxfr/theme` (Theme Editor) 1.0.2 : brouillon par ressource
  (couleurs, images, chaque feuille de style, script et template), onglets,
  aperçu en direct, 24 modèles de design, remplacement de toutes les images de
  prosilver avec éditeur d’image, options des fichiers CSS et JavaScript,
  templates par groupe (issue #39).

## [0.0.30] - 2026-12-21

### Ajouté
- Extension `bryxfr/robots` (Robots) 1.0.0 : fichier `robots.txt` généré par
  le forum et gestion des robots (robots d’IA, robots indésirables, refus
  d’accès facultatif) depuis l’ACP (issue #33), listée dans `README.md`.

## [0.0.29] - 2026-12-21

### Ajouté
- Extension `bryxfr/sitemenu` (Site Menu) 1.0.0, menu de liens personnalisés
  sous l’en-tête, vide à l’installation (issue #26), listée dans `README.md`.

## [0.0.28] - 2026-12-21

### Ajouté
- Workflow GitHub Actions `deploy-ftp.yml` (issue #25) : envoi FTP du seul
  dossier `bryxfr/` à chaque push sur `master` qui le modifie, ou à la
  demande. Identifiants dans les secrets du dépôt ; exception à la règle
  « aucune GitHub Action » accordée par Bryx.

## [0.0.27] - 2026-12-21

### Corrigé
- Suppression complète des données (issue #22) : préférences de notification
  de `bryxfr/reactions` et `bryxfr/badges`, cache du forum pour
  `bryxfr/activity24hours`, `bryxfr/bbcodebox`, `bryxfr/homepage`,
  `bryxfr/mentions`, `bryxfr/postmodels`, `bryxfr/reactions`,
  `bryxfr/sitemap` et `bryxfr/whois` (versions 1.0.1).

## [0.0.26] - 2026-12-21

### Ajouté
- Extension `bryxfr/theme` (Theme Editor) 1.0.0, écrite de zéro (lot 5,
  issue #21), listée dans `README.md`.

## [0.0.25] - 2026-12-21

### Ajouté
- Extension `bryxfr/bbcodebox` (BBCode Box) 1.0.0, écrite de zéro (lot 4,
  issue #20), listée dans `README.md`.

## [0.0.24] - 2026-12-21

### Ajouté
- Extension `bryxfr/imagehost` (Image Hosting) 1.0.0, écrite de zéro (lot 4,
  issue #20), listée dans `README.md`.

## [0.0.23] - 2026-12-21

### Ajouté
- Extension `bryxfr/mentions` (Mentions) 1.0.0, écrite de zéro (lot 4,
  issue #20), listée dans `README.md`.

## [0.0.22] - 2026-12-21

### Ajouté
- Extension `bryxfr/postmodels` (Post Templates) 1.0.0, écrite de zéro
  (lot 4, issue #20), listée dans `README.md`.

## [0.0.21] - 2026-12-21

### Ajouté
- Extension `bryxfr/advertisements` (Advertisements) 1.0.0, écrite de zéro
  (lot 3, issue #19), listée dans `README.md`. Le lot 3 est complet.

## [0.0.20] - 2026-12-21

### Ajouté
- Extension `bryxfr/homepage` (Home Panel) 1.0.0, écrite de zéro (lot 3,
  issue #19), listée dans `README.md`.

## [0.0.19] - 2026-12-21

### Ajouté
- Extension `bryxfr/badges` (Badges and Levels) 1.0.0, écrite de zéro
  (lot 3, issue #19), listée dans `README.md`.

## [0.0.18] - 2026-12-21

### Ajouté
- Extension `bryxfr/reactions` (Reactions) 1.0.0, écrite de zéro (lot 3,
  issue #19), listée dans `README.md`.

### Corrigé
- `bryxfr/nightmode` 1.0.2 : la feuille de style sombre se charge aussi sur
  les pages des extensions (adresses `app.php/…`).

## [0.0.17] - 2026-12-21

### Ajouté
- Extension `bryxfr/edithistory` (Edit History) 1.0.0, écrite de zéro
  (lot 3, issue #19), listée dans `README.md`.

## [0.0.16] - 2026-12-21

### Ajouté
- Extension `bryxfr/contactadmin` (Contact Admin) 1.0.0, écrite de zéro
  (lot 2, issue #18), listée dans `README.md`. Le lot 2 est complet.

## [0.0.15] - 2026-12-21

### Ajouté
- Extension `bryxfr/whois` (Whois) 1.0.0, écrite de zéro (lot 2, issue #18),
  listée dans `README.md`.

### Corrigé
- `bryxfr/nightmode` 1.0.1 : en apparence claire, le bouton de l’en-tête
  n’affiche plus que la lune.

## [0.0.14] - 2026-12-21

### Ajouté
- Extension `bryxfr/nightmode` (Night Mode) 1.0.0, écrite de zéro (lot 2,
  issue #18), listée dans `README.md`.

## [0.0.13] - 2026-12-21

### Ajouté
- Extension `bryxfr/activity24hours` (Activity Overview) 1.0.0, écrite de zéro
  (lot 2, issue #18), listée dans `README.md`.

## [0.0.12] - 2026-12-21

### Modifié
- Documentation du dépôt en français (issue #17) : `README.md`, `CLAUDE.md` et
  ce journal à la racine, README et CHANGELOG de `bryxfr/autopolls`
  (1.0.19), `bryxfr/recyclebin` (1.0.2) et `bryxfr/seourls` (1.0.1). Le code
  et ses commentaires restent en anglais.
- `CLAUDE.md` indique qu’un démon Docker arrêté dans une session cloud peut
  être démarré avec `dockerd`.

## [0.0.11] - 2026-12-21

### Ajouté
- Quatre nouvelles extensions écrites de zéro (issues #15 et #16) :
  `bryxfr/memberavatar`, `bryxfr/seometa`, `bryxfr/sitemap` et
  `bryxfr/avatarresize`, chacune en 1.0.0, listées dans `README.md`.

### Modifié
- `CLAUDE.md` : le code et ses commentaires restent en anglais ; le reste du
  dépôt peut être en français.

## [0.0.10] - 2026-12-20

### Modifié
- Le dépôt `bryxfr/phpbb_ext` est renommé `bryxfr/extension` (issue #14) :
  `CLAUDE.md`, `README.md` et ce journal utilisent le nouveau nom.
- Le projet Docker Compose `phpbb_ext` devient `extension` : ses volumes sont
  désormais `extension_mariadb_data` et `extension_phpbb_data`. Les anciens
  volumes `phpbb_ext_*` ne servent plus : un nouveau forum est installé, et les
  anciens volumes peuvent être supprimés avec `docker volume rm
  phpbb_ext_mariadb_data phpbb_ext_phpbb_data`.

## [0.0.9] - 2026-12-20

### Modifié
- Les fichiers de l’image phpBB passent de `docker/phpbb/` à la racine de
  `docker/` (`Dockerfile`, `docker-entrypoint.sh`, `conf/`, `archives/`), le
  dossier ne contenant que cette image. `docker-compose.yml` construit depuis
  `./docker` ; `.gitignore`, `README.md` et le commentaire du `Dockerfile`
  pointent vers `docker/archives/` (issue #13). Une archive déjà placée dans
  `docker/phpbb/archives/` doit être déplacée dans `docker/archives/`.

## [0.0.8] - 2026-12-20

### Corrigé
- Dans GitHub Codespaces, le forum utilisait `localhost` pour ses adresses
  absolues (redirections après connexion ou déconnexion, e-mails, flux) :
  phpBB les construit à partir du `server_name` enregistré dans le forum, et
  l’installation écrivait toujours `localhost`, `http://` et le port 8080. Le
  conteneur phpBB détermine maintenant l’adresse publique du forum
  (`PHPBB_PUBLIC_URL`, sinon l’adresse redirigée du Codespace à partir de
  `CODESPACE_NAME` et `GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN`, sinon
  `http://localhost:<PHPBB_PORT>/`), installe phpBB avec elle et l’écrit dans
  les paramètres du serveur et des cookies du forum à chaque démarrage : un
  forum existant suit un nouveau Codespace ou un retour sur un ordinateur
  (issue #12).

### Modifié
- `docker-compose.yml` transmet `PHPBB_PUBLIC_URL`, `CODESPACE_NAME` et
  `GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN` au conteneur phpBB ;
  `.env.example` documente `PHPBB_PUBLIC_URL`.
- Le Codespace reconstruit l’image phpBB au démarrage (`docker compose up -d
  --build`) : une modification de l’image s’applique sans reconstruction
  manuelle.
- `README.md` décrit l’adresse du forum et renvoie vers `CLAUDE.md`, nouveau
  nom des règles de travail.

## [0.0.7] - 2026-12-20

### Modifié
- `AGENTS.md` traduit en anglais et mis à jour : la section obsolète Codex
  Cloud (chemins `/workspace/...`, scripts d’aide MariaDB) est remplacée par
  l’environnement de test Docker du dépôt, et l’absence du dossier `Tools` est
  signalée.

## [0.0.6] - 2026-12-20

### Corrigé
- `docker-compose.yml` montait `./autopolls`, `./recyclebin` et `./seourls`,
  qui n’existent plus depuis le déplacement des extensions dans `bryxfr/` :
  Docker aurait créé des dossiers vides. Tout le dossier `bryxfr/` est
  désormais monté comme `ext/bryxfr/` : une nouvelle extension est disponible
  sans modifier le fichier.
- La première installation ne change plus le propriétaire des fichiers
  d’extension montés (le `chown -R` de la racine web saute `ext/bryxfr/`), ce
  qui pouvait rendre les fichiers du dépôt en lecture seule pour l’utilisateur
  sous Linux et dans GitHub Codespaces.

### Modifié
- Les noms « Code Ami » restés du dépôt source `bryxfr/codeami` sont remplacés
  par des noms neutres : projet Docker Compose `phpbb_ext`, image
  `bryxfr/phpbb-test`, fichiers et préfixe de journal `phpbb-test`, nom du
  forum « phpBB extensions test ». Le nom du projet Compose ayant changé, les
  anciens volumes `codeami_*` ne servent plus : un nouveau forum est installé,
  et les anciens volumes peuvent être supprimés avec `docker volume rm
  codeami_mariadb_data codeami_phpbb_data`.
- `README.md`, `CHANGELOG.md`, commentaires et messages de journal traduits en
  anglais. Le README liste les noms affichés des extensions et les règles de
  version.

## [0.0.5] - 2026-12-20

### Modifié
- Environnement de test Docker copié du dépôt `bryxfr/codeami` à la racine du
  dépôt `bryxfr/phpbb_ext`, à côté des extensions.
- `docker-compose.yml` monte `autopolls/`, `recyclebin/` et `seourls/`
  directement dans `ext/bryxfr/` : plus besoin de cloner `phpbb_ext` à côté.

### Supprimé
- `docker-compose.ext.yml` et la variable `PHPBB_EXT_PATH`, devenus inutiles.

## [0.0.4] - 2026-12-20

### Ajouté
- `docker-compose.ext.yml` : monte une copie locale du dépôt
  `bryxfr/phpbb_ext` dans `ext/bryxfr/` (emplacement défini par
  `PHPBB_EXT_PATH`), pour tester les extensions en direct.

### Corrigé
- Apache : `mod_rewrite` activé et fichiers `.htaccess` lus (`AllowOverride
  All` sur `/var/www/`), comme un hébergement mutualisé. Les protections de
  phpBB (`config.php`, `store/`…) et les adresses réécrites des extensions
  s’appliquent désormais.

## [0.0.3] - 2026-12-20

### Supprimé
- Références à d’anciens projets (README, commentaires, image Docker) et le
  dossier d’extensions monté dans phpBB.
- Adresse de l’administrateur de test remplacée par `admin@example.com`.

## [0.0.2] - 2026-12-20

### Corrigé
- Erreur 500 de phpBB dans l’environnement `development` : l’archive
  officielle ne contient pas `config/development/`. Ce dossier est repris du
  dépôt phpBB (`release-3.3.20`) avec `require_dev_dependencies: false`, copié
  dans l’image et restauré au démarrage s’il manque.

## [0.0.1] - 2026-12-20

### Ajouté
- Environnement de test Docker Compose : phpBB 3.3.20 (PHP 8.1 + Apache),
  MariaDB 10.11, phpMyAdmin 5 et Mailpit.
- Installation automatique de phpBB au premier démarrage (installateur en
  ligne de commande), e-mails envoyés à Mailpit en SMTP.
- Configuration GitHub Codespaces (`.devcontainer/`) avec Docker-in-Docker et
  redirection des ports 8080, 8081 et 8025.
- Prise en charge des en-têtes `X-Forwarded-*` pour que les adresses générées
  par phpBB soient correctes derrière le proxy de Codespaces.
- Fichiers `README.md`, `VERSION`, `.env.example` et `.editorconfig`.
