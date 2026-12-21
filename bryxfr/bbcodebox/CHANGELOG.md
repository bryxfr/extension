# Journal des modifications

## 1.0.2

- Revue du design (issue #31) :
  - Couleurs des blocs adaptées aux styles clairs et sombres (Night Mode compris) avec `light-dark()`, et repli clair pour les anciens navigateurs.
  - Icônes Font Awesome de prosilver pour `[box]`, `[hidden]`, `[offtopic]` et `[mod]`, titres colorés.
  - `[spoiler]` avec chevron ouvert / fermé, survol et focus clavier visibles.
  - `[h1]`, `[h2]` et `[h3]` ne flottent plus et ne gardent plus la marge droite du titre de prosilver dans les messages.
  - `[table]` à lignes alternées, `[float]` et `[indent]` adaptés aux petits écrans, animations coupées si l’appareil le demande, impression sans fonds.
  - Éditeur : listes alignées sur les boutons de phpBB, bouton d’aperçu avec icône et indicateur de chargement, aperçu à la taille des messages et limité en hauteur.
  - ACP : BBCodes rangés par groupe, colonnes à largeur fixe, case « Proposé » liée à son BBCode.

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- 28 BBCodes en trois groupes (texte, mise en page, blocs), aux attributs limités à des listes fixes, des couleurs ou du texte simple.
- `[hidden]` réservé aux membres inscrits : retiré pour les invités et les robots de l’affichage, des citations et textes à modifier, de l’index de recherche natif et des pièces jointes concernées.
- `[mod]` réservé aux administrateurs et modérateurs globaux à l’installation.
- Barre d’outils de trois listes dans l’éditeur et aperçu en direct rendu par phpBB (jeton, 60 aperçus par minute).
- ACP : BBCodes proposés, groupes autorisés par BBCode, aperçu en direct, journal d’administration ; un BBCode du forum du même nom passe avant.
