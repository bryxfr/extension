# Journal des modifications

## 1.0.2

- Retrait du choix des forums d’un modèle : un modèle est proposé dans tous les forums où le membre peut insérer des modèles, selon son niveau d’accès (issue #28).
- Champ « Forums » retiré du formulaire de l’ACP et colonne « Forums » retirée de la liste des modèles, avec leurs chaînes de langue.
- Migration `v102` : suppression de la colonne `model_forums` (rétablie, vide, au retour arrière).

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- Modèles de messages insérés depuis l’éditeur des messages et des messages privés, à l’endroit du curseur.
- Variables (membre, forum, sujet, adresses, date et heure) et champs à remplir demandés avant l’insertion.
- Niveaux d’accès membres, modérateurs, administrateurs et fondateurs, choix des forums et des messages privés.
- Texte chargé seulement à l’insertion, avec les mêmes vérifications de droits ; catalogue des titres en cache.
- Gestion dans l’ACP : ajout, modification, suppression avec confirmation, ordre, activation, journal d’administration.
- Permissions `f_bryxfr_postmodels`, `u_bryxfr_postmodels_pm` et `a_bryxfr_postmodels`, deux modèles d’exemple en anglais et en français.
