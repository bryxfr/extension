# Theme Editor (bryxfr/theme)

Personnalise prosilver depuis l’ACP sans modifier aucun fichier du style : plusieurs thèmes, ambiances, palette calculée à partir de deux couleurs avec contrôle du contraste, polices, tailles du texte, images, CSS et JavaScript supplémentaires, brouillons avec un aperçu privé.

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
- **CSS et JavaScript supplémentaires** : fondateurs seulement, car c’est du code. Les autres administrateurs ne les voient pas et ne peuvent pas les changer.

## Brouillon, aperçu et publication

- Chaque enregistrement va dans le brouillon du thème ; le thème publié ne change pas.
- **Aperçu sur le forum** : l’administrateur qui le demande voit le brouillon sur le forum, avec un bandeau et un lien de retour à l’éditeur ; personne d’autre ne le voit. L’aperçu s’arrête à la publication, à l’abandon du brouillon, sur demande, ou si l’administrateur perd la permission.
- **Publier** remplace le thème par le brouillon. Si le thème est en service, sa feuille de style et son script sont recompilés.
- **Abandonner le brouillon** revient au thème publié. Les images que plus aucun thème n’utilise sont supprimées.

## Fonctionnement

- Le thème en service est compilé en une feuille de style statique (propriétés personnalisées CSS `--bryxfr-theme-*` puis règles sur les sélecteurs de prosilver) et un script facultatif, enregistrés dans `files/bryxfr_theme/` sous un nom qui change avec leur contenu.
- Ces fichiers et les images sont servis par la route `/theme/file/{nom}` (le dossier `files/` reste fermé), avec un cache d’un an.
- Ils sont ajoutés par les événements de template `overall_header_head_append`, `overall_header_stylesheets_after` et `overall_footer_body_after`, seulement pour prosilver et les styles qui en héritent. Aucun fichier de phpBB ni du style n’est modifié.

## Permission

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `a_bryxfr_theme` : peut modifier les couleurs, polices et images des thèmes | administrateur (Divers) | rôles Administrateur standard et complet |

## Noms

- Table `phpbb_bryxfr_theme`, réglages `bryxfr_theme_active`, `bryxfr_theme_css`, `bryxfr_theme_js` et `bryxfr_theme_icon`, dossier `files/bryxfr_theme/`, route `/theme/file/{name}`, module ACP `ACP_BRYXFR_THEME`.
- Chaque création, renommage, suppression, mise en service, publication et abandon de brouillon est inscrit dans le journal d’administration.

## Désactivation et suppression des données

- La désactivation retire le thème des pages et le module ACP ; les réglages et fichiers restent. La suppression des données retire la table, les réglages, la permission et le dossier `files/bryxfr_theme/`.

## Limites

- Les règles visent le balisage de prosilver ; un style enfant qui le change beaucoup peut demander du CSS supplémentaire.
- Les surcharges de templates, un catalogue de thèmes partagé entre forums, les pages d’erreur et un lien avec le mode nuit ne font pas partie de la 1.0.0.
- Après une mise à jour de l’extension qui change la compilation, republier le thème en service pour recompiler sa feuille de style.
