# Journal des modifications

## 1.0.7

- Extension reprise par BBCode Box 1.1.7, avec ses données et ses réglages : elle ne peut plus être activée une fois la reprise faite. Dernière version avant son retrait du dépôt.

## 1.0.6

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.5

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v105`.

## 1.0.4

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Modèles de messages ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v104`.

## 1.0.3

- Nouvelles variables : `{RECIPIENT_USERNAME}` (auteur cité, dernier auteur du sujet ou destinataire du message privé), `{POST_URL}`, `{FORUM_LINK}`, `{TOPIC_LINK}`, `{POST_LINK}`, et les noms `{POSTER_USERNAME}`, `{BOARD_NAME}`, `{CURRENT_DATE}`, `{CURRENT_TIME}` à côté des anciens.
- Adresses des variables produites par phpBB, donc réécrites par les extensions d’adresses lisibles.
- Valeurs des champs rendues sûres : elles ne peuvent ni ouvrir ni fermer un BBCode, et sont mises entre guillemets dans un attribut.
- Liste des modèles aussi dans la réponse rapide ; texte d’un modèle demandé dès son choix et gardé pour la page.
- ACP : aperçu avec des valeurs d’exemple, duplication d’un modèle.
- Le choix des forums d’un modèle reste retiré (décision de la 1.0.2).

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
