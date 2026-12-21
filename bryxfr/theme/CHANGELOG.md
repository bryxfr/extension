# Journal des modifications

## 1.0.1

- Nouvelle page **Templates, CSS et JavaScript** par thème, réservée aux fondateurs (issue #32).
- Templates : remplacement des templates de prosilver (copie de l’original au départ), compilation avant enregistrement avec la ligne de l’erreur, dossier de templates nommé selon le contenu et placé en tête du chemin des templates pour prosilver et ses styles enfants.
- Feuilles de style et scripts : plusieurs fichiers nommés par thème, chargés dans l’ordre alphabétique et compilés dans la feuille de style et le script du thème.
- Chaque fichier peut être modifié, activé, désactivé et supprimé ; 50 fichiers de chaque sorte au plus par thème.
- Brouillon, aperçu, publication et abandon depuis la nouvelle page ; code commun avec l’éditeur.
- Le CSS et le JavaScript supplémentaires de la 1.0.0 deviennent `custom.css` et `custom.js`.
- Migration `v101` : réglage `bryxfr_theme_templates`, suppression des dossiers de templates avec les données.

## 1.0.0

- Plusieurs thèmes, un en service, un thème principal non supprimable ; création depuis prosilver ou par copie, renommage, duplication, mise en service et suppression réservés aux fondateurs.
- Ambiances, palette calculée à partir d’une couleur principale et d’une couleur d’accent, 24 couleurs modifiables avec contrôle du contraste WCAG.
- Police, tailles du texte, logo, fond de page et icône du site (PNG, JPEG, GIF, WebP).
- CSS et JavaScript supplémentaires réservés aux fondateurs.
- Brouillons, aperçu sur le forum visible seulement par l’administrateur qui le demande, publication et abandon.
- Feuille de style et script compilés dans `files/bryxfr_theme/` avec empreinte de contenu, servis par la route `/theme/file/{name}`, ajoutés seulement à prosilver et à ses styles enfants.
- Permission `a_bryxfr_theme`, journal d’administration.
