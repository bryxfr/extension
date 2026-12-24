# Journal des modifications

## 1.0.18

Suite des corrections (issue #99).

- Les couleurs de nuit de l’administration suivent les pages des autres extensions.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- `README.md` : mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.17

Corrections (issue #99).

- Le choix fait avec le bouton est enregistré, même dans un onglet resté ouvert plusieurs heures.
- Le journal d’administration affiche le nom de la page à l’activation de l’extension, au lieu de sa clé.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.16

- Feuille sombre de l’administration recalculée pour l’assistant de Theme Editor 1.0.28 (issue #97).

## 1.0.15

- Feuille sombre de l’administration recalculée pour le code dans l’atelier de Theme Editor 1.0.27 (issue #97).
- Corrigé : l’éditeur de code affichait des couleurs prévues pour un fond blanc, peu lisibles la nuit.

## 1.0.14

- Feuille sombre de l’administration recalculée pour la page « Mes thèmes » de Theme Editor 1.0.26 (issue #97). Les vignettes gardent les couleurs de leur thème.

## 1.0.13

- Feuille sombre de l’administration recalculée pour les versions et la publication à une date de Theme Editor 1.0.25 (issue #97).

## 1.0.12

- Feuille sombre de l’administration recalculée pour les images et les parties signalées de l’atelier de Theme Editor 1.0.24 (issue #97).

## 1.0.11

- Feuille sombre de l’administration recalculée pour l’atelier de Theme Editor 1.0.23 (issue #97).

## 1.0.10

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1010_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.9

Retour de l’extension, retirée du dépôt par l’issue #64, avec un mode nuit plus complet (issue #87).

- Couleurs sombres calculées par une seule règle (espace OKLab), selon le rôle de chaque couleur, à partir des feuilles de phpBB : l’outil `tools/nightmode.php` du dépôt écrit les deux feuilles sombres. Les textes ont un contraste d’au moins 4,5:1 sur leur fond.
- Les thèmes de Theme Editor (1.0.18 ou plus récent) ont leur version de nuit : même teinte, textes lisibles. Les autres extensions bryxfr la suivent.
- Pages d’administration des extensions bryxfr en mode nuit.
- Images sombres en plus : émoticônes, icônes de messages et de pièces jointes, ruban « en ligne » et images de l’administration.
- Pages courtes et pages d’impression sombres à l’écran ; le papier reste clair.
- Bouton lune ou soleil : un vrai bouton, qui change la page sans la recharger et enregistre le choix en POST. Le choix fait sur un appareil est repris dans le compte d’un membre qui n’a encore rien choisi.
- Une couleur de texte ou de fond choisie dans un message reste lisible, liens compris.
- L’apparence par défaut a sa page, *Extensions › Bryxfr › Mode nuit*, à la place de la section des paramètres du forum. À l’installation, elle est « Suivre l’appareil » ; une mise à jour garde le réglage enregistré.
- Les apparences s’appellent « Mode jour », « Mode nuit » et « Suivre l’appareil ».
- Les variables CSS `--bryxfr-nightmode-*` et la route `/nightmode/theme/…` n’existent plus. Aucune extension du dépôt ne les utilisait.
- Migrations `v109_page` (page d’administration) et `v109_menu` (ordre du menu).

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
