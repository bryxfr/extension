# Journal des modifications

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
