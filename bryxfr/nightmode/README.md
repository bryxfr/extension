# Night Mode (bryxfr/nightmode)

Apparence sombre du forum (prosilver) et de l’ACP, au choix de chaque utilisateur.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Style prosilver, ou un style qui en hérite.

## Installation

1. Copier l’extension dans `ext/bryxfr/nightmode/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Night Mode**.
3. ACP › Configuration générale › Paramètres du forum, section **Mode nuit** : apparence par défaut (claire par défaut).

## Fonctionnement

- Trois apparences : **Claire**, **Sombre** et **Suivre l’appareil** (réglage clair ou sombre de l’ordinateur ou du téléphone).
- Bouton lune / soleil sur la ligne du fil d’Ariane, à droite, en dessous du pseudo : il passe de l’apparence affichée à l’autre, tout de suite, puis enregistre le choix en arrière-plan. Sans JavaScript, le lien enregistre le choix et revient sur la page.
- Panneau de l’utilisateur › Préférences du forum › Réglages globaux : liste **Apparence**.
- Le choix est gardé dans le compte des membres et, pour les invités, dans un cookie d’un an. Les robots n’ont ni bouton ni choix.
- La feuille de style sombre est chargée après les autres feuilles du forum avec une requête média : toujours (sombre), jamais (clair) ou selon l’appareil. La page s’affiche donc directement avec les bonnes couleurs, sans flash, et les impressions restent claires.
- L’ACP suit l’apparence choisie sur le forum, avec sa propre feuille sombre.
- Les liens du bouton sont protégés par un jeton lié à la session.

## Feuilles de style

- `styles/prosilver/theme/nightmode.css` : propriétés personnalisées (`--bryxfr-nightmode-*`) et `color-scheme: dark`, puis, pour chaque règle de couleur de prosilver (`theme/colours.css`), la même règle avec une couleur sombre de même teinte.
- `adm/style/nightmode_acp.css` : même principe pour `adm/style/admin.css`.

## Noms

- Colonne `user_bryxfr_nightmode` de la table des utilisateurs (0 = défaut du forum, 1 = claire, 2 = sombre, 3 = appareil), réglage `bryxfr_nightmode_default`, cookie `{préfixe des cookies}_bryxfr_nightmode`, route `bryxfr_nightmode_theme` (`/nightmode/theme/{light|dark|auto}`), classes CSS `bryxfr-nightmode-*`.

## Désactivation et suppression des données

- La désactivation retire la feuille sombre, le bouton et le choix du panneau de l’utilisateur. La suppression des données retire la colonne des utilisateurs et le réglage ; le cookie des invités expire seul.

## Limites

- Les couleurs écrites dans les pages (couleurs de groupe des pseudos, BBCode `[color]`) ne changent pas : une couleur sombre peut être peu lisible sur fond sombre.
- Les styles qui n’héritent pas de prosilver ne sont pas touchés. Un style enfant de prosilver qui change beaucoup ses couleurs peut demander des retouches.
- Les images du style (icônes, logo) gardent leurs couleurs.
