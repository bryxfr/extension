# Post Templates (bryxfr/postmodels)

Propose des modèles de messages prêts à l’emploi, insérés depuis l’éditeur des messages et des messages privés, avec des niveaux d’accès, des variables et des champs à remplir.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/postmodels/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Post Templates**.
3. ACP › Extensions › Post Templates › Gérer les modèles. Deux modèles d’exemple sont créés dans la langue par défaut du forum (« Se présenter » et « Signaler un problème ») ; ils peuvent être modifiés ou supprimés.

## Utilisation

Au-dessus du message, la liste **Modèles de messages** donne les modèles proposés à ce membre dans ce forum (ou dans les messages privés). **Insérer** charge le texte du modèle et l’ajoute à l’endroit du curseur. Quand le modèle a des champs à remplir, un petit formulaire les demande d’abord. Le membre peut ensuite modifier le message avant de l’envoyer.

Le texte d’un modèle n’est envoyé qu’à l’insertion, après une nouvelle vérification des droits : la page ne contient que les titres.

## Rédiger un modèle

- Texte libre avec BBCodes et émoticônes, comme dans l’éditeur.
- **Variables**, remplacées à l’insertion ou laissées vides quand elles ne s’appliquent pas : `{USERNAME}`, `{SITE_NAME}`, `{BOARD_URL}`, `{FORUM_NAME}`, `{FORUM_URL}`, `{TOPIC_TITLE}`, `{TOPIC_URL}`, `{DATE}`, `{TIME}` (date et heure selon le fuseau du membre).
- **Champs à remplir** : `{{Nom}}`. Jusqu’à 20 noms de 60 caractères au plus ; un nom répété reçoit la même valeur.
- **Réservé aux** : membres, modérateurs (dans les forums qu’ils modèrent), administrateurs ou fondateurs. Seul un fondateur peut créer, modifier ou supprimer un modèle réservé aux fondateurs.
- **Forums** : chaque modèle est proposé dans tous les forums où le membre a la permission `f_bryxfr_postmodels`.
- **Messages privés** : oui ou non.

La liste se range avec les flèches ; c’est l’ordre de la liste dans l’éditeur. Les ajouts, modifications, suppressions et réglages sont inscrits dans le journal d’administration.

## Permissions

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `f_bryxfr_postmodels` : peut insérer des modèles de messages | forum (Messages) | rôles Accès standard, Accès standard + sondages, Accès complet |
| `u_bryxfr_postmodels_pm` : peut insérer des modèles dans les messages privés | utilisateur (Messages privés) | groupe Utilisateurs inscrits, rôles Fonctionnalités standards et Toutes les fonctionnalités |
| `a_bryxfr_postmodels` : peut gérer les modèles de messages | administrateur (Messages) | rôles Administrateur standard et complet |

## Noms

- Table `phpbb_bryxfr_postmodels`, réglage `bryxfr_postmodels_enabled`, cache `_bryxfr_postmodels_catalog`, route `/postmodels/{model_id}`, module ACP `ACP_BRYXFR_POSTMODELS`.

## Désactivation et suppression des données

- La désactivation retire la liste de l’éditeur et le module ACP. La suppression des données retire la table, le réglage et les permissions.

## Limites

- La liste est placée par l’événement `posting_editor_message_before` (prosilver et styles qui en héritent). Elle n’apparaît pas dans la réponse rapide.
- L’insertion utilise l’éditeur de phpBB et JavaScript.
