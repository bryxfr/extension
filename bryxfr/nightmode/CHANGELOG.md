# Journal des modifications

## 1.0.8

- Titres des forums et des sujets, nom et description du forum et listes de sujets : couleurs sombres gardées aussi quand un style enfant ou Theme Editor leur donne une couleur (issue #62).
- README : cas des styles qui ont leur propre mode sombre.

## 1.0.7

- Nouvelles variables CSS pour les autres extensions : `--bryxfr-nightmode-hover`, `--bryxfr-nightmode-muted`, `--bryxfr-nightmode-border` et `--bryxfr-nightmode-bar`, reprises par Home Panel et Site Menu (issue #61).

## 1.0.6

- Icônes sombres des forums et des sujets de prosilver et de l’avatar par défaut, chargées par la feuille sombre.
- Couleurs écrites dans les pages (couleurs de groupe, BBCode `[color]`, listes de l’ACP) éclaircies en apparence sombre jusqu’à un contraste de 4,5:1, rétablies en apparence claire et à l’impression, contenus chargés après coup compris.
- Les autres onglets du forum suivent aussitôt le choix fait avec le bouton.
- Couleur de barre des navigateurs mobiles (`theme-color`) assombrie quand la page en donne une.
- Script chargé aussi dans l’ACP.

## 1.0.5

- Modification : mode sombre encore plus clair et harmonisé, sur le forum et dans l’ACP. Les fonds sombres sont éclaircis davantage (le fond de page passe à `#343B46`) et les gris neutres prennent une teinte ardoise commune ; le fond de l’ACP n’est plus brun. Le texte courant passe à `#BCC6D4` pour garder un contraste de lecture d’au moins 4,5:1 (issue #36).

## 1.0.4

- Modification : mode sombre moins foncé, sur le forum et dans l’ACP. Les fonds et les bordures sombres sont éclaircis en gardant leur teinte (le fond de page passe de `#171A1F` à `#2A2F38`) et le texte courant est un peu plus clair (`#B3BDCD`) pour garder un contraste de lecture d’au moins 4,5:1 (WCAG AA) (issue #34).

## 1.0.3

- Modification : le bouton lune / soleil quitte la barre du haut pour la ligne du fil d’Ariane, à droite, en dessous du pseudo (événement `overall_header_breadcrumbs_after`) (issue #30).

## 1.0.2

- Correction : la feuille de style sombre n’était pas chargée sur les pages des extensions (adresses `app.php/…`) ; son adresse suit désormais la racine web de la page.

## 1.0.1

- Correction : en apparence claire, le bouton de l’en-tête affichait la lune et le soleil ; seule la lune s’affiche désormais (le soleil en apparence sombre).

## 1.0.0

- Feuille de style sombre pour prosilver (et les styles qui en héritent) et pour l’ACP, appliquée dès le premier affichage par une requête média, sans script ; l’impression reste claire.
- Bouton lune / soleil dans l’en-tête, qui bascule sans recharger la page (et fonctionne aussi sans JavaScript).
- Choix « Claire », « Sombre » ou « Suivre l’appareil » dans le panneau de l’utilisateur, enregistré dans le compte des membres et dans un cookie pour les invités.
- Apparence par défaut du forum réglable dans l’ACP.
