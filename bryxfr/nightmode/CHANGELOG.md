# Journal des modifications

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
