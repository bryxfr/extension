# Theme Editor (bryxfr/theme)

Personnalise prosilver depuis l’ACP sans modifier aucun fichier du style : plusieurs thèmes, 24 modèles de couleurs, palette calculée à partir de deux couleurs avec contrôle du contraste, polices, tailles du texte, remplacement de toutes les images de prosilver avec un éditeur d’image, feuilles de style, scripts et templates. Chaque partie d’un thème a son propre brouillon, essayé dans un aperçu en direct avant d’être publié. Un thème entier s’exporte dans un fichier et s’importe. Un thème peut être programmé entre deux dates.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur, extension PHP `json`.
- Le dossier `files/` du forum doit être accessible en écriture (comme pour les pièces jointes).

## Installation

1. Copier l’extension dans `ext/bryxfr/theme/`.
2. ACP › Personnalisation › Gérer les extensions : activer **Theme Editor**. Le thème principal « prosilver » est créé et actif ; il ne change rien tant qu’il n’est pas modifié.
3. ACP › Extensions › Bryxfr › Éditeur de thèmes du forum.

## Thèmes

- La liste montre chaque thème, celui qui est actif, les brouillons en attente et la date de la dernière publication.
- **Fondateurs seulement** : créer un thème (depuis prosilver ou par copie d’un autre thème), importer, renommer, dupliquer, activer, supprimer. Le thème principal, le thème actif et le thème habituel ne peuvent pas être supprimés ; une suppression demande confirmation.
- Toutes les pages ont la même barre d’onglets : **Thèmes** (la liste), **Programmation**, puis les cinq onglets d’un thème, **Couleurs**, **Images**, **CSS**, **JavaScript** et **Templates**.

## Programmation

- Le **thème habituel** est celui activé à la main dans la liste. Entre deux dates, un **thème programmé** prend sa place ; ensuite, le thème habituel revient tout seul.
- **Fondateurs seulement** : ajouter, modifier et supprimer une période, 50 au plus. Les autres administrateurs les voient.
- **Début vide** : la période commence tout de suite. **Fin vide** : à la date de début, le thème devient le thème habituel et la période disparaît de la liste.
- **Chaque année** : la période revient aux mêmes dates, à partir de l’année de début. Elle peut passer d’une année à l’autre et dure un an au plus. Le 29 février devient le 1er mars les autres années.
- **Périodes qui se croisent** : celle qui a commencé en dernier passe avant, puis l’autre reprend si elle n’est pas terminée. De deux périodes qui commencent ensemble, la plus courte passe avant.
- **Activer un thème pendant une période** change le thème habituel : il s’affiche à la fin de la période.
- Les dates sont à l’heure du forum (*Général › Paramètres du forum*), changements d’heure compris ; la page indique l’heure actuelle du forum.
- Le changement se fait à la première page affichée après l’heure prévue, sans tâche planifiée.
- Un thème supprimé perd ses périodes. Un thème remplacé par une importation les garde. Elles ne font partie ni d’une copie, ni d’un fichier exporté.

## Export et import

- **Exporter** (chaque ligne de la liste) enregistre tout le thème dans un seul fichier `theme-{nom}-{date}.json` : couleurs, police, tailles, contenu des images, feuilles de style et scripts avec leurs options, templates, versions publiées et brouillons. Il n’y manque que les dates de modification. Le fichier ne contient rien sur le forum lui-même.
- **Importer un thème**, sous la liste (**fondateurs seulement**) : le fichier devient **un nouveau thème**, avec le nom choisi ou celui qu’il avait à l’export (« (copie) » est ajouté s’il est pris), ou **remplace tout le contenu d’un thème**, y compris le thème principal et le thème actif. Le thème remplacé garde son nom et reste actif ou inactif. Une confirmation est demandée ; si le thème est actif, le forum change aussitôt.
- Un import n’est pas annulable : pour garder l’ancien contenu, exporter le thème avant de le remplacer.
- Le fichier est vérifié en entier avant d’écrire quoi que ce soit, avec les mêmes limites que l’éditeur (images, noms, taille et encodage du code, couleurs, options). Au premier contenu incorrect, il est refusé et l’élément est nommé.
- Un élément inconnu de ce forum (image ou template absent de sa version de prosilver) ou une image sans contenu est laissé de côté et signalé. Un template publié qui contient une erreur est conservé en brouillon.
- 20 Mio au plus, ou moins si PHP limite davantage les envois (`upload_max_filesize`, `post_max_size`) ; la page indique la limite.
- N’importer que des fichiers de confiance : le CSS, le JavaScript et les templates s’exécutent sur le forum.

## Brouillons par ressource

- Les réglages de l’onglet Couleurs, la liste des images, chaque feuille de style, chaque script et chaque template ont **leur propre brouillon** : on peut publier une feuille de style sans publier les couleurs en cours d’essai.
- Pour chacun : **enregistrer le brouillon**, **publier**, **abandonner le brouillon**, **revenir à prosilver** (ou à l’original). Les listes proposent aussi de publier ou d’abandonner tous les brouillons d’un coup.
- Si un autre administrateur a enregistré la même ressource entre-temps, l’enregistrement est refusé avec un message, au lieu d’écraser son travail.
- **Aperçu en direct** sous chaque formulaire : de vraies pages du forum (index, premier forum, dernier sujet) avec les brouillons du thème et les changements du formulaire appliqués pendant la saisie. Seul l’administrateur qui le regarde voit l’aperçu (paramètre `bryxfr_theme_preview`, permission `a_bryxfr_theme` et session d’administration requises) ; il peut aussi s’ouvrir dans un nouvel onglet, avec un bandeau et un lien de retour à l’éditeur.

## Couleurs

- **Modèles de couleurs** : prosilver et 24 modèles (Océan, Ciel, Lagon, Turquoise, Menthe, Forêt, Sapin, Olive, Sable, Soleil, Mandarine, Corail, Framboise, Bordeaux, Rose, Orchidée, Prune, Lavande, Indigo, Marine, Acier, Ardoise, Graphite, Chocolat). Un clic remplit toutes les couleurs du formulaire ; rien n’est enregistré avant le brouillon ou la publication.
- **Palette rapide** : une couleur principale (en-tête, catégories, fonds) et une couleur d’accent (liens, boutons) ; toutes les couleurs en sont calculées, les textes restant lisibles. Comme pour les modèles, l’en-tête et les catégories sont assombris si aucun texte n’est lisible sur la couleur choisie.
- **25 couleurs** modifiables une à une, rangées en cinq rubriques (page, en-tête, listes, messages, panneaux et formulaires), avec la valeur de prosilver et un bouton pour y revenir. Les textes dont le contraste avec leur fond est inférieur à 4,5 (WCAG) sont signalés pendant la saisie.
- **Police** et **tailles** : texte des listes et panneaux (10 à 24 px), texte des messages (10 à 32 px), titre du forum (16 à 48 px). Un champ vide garde la valeur de prosilver.
- **Mode nuit** : avec l’extension Night Mode (1.0.9 ou plus récent), chaque thème a sa version de nuit, calculée à partir de ses couleurs à la publication. Il n’y a rien à régler.

## Images

- Toutes les images de prosilver utilisées par ses feuilles de style et ses templates sont listées par groupe (général, icônes de forums, icônes de sujets, etc.), avec l’original et l’image du thème. S’y ajoutent le **fond de la page** et l’**icône de l’onglet**.
- Chaque image peut être remplacée par un fichier PNG, JPEG, GIF ou WebP (2 Mio au plus, 4000 pixels par côté, 512 pour l’icône) ou par une image faite dans l’**éditeur d’image** du navigateur : taille et cadrage, zoom, marge, coins arrondis, fond, couleur rendue transparente, teinte, saturation, luminosité.
- **Recolorer un groupe** : toutes les icônes d’un groupe sont refaites depuis leur original avec les mêmes réglages de couleur, puis enregistrées dans le brouillon.
- Le logo garde au plus 150 pixels de haut. Les images envoyées sont vérifiées puis enregistrées dans `files/bryxfr_theme/` ; celles que plus aucun thème n’utilise sont supprimées. Une image réglée par son adresse `https` avant la version 1.0.6 reste affichée jusqu’à son remplacement.

## CSS et JavaScript

- Fichiers `.css` et `.js` nommés librement (minuscules, chiffres, points, tirets, soulignés), 50 au plus par liste, 256 Kio au plus par fichier, chargés dans l’ordre alphabétique des noms.
- Éditeur de code avec coloration syntaxique (CodeMirror 6, intégré à l’extension, sans appel extérieur), dont le panneau de recherche suit la langue de l’administrateur.
- **Options** de chaque fichier : titre, rôles qui le reçoivent (administrateurs, modérateurs, membres, invités), pages concernées (toutes, index, forums, sujets, autres), désactivé.
- Filtres de la liste (tous, publiés, brouillons, non publiés), téléchargement, retrait de la publication et suppression avec confirmation.
- **Fondateurs seulement** : créer, modifier et supprimer du code. Les autres administrateurs voient les fichiers en lecture seule.

## Templates

- Les templates de prosilver sont rangés par groupe (général, forums, rédaction, messages privés, groupes, profils, compte, connexion, modération) avec une description.
- Un template remplacé part d’une copie de l’original ; il est **analysé avant d’être publié** (syntaxe phpBB et Twig) et une erreur est signalée avec sa ligne sans rien publier. Les événements de template de l’original qui manquent dans la copie sont signalés.
- Le template du thème est utilisé à la place de celui de prosilver, aussi dans les styles enfants. **Fondateurs seulement** pour modifier.

## Fonctionnement

- La version publiée du thème actif est construite en fichiers statiques nommés selon leur contenu dans `files/bryxfr_theme/` : une feuille de style des réglages et images (propriétés CSS `--bryxfr-theme-*` et règles sur les sélecteurs de prosilver), un fichier par feuille de style et par script, un dossier de templates. Le résultat est gardé dans le cache de phpBB, avec l’heure du prochain début ou de la prochaine fin de période : le thème à afficher est alors calculé à nouveau.
- `catalogue::colours()` relie chaque couleur à ses sélecteurs principaux, et `catalogue::rules()` au reste de prosilver qui a une couleur à lui. Une couleur s’y écrit `%clé%`. Les textes suivent les paires de `catalogue::contrasts()` et les traits sont d’un gris translucide, valable sur tous les fonds.
- Ces fichiers sont servis par la route `/theme/file/{nom}` (le dossier `files/` reste fermé), et gardés un an par les navigateurs. Ils sont envoyés dès l’événement `core.common`, avant l’ouverture de la session : une page affichée à un visiteur refusé (forum désactivé, bannissement, mot de passe à changer) garde ainsi son thème.
- Un fichier exporté porte un numéro de format (`package::VERSION`), différent de la version de l’extension : l’augmenter seulement si les anciens fichiers ne peuvent plus être lus de la même façon, et continuer à lire les anciens. Pendant la confirmation d’un remplacement, le fichier importé attend dans `files/bryxfr_theme/`, une heure au plus ; il n’est jamais servi aux visiteurs.
- Ils sont ajoutés par les événements de template `overall_header_head_append`, `overall_header_stylesheets_after` et `overall_footer_body_after`, et par les événements `simple_…` du même nom dans les fenêtres simples (smileys, recherche d’un membre, whois). Les pages « Imprimer » n’en ont pas. Le dossier de templates est placé en tête du chemin des templates (événement `core.page_header_after`), seulement pour prosilver et ses styles enfants. Les balises `<img>` des templates qui pointent vers une image remplacée sont réécrites à l’affichage. Aucun fichier de phpBB ni du style n’est modifié.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_theme` : peut utiliser le Theme Editor (code : fondateurs seulement) | administrateur (Divers) | rôles Administrateur standard et complet |

## Noms

- Tables `phpbb_bryxfr_theme` (thèmes) et `phpbb_bryxfr_theme_data` (une ligne par ressource : publié, brouillon, options et révision), réglage `bryxfr_theme_active` (thème habituel), entrée `bryxfr_theme_schedule` de la table `phpbb_config_text` (périodes), dossier `files/bryxfr_theme/`, entrée de cache `_bryxfr_theme_build`, route `/theme/file/{name}`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.
- Chaque création, importation, renommage, duplication, activation, programmation, suppression et publication est inscrite dans le journal d’administration.

## Mise à jour depuis la 1.0.1

- La migration `v102` convertit les réglages, images, feuilles de style, scripts et templates de chaque thème vers le stockage par ressource, brouillons compris. Les fichiers désactivés gardent l’option « désactivé » ; un template désactivé devient un brouillon. La taille du texte des pages de la 1.0.1 n’existe plus (remplacée par les tailles des listes, des messages et du titre).
- La migration `v102_columns` retire ensuite les anciennes colonnes, et les réglages `bryxfr_theme_css`, `bryxfr_theme_js`, `bryxfr_theme_icon` et `bryxfr_theme_templates` sont supprimés.

## Désactivation et suppression des données

- La désactivation retire le thème des pages, la route et le module ACP ; les données et fichiers restent.
- La suppression des données retire les deux tables, les réglages, le module, la permission, le dossier `files/bryxfr_theme/` et l’entrée de cache.

## Limites

- Les règles visent le balisage de prosilver ; un style enfant qui le change beaucoup peut demander du CSS supplémentaire.
- Un template remplacé est une copie figée : après une mise à jour de phpBB qui change le template de prosilver, le comparer au nouveau et le reprendre si besoin. Un template peut être valide et échouer à l’affichage (par exemple un `include` d’un fichier absent) : le vérifier dans l’aperçu avant de publier.
- Le stockage partagé entre plusieurs forums, les variantes AVIF/WebP du logo et le bac à sable Twig ne font pas partie de l’extension.

## Licences

- Extension : GPL-2.0-only.
- `adm/style/editor/editor.min.js` regroupe CodeMirror 6 et ses dépendances (licence MIT), suivis de `window.bryxfrThemeCode`, la seule partie propre à l’extension ; leurs textes de licence sont dans `adm/style/editor/LICENSES.txt`.
