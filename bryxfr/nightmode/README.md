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
- Bouton lune / soleil sur la ligne du fil d’Ariane, à droite, en dessous du pseudo : il passe de l’apparence affichée à l’autre, tout de suite, puis enregistre le choix en arrière-plan. Les autres onglets ouverts sur le forum suivent aussitôt. Sans JavaScript, le lien enregistre le choix et revient sur la page.
- Panneau de l’utilisateur › Préférences du forum › Réglages globaux : liste **Apparence**.
- Le choix est gardé dans le compte des membres et, pour les invités, dans un cookie d’un an. Les robots n’ont ni bouton ni choix.
- La feuille de style sombre est chargée après les autres feuilles du forum avec une requête média : toujours (sombre), jamais (clair) ou selon l’appareil. La page s’affiche donc directement avec les bonnes couleurs, sans flash, et les impressions restent claires.
- L’ACP suit l’apparence choisie sur le forum, avec sa propre feuille sombre.
- Les icônes des forums et des sujets de prosilver et l’avatar par défaut ont une version sombre.
- Les couleurs écrites dans les pages (couleurs de groupe des pseudos, BBCode `[color]`, listes de l’ACP) trop foncées pour le fond sombre sont éclaircies, en gardant leur teinte, jusqu’à un contraste de lecture de 4,5:1 ; elles reviennent en apparence claire et à l’impression. Une couleur posée sur un fond clair choisi par l’auteur n’est pas touchée. Les contenus chargés après coup sont traités aussi.
- Quand la page donne une couleur de barre aux navigateurs mobiles (`theme-color`), elle prend le fond sombre en apparence sombre.
- Les liens du bouton sont protégés par un jeton lié à la session.

## Feuilles de style

- `styles/prosilver/theme/nightmode.css` : propriétés personnalisées (`--bryxfr-nightmode-*`) et `color-scheme: dark`, puis, pour chaque règle de couleur de prosilver (`theme/colours.css`), la même règle avec une couleur sombre de même teinte.
- `adm/style/nightmode_acp.css` : même principe pour `adm/style/admin.css`.
- `styles/prosilver/theme/images/` : icônes des forums et des sujets et avatar par défaut, tirés des GIF de prosilver : les gris prennent la clarté inverse (calcul en OKLab), les couleurs vives restent.
- `styles/prosilver/template/nightmode.js` : bouton, onglets, couleurs écrites dans les pages ; chargé sur le forum et dans l’ACP.

## Noms

- Colonne `user_bryxfr_nightmode` de la table des utilisateurs (0 = défaut du forum, 1 = claire, 2 = sombre, 3 = appareil), réglage `bryxfr_nightmode_default`, cookie `{préfixe des cookies}_bryxfr_nightmode`, route `bryxfr_nightmode_theme` (`/nightmode/theme/{light|dark|auto}`), classes CSS `bryxfr-nightmode-*`.

## Désactivation et suppression des données

- La désactivation retire la feuille sombre, le bouton et le choix du panneau de l’utilisateur. La suppression des données retire la colonne des utilisateurs et le réglage ; le cookie des invités expire seul.

## Limites

- Sans JavaScript, les couleurs écrites dans les pages ne sont pas éclaircies.
- Les styles qui n’héritent pas de prosilver ne sont pas touchés. Un style enfant de prosilver qui change beaucoup ses couleurs peut demander des retouches.
- Un style qui a son propre bouton clair / sombre (par exemple ForgeBoard) garde ses propres règles de couleur, prioritaires sur celles de Night Mode : une page peut mélanger les deux. Avec un tel style, utiliser son mode sombre et laisser l’apparence de Night Mode sur **Claire**.
- Les autres images du style (logo, icônes de prosilver hors forums et sujets) gardent leurs couleurs.
