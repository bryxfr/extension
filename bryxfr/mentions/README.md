# Mentions (bryxfr/mentions)

Permet de mentionner des membres avec `@pseudo` dans les messages : suggestions pendant la frappe, liens vers les profils et notification à chaque membre mentionné.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.

## Installation

1. Copier l’extension dans `ext/bryxfr/mentions/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Mentions**.
3. Réglages dans ACP › Général › Messages › Paramètres des messages, rubrique **Mentions**.

## Utilisation

- Écrire `@pseudo`, ou `@"pseudo avec espaces"` pour un pseudo qui contient des espaces ou finit par une ponctuation. Dans l’éditeur des messages, des messages privés et de la réponse rapide (et dans le mode BBCode d’un éditeur visuel SCEditor), les membres dont le pseudo commence par le texte tapé sont proposés avec leur avatar et la couleur de leur groupe : flèches, Entrée ou Tab pour choisir, Échap pour fermer.
- À l’envoi, chaque `@pseudo` d’un membre existant (actif ou fondateur, sans tenir compte des majuscules) devient un lien vers son profil. Les guillemets ne s’affichent pas et reviennent à la modification du message.
- À l’affichage, la mention montre le pseudo actuel du membre dans la couleur de son groupe, même s’il a changé de pseudo depuis.
- Jamais de mention dans les citations, le code, les liens, les adresses e-mail ni les images.
- La ponctuation qui suit un pseudo (`@admin,`) n’en fait pas partie.

## Notifications

- Le membre mentionné reçoit la notification « Mentionné par … » (sur le forum, et par e-mail s’il le choisit dans ses préférences), s’il peut lire le forum. L’auteur ne se notifie jamais lui-même ; un membre qui a l’auteur dans ses ennemis n’est jamais averti ; un membre mentionné plusieurs fois dans un message n’est averti qu’une fois.
- La notification passe en lue quand le membre lit le sujet, ou marque le forum ou tout le forum comme lu.
- Message modifié : seuls les membres nouvellement mentionnés sont avertis ; la notification de ceux qui ne sont plus mentionnés est retirée.
- Message en attente de validation : les membres sont avertis quand un modérateur l’approuve.
- Message supprimé : ses notifications sont retirées.
- Les mentions des messages privés font des liens mais n’envoient pas de notification (le destinataire reçoit déjà le message).

## Réglages

| Réglage | Défaut | Limites |
|---|---|---|
| Activer les mentions | Oui | désactivées, plus de nouveaux liens ni de notifications ; les liens existants restent |
| Caractères avant les suggestions | 2 | 1 à 10 |
| Suggestions affichées | 8 | 1 à 50 |
| Membres mentionnés par message | 10 | 1 à 50 ; au-delà, les `@pseudo` suivants restent du texte |
| Membres avertis par heure | 50 | 1 à 1000, par auteur ; au-delà, les mentions restent des liens sans notification |

La recherche de membres est limitée à 60 requêtes par minute et par membre.

## Permission

- `u_bryxfr_mentions` (Divers) : peut mentionner des membres. Attribuée au groupe Utilisateurs inscrits et aux rôles Fonctionnalités standards et Toutes les fonctionnalités.

## Noms

- Réglages `bryxfr_mentions_enabled`, `bryxfr_mentions_min_chars`, `bryxfr_mentions_max_results`, `bryxfr_mentions_per_post` et `bryxfr_mentions_per_hour`, type de notification `bryxfr.mentions.notification.type.mention`, route `/mentions/search`, balise `MENTION` du formateur de texte (jamais saisie comme BBCode).

## Désactivation et suppression des données

- Désactivée, l’extension laisse les mentions des messages en simple texte `@pseudo`. La suppression des données retire les réglages, la permission, les notifications, les préférences de notification des membres et les e-mails de notification gardés par phpBB.

## Limites

- La liste des suggestions s’ouvre sous la zone de texte, pas à côté du curseur.
