# Journal des modifications

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- 28 BBCodes en trois groupes (texte, mise en page, blocs), aux attributs limités à des listes fixes, des couleurs ou du texte simple.
- `[hidden]` réservé aux membres inscrits : retiré pour les invités et les robots de l’affichage, des citations et textes à modifier, de l’index de recherche natif et des pièces jointes concernées.
- `[mod]` réservé aux administrateurs et modérateurs globaux à l’installation.
- Barre d’outils de trois listes dans l’éditeur et aperçu en direct rendu par phpBB (jeton, 60 aperçus par minute).
- ACP : BBCodes proposés, groupes autorisés par BBCode, aperçu en direct, journal d’administration ; un BBCode du forum du même nom passe avant.
