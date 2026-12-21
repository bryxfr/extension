# Post Templates (bryxfr/postmodels)

Propose des modèles de messages prêts à l’emploi, insérés depuis l’éditeur des messages et des messages privés, avec des niveaux d’accès, des variables et des champs à remplir.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/postmodels/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Post Templates**.
3. ACP › Extensions › Bryxfr › Modèles de messages. Deux modèles d’exemple sont créés dans la langue par défaut du forum (« Se présenter » et « Signaler un problème ») ; ils peuvent être modifiés ou supprimés.

## Utilisation

Au-dessus du message, dans l’éditeur complet, la réponse rapide et les messages privés, la liste **Modèles de messages** donne les modèles proposés à ce membre dans ce forum (ou dans les messages privés). **Insérer** charge le texte du modèle et l’ajoute à l’endroit du curseur. Quand le modèle a des champs à remplir, un petit formulaire les demande d’abord. Le membre peut ensuite modifier le message avant de l’envoyer.

Le texte d’un modèle n’est envoyé qu’à l’insertion, après une nouvelle vérification des droits : la page ne contient que les titres. Il est demandé dès que le modèle est choisi dans la liste, puis gardé pour le reste de la page.

## Rédiger un modèle

- Texte libre avec BBCodes et émoticônes, comme dans l’éditeur.
- **Variables**, remplacées à l’insertion ou laissées vides quand elles ne s’appliquent pas ou que le membre ne peut pas les lire :

| Variable | Valeur |
|---|---|
| `{RECIPIENT_USERNAME}` | membre à qui l’on répond : auteur du message cité, du dernier message du sujet (réponse et réponse rapide) ou destinataire du message privé (choisi, ou auteur du message privé auquel on répond) |
| `{POSTER_USERNAME}` ou `{USERNAME}` | membre qui rédige |
| `{BOARD_NAME}` ou `{SITE_NAME}`, `{BOARD_URL}` | nom et adresse du forum |
| `{FORUM_NAME}`, `{TOPIC_TITLE}` | forum et sujet |
| `{FORUM_URL}`, `{TOPIC_URL}`, `{POST_URL}` | adresses du forum, du sujet et du message auquel on répond (réécrites par les extensions d’adresses lisibles) |
| `{FORUM_LINK}`, `{TOPIC_LINK}`, `{POST_LINK}` | les mêmes en liens BBCode `[url=…]…[/url]` |
| `{CURRENT_DATE}` ou `{DATE}`, `{CURRENT_TIME}` ou `{TIME}` | date et heure selon le fuseau du membre |

- **Champs à remplir** : `{{Nom}}`. Jusqu’à 20 noms de 60 caractères au plus ; un nom répété reçoit la même valeur. Les valeurs saisies sont insérées comme du texte : elles ne peuvent ni ouvrir ni fermer un BBCode. Dans un attribut, comme `[url={{Adresse}}]{{Titre}}[/url]`, la valeur est mise entre guillemets si besoin et ne peut pas sortir de l’attribut.
- **Réservé aux** : membres, modérateurs (dans les forums qu’ils modèrent), administrateurs ou fondateurs. Seul un fondateur peut créer, modifier ou supprimer un modèle réservé aux fondateurs.
- **Forums** : chaque modèle est proposé dans tous les forums où le membre a la permission `f_bryxfr_postmodels`.
- **Messages privés** : oui ou non.

La liste se range avec les flèches ; c’est l’ordre de la liste dans l’éditeur. **Aperçu** montre le texte comme dans un message, avec des valeurs d’exemple pour les variables et les champs. **Dupliquer** ouvre un nouveau modèle prérempli, intitulé « Copie de … ». Les ajouts, modifications, suppressions et réglages sont inscrits dans le journal d’administration.

## Permissions

| Permission | Type | Attribuée à l’installation |
|---|---|---|
| `f_bryxfr_postmodels` : peut insérer des modèles de messages | forum (Messages) | rôles Accès standard, Accès standard + sondages, Accès complet |
| `u_bryxfr_postmodels_pm` : peut insérer des modèles dans les messages privés | utilisateur (Messages privés) | groupe Utilisateurs inscrits, rôles Fonctionnalités standards et Toutes les fonctionnalités |
| `a_bryxfr_postmodels` : peut gérer les modèles de messages | administrateur (Messages) | rôles Administrateur standard et complet |

## Noms

- Table `phpbb_bryxfr_postmodels`, réglage `bryxfr_postmodels_enabled`, cache `_bryxfr_postmodels_catalog`, route `/postmodels/{model_id}`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.

## Désactivation et suppression des données

- La désactivation retire la liste de l’éditeur et le module ACP. La suppression des données retire la table, le réglage et les permissions.

## Limites

- La liste est placée par les événements `posting_editor_message_before` et `quickreply_editor_message_before` (prosilver et styles qui en héritent).
- Avec un éditeur visuel (WYSIWYG), c’est lui qui relit le texte inséré : le BBCode tapé dans un champ peut alors redevenir actif, comme s’il avait été tapé dans l’éditeur.
- L’insertion utilise l’éditeur de phpBB et JavaScript.
