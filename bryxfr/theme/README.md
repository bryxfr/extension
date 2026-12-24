# Theme Editor (bryxfr/theme)

Personnalise prosilver depuis l’administration sans modifier aucun fichier du style : plusieurs thèmes, un assistant qui donne un style en quatre questions, un atelier où le forum se modifie à côté des paramètres (24 modèles de couleurs, couleurs calculées à partir de deux couleurs, polices, tailles et formes), remplacement de toutes les images de prosilver avec un éditeur d’image, feuilles de style, scripts et templates. Tout s’essaie dans un aperçu en direct avant d’être publié. Une publication peut attendre une date, et l’on revient d’un clic à une version antérieure. Un thème entier s’exporte dans un fichier et s’importe. Un thème peut être programmé entre deux dates.

## Prérequis

- phpBB 3.3.2 ou supérieur (3.3.x), PHP 7.2 ou supérieur, extension PHP `json`.
- Le dossier `files/` du forum doit être accessible en écriture (comme pour les pièces jointes).

## Installation

1. Copier l’extension dans `ext/bryxfr/theme/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Theme Editor**. Le thème principal « prosilver » est créé et actif ; il ne change rien tant qu’il n’est pas modifié.
3. Extensions › Bryxfr › Éditeur de thèmes du forum.

## Mes thèmes

- **Une carte par thème** : une vignette, son état (actif, brouillons en attente, période ou publication programmée) et la date de sa dernière publication. La vignette est dessinée avec les couleurs, les formes, la police, le logo et l’image de fond publiés ; le CSS, le JavaScript et les templates n’y apparaissent pas.
- **Modifier** ouvre le thème dans l’atelier, **Activer** en fait le thème habituel. Le bouton **…** donne les autres actions : versions publiées, exporter, programmer, dupliquer, supprimer, renommer.
- **Fondateurs seulement** : créer un thème (avec l’assistant, depuis prosilver ou par copie d’un autre thème), importer, renommer, dupliquer, activer, programmer, supprimer. Le thème principal garde son nom. Le thème principal, le thème actif et le thème habituel ne peuvent pas être supprimés ; une suppression demande confirmation.
- Deux onglets : **Mes thèmes** et **Atelier**, qui ouvre le thème actif en pleine fenêtre ; « Mes thèmes » ramène à cette page.

## Calendrier

- Sous les cartes, une ligne montre les thèmes qui s’afficheront pendant les 12 prochains mois, et un drapeau chaque publication programmée. En dessous, les périodes et les publications programmées sont dans l’ordre des dates.
- Le **thème habituel** est celui activé à la main. Entre deux dates, un **thème programmé** prend sa place ; ensuite, le thème habituel revient tout seul.
- **Fondateurs seulement** : ajouter, modifier et supprimer une période, 50 au maximum. Les autres administrateurs les voient.
- **Début vide** : la période commence tout de suite. **Fin vide** : à la date de début, le thème devient le thème habituel et la période disparaît de la liste.
- **Chaque année** : la période revient aux mêmes dates, à partir de l’année de début. Elle peut passer d’une année à l’autre et dure un an au maximum. Le 29 février devient le 1er mars les autres années.
- **Périodes qui se croisent** : celle qui a commencé en dernier passe avant, puis l’autre reprend si elle n’est pas terminée. De deux périodes qui commencent ensemble, la plus courte passe avant.
- **Activer un thème pendant une période** change le thème habituel : il s’affiche à la fin de la période.
- Les dates sont à l’heure du forum (*Général › Paramètres du forum*), changements d’heure compris ; la page indique l’heure actuelle du forum.
- Le changement se fait à la première page affichée après l’heure prévue, sans tâche planifiée.
- Un thème supprimé perd ses périodes. Un thème remplacé par une importation les garde, mais sa publication programmée est annulée. Les périodes ne font partie ni d’une copie, ni d’un fichier exporté.

## Export et import

- **Exporter** (bouton « … » de chaque thème) enregistre tout le thème dans un seul fichier `theme-{nom}-{date}.json` : couleurs, police, tailles, contenu des images, feuilles de style et scripts avec leurs options, templates, versions publiées et brouillons. Il n’y manque que les dates de modification. Le fichier ne contient rien sur le forum lui-même.
- **Importer un thème**, sous les cartes (**fondateurs seulement**) : le fichier devient **un nouveau thème**, avec le nom choisi ou celui qu’il avait à l’export (« (copie) » est ajouté s’il est pris), ou **remplace tout le contenu d’un thème**, y compris le thème principal et le thème actif. Le thème remplacé garde son nom et reste actif ou inactif. Une confirmation est demandée ; si le thème est actif, le forum change aussitôt.
- Ce que le thème remplacé avait de publié reste dans ses versions, où l’on peut y revenir. Ses brouillons sont perdus : pour les garder, exporter le thème avant de le remplacer.
- Le fichier est vérifié en entier avant d’écrire quoi que ce soit, avec les mêmes limites que l’éditeur (images, noms, taille et encodage du code, couleurs, options). Au premier contenu incorrect, il est refusé et l’élément est nommé.
- Un élément inconnu de ce forum (image ou template absent de sa version de prosilver) ou une image sans contenu est laissé de côté et signalé. Un template publié qui contient une erreur est conservé en brouillon.
- 20 Mio au maximum, ou moins si PHP limite davantage les envois (`upload_max_filesize`, `post_max_size`) ; la page indique la limite.
- N’importer que des fichiers de confiance : le CSS, le JavaScript et les templates s’exécutent sur le forum.

## Atelier

Le forum d’un côté, ses paramètres de l’autre. Chaque changement se voit aussitôt et s’enregistre tout seul dans le brouillon ; les visiteurs ne voient rien avant la publication.

- **Aperçu** : les vraies pages du forum, en largeur d’ordinateur, de tablette ou de téléphone.
- **Modifier** : un clic sur une partie du forum (logo, titre, barre de navigation, ligne d’une liste, icône, message, citation, bouton, champ, fond, etc.) ouvre ses paramètres et les signale. La partie sous le curseur est entourée et porte son nom. « Au même endroit » propose les parties qui l’entourent, par exemple le fond derrière un message.
- **Parcourir** : les liens de l’aperçu se suivent comme sur le forum. Ceux qui agissent (déconnexion, suppression, etc.) ne s’ouvrent pas, et les formulaires qui écrivent sur le forum ne partent pas.
- **Cinq rubriques de paramètres** : Général, En-tête, Listes des forums, Messages, Boutons et formulaires, avec leurs couleurs, leurs tailles et leurs images. En ouvrir une affiche la page du forum qui convient. **Trois rubriques de code** : CSS, JavaScript et Templates, décrites plus bas.
- **Annuler et rétablir** : les deux boutons, ou Ctrl+Z et Ctrl+Y. Quand un fichier de code est ouvert, ils portent sur ce fichier.
- **Publier** : le bouton indique le nombre de modifications en attente et ouvre leur liste, avec l’ancienne et la nouvelle valeur. Chacune peut être annulée, ou tout abandonné. Le code y est aussi et part avec le reste ; il est réservé aux fondateurs.
- Une erreur dans un template bloque toute la publication et est signalée : rien n’est publié à moitié.
- Si un autre administrateur a modifié le thème entre-temps, rien n’est écrasé : l’enregistrement ou la publication est refusé avec un message et un bouton pour rouvrir la page.
- **Connexion coupée** : les changements restent dans l’atelier et sont envoyés dès que possible. **Session terminée** : ils sont repris à la prochaine ouverture de l’atelier, dans le même onglet du navigateur.
- Avec un téléphone, l’aperçu est en haut et les paramètres en dessous. Avec un clavier, tout est accessible.

### Assistant

- Quatre questions : l’ambiance (huit modèles de couleurs ou une couleur au choix), les formes, l’espace entre les lignes et la taille du texte. L’aperçu montre à chaque fois la page du forum qui convient.
- Il s’ouvre après la création d’un thème avec « Partir de : Assistant », et depuis la première rubrique de l’atelier pour un thème existant. Les réponses qui correspondent déjà au thème sont signalées.
- **Continuer** sans répondre laisse le thème tel qu’il est ; **Retour** revient à la question précédente. L’assistant se quitte à tout moment, sans rien perdre.
- Une réponse change les mêmes paramètres que les autres rubriques : tout reste modifiable ensuite. Choisir une ambiance remplace les couleurs choisies à la main ; « Annuler » les rend.

### Publier à une date

- **Choisir une date…**, dans la liste des modifications : la publication se fera toute seule, à l’heure du forum. Seules les modifications de la liste au moment du choix sont retenues ; l’atelier peut continuer à servir entre-temps, et ce qui est publié d’ici là reste.
- Une seule publication programmée par thème. L’atelier l’indique en haut de la page, et la liste des modifications permet de l’annuler ; publier maintenant ou choisir une autre date la remplace.
- Une publication programmée qui contient du code ne peut être changée ou annulée que par un fondateur.
- Elle se fait à la première page affichée après l’heure prévue, sans tâche planifiée. Si un template contient une erreur ce jour-là, par exemple après une mise à jour de phpBB, il reste en brouillon et le reste est publié.
- Elle publie les modifications du thème, qu’il soit actif ou non. Pour qu’un thème prenne la place d’un autre à une date, voir **Calendrier**.

### Versions publiées

- Le bouton **Versions** donne les 20 dernières versions publiées du thème : la date, la personne, les deux couleurs et ce qui a changé. Chaque publication en garde une, d’où qu’elle vienne : atelier, importation, publication programmée.
- **Choisir une version** la montre dans l’aperçu, sans rien changer pour les visiteurs ni pour le brouillon. L’aperçu ne montre pas le code ; il est alors nommé.
- **Revenir à cette version** la publie, après une confirmation. Ce retour est lui-même une version : on peut donc l’annuler de la même façon. Le brouillon garde ses propres modifications.
- Les administrateurs qui ne sont pas fondateurs reviennent aux couleurs, tailles, formes et images d’une version ; le code reste comme il est.
- Les versions ne font partie ni d’une copie, ni d’un fichier exporté. Elles sont supprimées avec le thème. Une image utilisée par une version reste sur le serveur.

### Couleurs

- **Deux couleurs suffisent** : la **couleur principale** (en-tête, fonds) et la **couleur d’accent** (catégories, liens, boutons). Les 25 couleurs du forum en découlent et les textes restent lisibles. La couleur d’accent suit elle-même la couleur principale tant qu’elle n’est pas choisie.
- **24 modèles** (Océan, Ciel, Lagon, Turquoise, Menthe, Forêt, Sapin, Olive, Sable, Soleil, Mandarine, Corail, Framboise, Bordeaux, Rose, Orchidée, Prune, Lavande, Indigo, Marine, Acier, Ardoise, Graphite, Chocolat), et prosilver.
- **Chaque couleur** peut être choisie à la main dans sa rubrique ; elle ne suit alors plus les autres, jusqu’au bouton « Automatique ». Un contraste trop faible (moins de 4,5, WCAG) est signalé.
- **Thèmes faits avant la version 1.0.23** : ils gardent exactement leurs couleurs. L’atelier reconnaît le modèle ou la couleur principale dont elles viennent ; celles qui en diffèrent sont marquées comme choisies à la main.
- **Mode nuit** : avec l’extension Night Mode (1.0.9 ou plus récent), chaque thème a sa version de nuit, calculée à partir de ses couleurs à la publication. Il n’y a rien à régler.

### Textes et formes

| Paramètre | Limites | prosilver |
|---|---|---|
| Police | 7 polices, ou celles de prosilver | prosilver |
| Texte des listes et des panneaux | 10 à 24 px | 10 px |
| Texte des messages | 10 à 32 px | 13 px |
| Taille du titre du forum | 16 à 48 px | 20 px |
| Largeur du forum | 900 à 1800 px | 1152 px |
| Coins arrondis des blocs | 0 à 16 px | 7 px |
| Coins arrondis des boutons et des champs | 0 à 16 px | 4 px |
| Espace au-dessus et en dessous du titre | 0 à 60 px | 5 px |
| Espace entre les lignes des listes | 0 à 24 px | 2 px |
| Arrondi des avatars | 0 à 50 % | 0 % |

Le bouton « D’origine » rend la valeur de prosilver.

### Images

- **À leur place dans les rubriques** : le logo dans l’en-tête, les icônes des forums et des sujets dans les listes, l’avatar par défaut et les icônes de contact dans les messages, le **fond de la page** et l’**icône de l’onglet** du navigateur dans Général, les autres dans Boutons et formulaires. Ce sont toutes les images que prosilver utilise dans ses feuilles de style et ses templates.
- **Importer une image** : PNG, JPEG, GIF ou WebP (2 Mio au maximum, 4000 pixels par côté, 512 pour l’icône de l’onglet). Une image trop lourde ou trop grande est réduite et un fichier SVG est converti en PNG par le navigateur avant l’envoi.
- **Retoucher l’image**, importée ou déjà en place : taille et cadrage, zoom, marge, coins arrondis, fond, couleur rendue transparente, teinte, saturation, luminosité, coloration.
- **Recolorer toutes les icônes** d’un groupe : elles sont refaites depuis leur original avec les mêmes couleurs, en une seule modification.
- « D’origine » ou « Revenir à l’original » rend l’image de prosilver.
- Le logo garde au maximum 150 pixels de haut. Une image réglée par son adresse `https` avant la version 1.0.6 reste affichée jusqu’à son remplacement.

## CSS, JavaScript et templates

Trois rubriques de l’atelier, sous les paramètres. Ouvrir un fichier met l’éditeur de code à côté du forum.

- **Tout s’enregistre dans le brouillon** pendant la saisie, comme les paramètres, et part avec le même bouton « Publier », tout de suite ou à une date. La liste des modifications dit ce qui est nouveau, modifié ou à supprimer, et permet d’annuler un fichier à part.
- **Le CSS** se voit dans l’aperçu à chaque touche. **Un template** est essayé dès qu’il est enregistré. **Un script** est exécuté quand l’aperçu charge une page, avec le bouton « Exécuter dans l’aperçu » ou avec Ctrl+S.
- Un fichier ou un template supprimé reste en place pour les visiteurs jusqu’à la prochaine publication. « Abandonner le brouillon » rend la version publiée.
- Si le fichier ouvert ne sert pas dans la page affichée, l’éditeur le dit.
- **Deux administrateurs** peuvent travailler en même temps sur deux fichiers. Sur le même fichier, le second enregistrement est refusé avec un message, sans rien écraser.
- **Fondateurs seulement** : créer, modifier, supprimer et publier du code. Les autres administrateurs le lisent.
- Seul l’administrateur qui regarde l’aperçu voit les brouillons (paramètre `bryxfr_theme_preview`, permission `a_bryxfr_theme` et session d’administration requises).

### Feuilles de style et scripts

- Fichiers `.css` et `.js` nommés librement (minuscules, chiffres, points, tirets, tirets bas), 50 au maximum par liste, 256 Kio au maximum par fichier, chargés dans l’ordre alphabétique des noms.
- **Options** de chaque fichier : titre, rôles qui le reçoivent (administrateurs, modérateurs, membres, invités), pages concernées (toutes, accueil, forums, sujets, autres), désactivé. Un fichier désactivé reste dans le thème sans être utilisé.
- Éditeur avec coloration syntaxique et recherche (CodeMirror 6, intégré à l’extension, sans appel extérieur).
- **Script qui bloque la page** : si une page de l’aperçu n’a pas fini de s’afficher, l’atelier s’ouvre la fois suivante sans la charger, pour que le script puisse être corrigé.

### Templates

- La liste commence par les templates remplacés dans ce thème, puis **ceux de la page affichée dans l’aperçu**. Les autres sont rangés par groupe (général, forums, rédaction, messages privés, groupes, profils, compte, connexion, modération), et une recherche porte sur les noms et les descriptions.
- Un template remplacé part de l’original de prosilver. Un template identique à l’original n’est pas gardé, un template vidé non plus : pour ne rien afficher, n’y laissez qu’un commentaire (`{# vide #}`).
- Une erreur de syntaxe (phpBB ou Twig) ou l’inclusion d’un template qui n’existe pas est signalée avec sa ligne ; l’aperçu garde alors la version publiée, et rien ne peut être publié avant la correction. Les événements de template de l’original qui manquent sont signalés aussi.
- **Un template qui arrête la page** : l’aperçu affiche l’erreur à la place de la page, et l’atelier la rappelle avant la publication.
- Le template du thème est utilisé à la place de celui de prosilver, aussi dans les styles enfants.

## Fonctionnement

- La version publiée du thème actif est construite en fichiers statiques nommés selon leur contenu dans `files/bryxfr_theme/` : une feuille de style des paramètres et images (propriétés CSS `--bryxfr-theme-*` et règles sur les sélecteurs de prosilver), un fichier par feuille de style et par script, un dossier de templates. Le résultat est gardé dans le cache de phpBB, avec l’heure du prochain début ou de la prochaine fin de période, ou de la prochaine publication programmée : le thème à afficher est alors calculé à nouveau.
- `catalogue::recipes()` dit comment chaque couleur se calcule à partir de la couleur principale et de la couleur d’accent ; seules les couleurs choisies sont enregistrées, `catalogue::complete()` ajoute les autres. `adm/style/acp_theme_workshop.js` applique les mêmes recettes dans l’aperçu : une nouvelle façon de calculer se change aux deux endroits. `catalogue::linked()` lit les thèmes faits avant la version 1.0.23, sans en changer une couleur.
- `catalogue::measures()` décrit les tailles et les formes : rubrique, limites, valeur de prosilver, unité et règle CSS.
- `catalogue::questions()` décrit l’assistant : pour chaque question, la page du forum à montrer et les paramètres de chaque réponse. Une question ou une réponse s’ajoute là, avec ses textes `ACP_BRYXFR_THEME_ASK_…` et, sauf pour les couleurs, son dessin `.bryxfr-workshop-sample-…`.
- `catalogue::parts()` relie chaque partie du forum aux paramètres qu’un clic ouvre dans l’atelier, de la plus précise à la plus large ; les icônes des forums et des sujets s’y ajoutent toutes seules, d’après les feuilles de prosilver.
- Les images envoyées sont vérifiées par le serveur puis enregistrées dans `files/bryxfr_theme/`, avant d’entrer dans le brouillon. Celles que plus aucun thème, ni aucune de leurs versions, n’utilise sont gardées un jour, pour que « Annuler » puisse les rendre, puis supprimées à la modification suivante.
- `drafts.php` réunit les brouillons d’un thème pour l’atelier. Chaque enregistrement porte la version qu’il remplace et chaque publication l’état du thème entier : si l’un des deux a changé, rien n’est écrit. La publication se fait en une seule transaction.
- `sources.php` lit et enregistre le code dans les mêmes brouillons. Chaque fichier a sa propre version, pour que deux administrateurs puissent travailler sur deux fichiers. Dans un brouillon, un fichier à supprimer vaut `null` et un template à rendre à prosilver est vide.
- Les templates d’un brouillon sont compilés pour la page de l’aperçu seulement (`preview_cache.php`), sans rien laisser dans le cache de phpBB. Les fichiers construits pour les aperçus et ceux d’une publication remplacée, que des pages déjà ouvertes demandent encore, sont gardés une heure, puis supprimés à l’ouverture de l’atelier ou à la publication suivante.
- `versions.php` garde les versions publiées et les publications programmées dans les mêmes tables. Une version contient tout ce qui était publié ; une publication programmée ne contient que ses modifications (`drafts::pending()`), appliquées à ce qui est publié le jour venu. `planner.php` publie ce qui est arrivé à sa date : une seule fois, même si plusieurs pages s’affichent en même temps.
- `drafts::publish()` et `drafts::restore()` passent par la même fonction : quand la version publiée change, un brouillon garde ses propres modifications, et elles seulement.
- `catalogue::colours()` relie chaque couleur à ses sélecteurs principaux, et `catalogue::rules()` au reste de prosilver qui a une couleur à lui. Une couleur s’y écrit `%clé%`. Les textes suivent les paires de `catalogue::contrasts()` et les traits sont d’un gris translucide, valable sur tous les fonds.
- Ces fichiers sont servis par la route `/theme/file/{nom}` (le dossier `files/` reste fermé), et gardés un an par les navigateurs. Ils sont envoyés dès l’événement `core.common`, avant l’ouverture de la session : une page affichée à un visiteur refusé (forum désactivé, bannissement, mot de passe à changer) garde ainsi son thème.
- Un fichier exporté porte un numéro de format (`package::VERSION`), différent de la version de l’extension : l’augmenter seulement si les anciens fichiers ne peuvent plus être lus de la même façon, et continuer à lire les anciens. Pendant la confirmation d’un remplacement, le fichier importé attend dans `files/bryxfr_theme/`, une heure au maximum ; il n’est jamais servi aux visiteurs.
- Ils sont ajoutés par les événements de template `overall_header_head_append`, `overall_header_stylesheets_after` et `overall_footer_body_after`, et par les événements `simple_…` du même nom dans les fenêtres simples (smileys, recherche d’un membre, whois). Les pages « Imprimer » n’en ont pas. Le dossier de templates est placé en tête du chemin des templates (événement `core.page_header_after`), seulement pour prosilver et ses styles enfants. Les balises `<img>` des templates qui pointent vers une image remplacée sont réécrites à l’affichage. Aucun fichier de phpBB ni du style n’est modifié.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_theme` : peut utiliser le Theme Editor (code : fondateurs seulement) | administrateur (Divers) | rôles Administrateur standard et complet |

## Noms

- Tables `phpbb_bryxfr_theme` (thèmes) et `phpbb_bryxfr_theme_data` (une ligne par ressource : publié, brouillon, options et révision), `phpbb_bryxfr_theme_version` et `phpbb_bryxfr_theme_version_data` (versions publiées et publications programmées), paramètres `bryxfr_theme_active` (thème habituel) et `bryxfr_theme_versions` (nombre de versions gardées par thème), entrée `bryxfr_theme_schedule` de la table `phpbb_config_text` (périodes), dossier `files/bryxfr_theme/`, entrée de cache `_bryxfr_theme_build`, route `/theme/file/{name}`, pages d’administration dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.
- Chaque création, importation, renommage, duplication, activation, programmation, suppression et publication est inscrite dans le journal d’administration.

## Mise à jour depuis la 1.0.1

- La migration `v102` convertit les paramètres, images, feuilles de style, scripts et templates de chaque thème vers le stockage par ressource, brouillons compris. Les fichiers désactivés gardent l’option « désactivé » ; un template désactivé devient un brouillon. La taille du texte des pages de la 1.0.1 n’existe plus (remplacée par les tailles des listes, des messages et du titre).
- La migration `v102_columns` retire ensuite les anciennes colonnes, et les paramètres `bryxfr_theme_css`, `bryxfr_theme_js`, `bryxfr_theme_icon` et `bryxfr_theme_templates` sont supprimés.

## Désactivation et suppression des données

- La désactivation retire le thème des pages, la route et le module d’administration ; les données et fichiers restent.
- La suppression des données retire les quatre tables, les paramètres, le module, la permission, le dossier `files/bryxfr_theme/` et l’entrée de cache.

## Limites

- Les règles visent le balisage de prosilver ; un style enfant qui le change beaucoup peut demander du CSS supplémentaire.
- Un template remplacé est une copie figée : après une mise à jour de phpBB qui change le template de prosilver, le comparer au nouveau et le reprendre si besoin. Un template sans erreur de syntaxe peut échouer à l’affichage, parfois sur une seule page : ouvrir les pages qui l’utilisent dans l’aperçu avant de publier.
- Le stockage partagé entre plusieurs forums, les variantes AVIF/WebP du logo et le bac à sable Twig ne font pas partie de l’extension.

## Licences

- Extension : GPL-2.0-only.
- `adm/style/editor/editor.min.js` regroupe CodeMirror 6 et ses dépendances (licence MIT), suivis de `window.bryxfrThemeCode`, la seule partie propre à l’extension ; leurs textes de licence sont dans `adm/style/editor/LICENSES.txt`.
