# Journal des modifications

## 1.0.4

Corrections (issue #99).

- **Réponses** : un message écrit pendant que l’assistant rédige reçoit lui aussi sa réponse, et l’assistant répond au bon message quand plusieurs membres écrivent en même temps. Seul le membre qui a posé la question est conduit à la réponse quand elle arrive.
- Les étapes d’une réponse sont numérotées 1, 2, 3, même quand un texte les sépare. Les limites de longueur des messages du forum ne font plus perdre une réponse déjà payée.
- Les réponses ne contiennent que la mise en forme prévue, et un nom écrit par l’assistant ne prévient plus un membre.
- **Données envoyées** : les citations de membres qui n’ont pas accepté les conditions, les titres en attente d’approbation et les adresses e-mail des textes à retravailler ne partent plus chez Anthropic.
- **Onglet Textes** : un administrateur n’y trouve que les textes qu’il a le droit de modifier dans leur propre page. Le texte remplacé reste restaurable pendant 30 jours, comme annoncé.
- **Limites** : la limite par jour d’un membre compte aussi les réponses aux sujets sans réponse. Quand le budget du mois est atteint, le message affiché le dit.
- **Émojis** : acceptés dans les instructions, les types de sujets et le nom des forums, au lieu d’une erreur SQL. Une coche ou une lettre comme « Å » dans la première ligne d’une publication programmée n’en retire plus le titre.
- **Profil** : une image refusée ne supprime plus l’avatar en place, et un GIF transparent garde son fond quand il est réduit.
- « Tester la connexion » signale un modèle trop ancien pour l’assistant (avant Claude 4.6), au lieu d’un test réussi suivi de réponses toutes en échec.
- Une réponse interrompue est reprise après dix minutes, au lieu d’une heure au plus. Si le compte de l’assistant a été supprimé, rien n’est publié sous le nom d’un membre.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB. Une publication programmée parue sans titre avant cette version est à renommer à la main.

## 1.0.3

- Nouvel onglet Profil (demande de Bryx, issue #90) : nom de l’assistant, avatar, couleur du nom, titre et image du rang, signature, et les champs de profil du forum (localisation, site web, etc.), avec un aperçu.
- Le nom suit les règles du forum pour les noms d’utilisateur. Un nouveau nom s’applique aussi aux anciens messages et à l’appel par `@nom`.
- L’avatar et l’image du rang s’importent depuis l’administration. Une image trop grande est réduite.
- Les nouveaux messages de l’assistant portent sa signature. La mention « IA » reste toujours affichée.
- La suppression des données retire aussi l’avatar et l’image du rang.
- Pas de migration. À faire après la mise à jour : vider le cache.

## 1.0.2

- L’onglet Forums permet de choisir quand l’assistant répond, pour tous les forums à la fois puis forum par forum (demande de Bryx, issue #90) : jamais, quand on l’appelle, aux sujets sans réponse, aux nouveaux sujets qui posent une question, à tous les nouveaux sujets ou à tous les messages.
- Nouveau champ « Types de sujets » : l’administrateur décrit les sujets auxquels l’assistant répond, il se tait dans les autres.
- Le choix fait pour tous les forums vaut pour ceux que les invités peuvent lire, y compris les futurs forums. Un forum privé demande un choix explicite.
- Quand personne n’a appelé l’assistant, un silence ou un échec n’affiche rien, et la page ne se recharge plus pour rien.
- Migration `v102`, qui reprend les choix de la version 1.0.1. À faire après la mise à jour : vider le cache, et si l’extension était déjà activée, la désactiver puis l’activer.

## 1.0.1

- La clé d’API se saisit dans l’onglet Paramètres (demande de Bryx, issue #90). Elle est chiffrée avant d’être enregistrée et n’est plus jamais affichée. Celle de `config.php` reste possible et passe avant.
- L’extension demande OpenSSL, qui chiffre la clé.
- Migration `v101`. À faire après la mise à jour : vider le cache, et si l’extension était déjà activée, la désactiver puis l’activer.

## 1.0.0

- Première version (issue #90) : compte du forum présenté comme une intelligence artificielle, qui utilise Claude, d’Anthropic.
- Forum de discussion, réponses aux questions (appel par `@nom`, citation, sujets sans réponse), propositions pour les règles, les descriptions et les textes du Panneau d’accueil, publications à intervalles réguliers.
- Accord des membres sur la page `/ai-assistant` : 18 ans ou plus, et envoi de leurs messages à Anthropic. Sans cet accord, l’assistant ne répond pas et n’envoie pas leurs messages.
- Dépense maximale par mois, nombre de réponses par membre et par jour, pause après des échecs répétés, suivi des coûts.
- Clé d’API lue dans le fichier `config.php` du forum, jamais enregistrée en base.
- Migrations `v100`, `v100_account`, `v100_page` et `v100_menu`.
