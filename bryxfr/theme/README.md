# Theme Editor (bryxfr/theme)

Personnalise prosilver depuis l’ACP sans modifier aucun fichier du style : plusieurs thèmes, ambiances, palette calculée à partir de deux couleurs avec contrôle du contraste, polices, tailles du texte, images, templates remplacés, feuilles de style et scripts, brouillons avec un aperçu privé.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur, extension PHP `json`.
- Le dossier `files/` du forum doit être accessible en écriture (comme pour les pièces jointes).

## Installation

1. Copier l’extension dans `ext/bryxfr/theme/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Theme Editor**. Le thème principal « prosilver » est créé et mis en service ; il ne change rien tant qu’il n’est pas modifié.
3. ACP › Extensions › Theme Editor › Thèmes.

## Thèmes

- La liste montre chaque thème, celui qui est en service, les brouillons en attente et la date de la dernière publication.
- **Fondateurs seulement** : créer un thème (depuis prosilver ou par copie des réglages publiés d’un autre thème), renommer, dupliquer, utiliser, supprimer. Le thème principal et le thème en service ne peuvent pas être supprimés ; une suppression demande confirmation.

## Modifier un thème

- **Ambiances** : huit couples de couleurs (Océan, Forêt, Couchant, Baies, Lavande, Ardoise, Sable, Graphite) qui remplacent toutes les couleurs du brouillon.
- **Palette rapide** : une couleur principale (en-tête, catégories, fonds) et une couleur d’accent (liens, boutons) ; toutes les couleurs en sont calculées, les textes restant lisibles (contraste d’au moins 4,5).
- **24 couleurs** modifiables une à une, rangées en cinq rubriques (page, en-tête, listes, messages, panneaux et formulaires), avec la valeur de prosilver et un bouton pour y revenir. Les textes dont le contraste avec leur fond est inférieur à 4,5 (WCAG) sont signalés.
- **Police** (celles de prosilver, celle de l’appareil ou une liste de polices courantes) et **tailles** du texte des pages et des messages.
- **Images** : logo (affiché sur 100 pixels de haut au plus), fond de la page, icône de l’onglet ; PNG, JPEG, GIF ou WebP, 2 Mio au plus, 4000 pixels par côté (512 pour l’icône), vérifiées puis enregistrées telles quelles.
- **Templates, CSS et JavaScript** : lien vers la page de gestion du code du thème, réservée aux fondateurs (voir ci-dessous). Les autres administrateurs ne la voient pas.

## Templates, CSS et JavaScript

Page réservée aux fondateurs, car c’est du code. Chaque thème a trois listes de fichiers, 50 au plus par liste, 65 535 caractères au plus par fichier :

- **Templates** : remplacer un template de prosilver, choisi dans la liste des fichiers de `styles/prosilver/template/`. Le fichier part d’une copie du template de prosilver ; il est **compilé avant d’être enregistré** (syntaxe phpBB et Twig), et une erreur est signalée avec sa ligne sans rien enregistrer. Le template du thème est utilisé à la place de celui de prosilver, aussi dans les styles enfants. Les événements de template des extensions (`<!-- EVENT … -->`) continuent de fonctionner s’ils sont gardés.
- **Feuilles de style** : fichiers `.css` nommés librement (minuscules, chiffres, tirets, soulignés), ajoutés après les règles du thème, dans l’ordre alphabétique des noms (préfixer par `10-`, `20-`… pour choisir l’ordre).
- **Scripts** : fichiers `.js`, mêmes règles, exécutés en fin de page dans l’ordre alphabétique ; chacun est suivi d’un point-virgule.
- Chaque fichier peut être **modifié**, **activé ou désactivé** (un fichier désactivé reste dans le thème sans être utilisé) et **supprimé** (avec confirmation).
- Comme le reste du thème, tout va dans le **brouillon** : aperçu sur le forum, publication ou abandon, depuis la page ou depuis l’éditeur d’un fichier.
- Le CSS et le JavaScript supplémentaires de la 1.0.0 deviennent automatiquement les fichiers `custom.css` et `custom.js`.

## Brouillon, aperçu et publication

- Chaque enregistrement va dans le brouillon du thème ; le thème publié ne change pas.
- **Aperçu sur le forum** : l’administrateur qui le demande voit le brouillon sur le forum, avec un bandeau et un lien de retour à l’éditeur ; personne d’autre ne le voit. L’aperçu s’arrête à la publication, à l’abandon du brouillon, sur demande, ou si l’administrateur perd la permission.
- **Publier** remplace le thème par le brouillon. Si le thème est en service, sa feuille de style et son script sont recompilés.
- **Abandonner le brouillon** revient au thème publié. Les images que plus aucun thème n’utilise sont supprimées.

## Fonctionnement

- Le thème en service est compilé en une feuille de style statique (propriétés personnalisées CSS `--bryxfr-theme-*`, règles sur les sélecteurs de prosilver, puis ses feuilles de style) et un script facultatif (ses scripts), enregistrés dans `files/bryxfr_theme/` sous un nom qui change avec leur contenu.
- Ses templates activés sont écrits dans un dossier `files/bryxfr_theme/templates-{empreinte}/`, nommé selon leur contenu : le cache des templates de phpBB n’a pas besoin d’être vidé. Ce dossier est placé en tête du chemin des templates à chaque page (événement `core.page_header_after`), seulement pour prosilver et ses styles enfants. L’aperçu d’un brouillon utilise son propre dossier, écrit à la demande ; les dossiers qui ne servent plus sont supprimés à chaque publication, mise en service, abandon de brouillon ou fin d’aperçu.
- Ces fichiers et les images sont servis par la route `/theme/file/{nom}` (le dossier `files/` reste fermé), avec un cache d’un an.
- Ils sont ajoutés par les événements de template `overall_header_head_append`, `overall_header_stylesheets_after` et `overall_footer_body_after`, seulement pour prosilver et les styles qui en héritent. Aucun fichier de phpBB ni du style n’est modifié.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_theme` : peut modifier les couleurs, polices et images des thèmes | administrateur (Divers) | rôles Administrateur standard et complet |

## Noms

- Table `phpbb_bryxfr_theme`, réglages `bryxfr_theme_active`, `bryxfr_theme_css`, `bryxfr_theme_js`, `bryxfr_theme_icon` et `bryxfr_theme_templates`, dossier `files/bryxfr_theme/`, route `/theme/file/{name}`, module ACP `ACP_BRYXFR_THEME`.
- Chaque création, renommage, suppression, mise en service, publication et abandon de brouillon est inscrit dans le journal d’administration.

## Désactivation et suppression des données

- La désactivation retire le thème des pages et le module ACP ; les réglages et fichiers restent. La suppression des données retire la table, les réglages, la permission et le dossier `files/bryxfr_theme/` avec ses dossiers de templates.

## Limites

- Les règles visent le balisage de prosilver ; un style enfant qui le change beaucoup peut demander du CSS supplémentaire.
- Un template remplacé est une copie figée : après une mise à jour de phpBB qui change le template de prosilver, le comparer au nouveau et le reprendre si besoin. Un template peut compiler et échouer à l’affichage (par exemple un `include` d’un fichier absent) : le vérifier avec l’aperçu avant de publier.
- Un catalogue de thèmes partagé entre forums, les pages d’erreur et un lien avec le mode nuit ne font pas partie de l’extension.
- Après une mise à jour de l’extension qui change la compilation, republier le thème en service pour recompiler sa feuille de style.
