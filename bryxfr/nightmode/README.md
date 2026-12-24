# Night Mode (bryxfr/nightmode)

Mode nuit du forum (prosilver), de l’administration et des thèmes de Theme Editor, au choix de chaque utilisateur.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Style prosilver, ou un style qui en hérite.
- Un navigateur de 2021 ou plus récent (sélecteur CSS `:where()`). Avec un navigateur plus ancien, laisser le mode jour.

## Installation

1. Copier l’extension dans `ext/bryxfr/nightmode/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Night Mode**.
3. Extensions › Bryxfr › **Mode nuit** : apparence par défaut (**Suivre l’appareil** à l’installation).

## Fonctionnement

- Trois apparences : **Mode jour**, **Mode nuit** et **Suivre l’appareil** (paramètre clair ou sombre de l’ordinateur ou du téléphone, suivi aussitôt quand il change).
- Bouton lune ou soleil à droite du fil d’Ariane : il change l’apparence tout de suite, sans recharger la page, puis enregistre le choix. Les autres onglets ouverts sur le forum suivent.
- Panneau de contrôle utilisateur › Préférences du forum › Modifier les paramètres généraux : liste **Apparence**.
- Le choix d’un membre est gardé dans son compte et le suit sur tous ses appareils. L’appareil le garde aussi, dans un cookie d’un an : c’est le choix des invités, et celui que reprend le compte d’un membre qui n’a encore rien choisi. Les robots n’ont pas de bouton.
- La page s’affiche directement avec les bonnes couleurs, sans éclair blanc. En mode jour, elle n’attend pas la feuille sombre.
- L’administration suit l’apparence choisie sur le forum, pages des extensions bryxfr comprises.
- Les pages courtes (recherche d’un membre, liste des émoticônes) et les pages d’impression sont sombres à l’écran. Le papier reste clair.
- Images sombres : icônes des forums et des sujets, icônes de messages, émoticônes, icônes de pièces jointes, avatar par défaut, ruban « en ligne » en français et en anglais, images de l’administration. Les images des messages sont légèrement atténuées.
- Les couleurs écrites dans les pages (couleurs des groupes, BBCodes `[color]` et de fond) sont éclaircies ou assombries, en gardant leur teinte, jusqu’à un contraste de 4,5:1. Elles reviennent en mode jour et à l’impression. Les contenus chargés après coup sont traités aussi.
- La couleur de barre des navigateurs mobiles (`theme-color`), quand la page en donne une, prend le fond sombre.

## Thèmes de Theme Editor

- Chaque thème a sa version de nuit, sans rien régler : ses couleurs sont assombries en gardant leur teinte, et ses textes éclaircis si besoin jusqu’à un contraste de 4,5:1. Elle est calculée à la publication, et quand le cache est vidé.
- Les autres extensions bryxfr suivent : elles lisent les mêmes propriétés CSS `--bryxfr-theme-*`.
- L’aperçu d’un thème s’ouvre en mode jour. Son bouton montre la nuit sans changer le choix de l’administrateur. L’atelier, qui montre des couleurs pas encore enregistrées, n’a pas de bouton.

## Couleurs sombres

- `palette.php` calcule la version de nuit d’une couleur selon son rôle (texte, fond, bordure ou ombre), dans l’espace OKLab, qui garde la teinte.
- `styles/prosilver/theme/nightmode.css` et `adm/style/nightmode_acp.css` ne se modifient pas à la main : l’outil `tools/nightmode.php` du dépôt les écrit à partir des feuilles de phpBB et de celles des pages d’administration des extensions bryxfr. Les retouches faites à la main sont dans `tools/nightmode/`.
- Chaque règle sombre a la même priorité que la règle claire d’origine : `:where(.bryxfr-night)` n’ajoute rien au poids du sélecteur. Les règles d’un style enfant ou d’un thème gagnent donc la nuit comme le jour.

### Pour une autre extension ou un style

- La balise `<html>` porte la classe `bryxfr-night` ou `bryxfr-day`, et `color-scheme` vaut `dark` la nuit : `light-dark()` et les couleurs du navigateur (`Canvas`, `CanvasText`) suivent.
- Une règle `.bryxfr-night .ma-classe { … }` suffit pour une couleur particulière. Le plus simple est d’utiliser `var(--bryxfr-theme-…, couleur)`.

## Noms

- Colonne `user_bryxfr_nightmode` de la table des utilisateurs (0 = aucun choix, 1 = jour, 2 = nuit, 3 = appareil), paramètre `bryxfr_nightmode_default`, cookie `{préfixe des cookies}_bryxfr_nightmode` (`light` ou `dark`), route `bryxfr_nightmode_save` (`/nightmode/save`, en POST, protégée par un jeton lié à la session), classes CSS `bryxfr-nightmode-*`, événement écouté `bryxfr.theme.settings_css`.

## Désactivation et suppression des données

- La désactivation retire les feuilles sombres, le bouton, la page d’administration et le choix du panneau de contrôle utilisateur ; les choix restent en base. La suppression des données retire la colonne des utilisateurs, le paramètre et le module ; le cookie des appareils expire seul.

## Limites

- Sans JavaScript, le forum reste en mode jour.
- Les styles qui n’héritent pas de prosilver ne sont pas touchés. Un style enfant qui change beaucoup ses couleurs peut demander des retouches.
- Un style qui a son propre bouton clair ou sombre (par exemple ForgeBoard) garde ses propres règles : une page peut mélanger les deux. Avec un tel style, utiliser son mode sombre et laisser Night Mode sur **Mode jour**.
- Les couleurs écrites en dur par les extensions d’autres auteurs ne sont pas converties.
- Dans l’éditeur de messages, une couleur choisie avec `[color]` est montrée telle quelle ; elle est éclaircie dans le message affiché.
- Le logo du forum et les images remplacées dans Theme Editor gardent leurs couleurs.
