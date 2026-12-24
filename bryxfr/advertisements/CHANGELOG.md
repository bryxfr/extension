# Journal des modifications

## 1.0.17

Suite des corrections (issue #99).

- **Images** : leur place est réservée pendant leur chargement, et la page ne bouge plus quand elles s’affichent. Une publicité déjà en place prend sa taille au prochain enregistrement de la page des publicités.
- Une image avec un lien mais sans description est annoncée « Publicité » par les lecteurs d’écran.
- Les publicités et le message aux visiteurs ne sont plus imprimés, comme le dit le `README.md`.
- Deux enregistrements des publicités au même moment ne font plus disparaître l’image que l’un d’eux vient d’envoyer.
- Un identifiant d’éditeur avec des accents est refusé tel qu’il a été écrit, au lieu d’être changé en points d’interrogation.
- Une page ouverte pendant un enregistrement ne peut plus remettre les anciennes valeurs en place.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- `README.md` : un bloc AdSense s’affiche aussi dans les forums réservés, dont Google peut alors lire la page ; mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.16

Corrections (issue #99).

- **Clics** : quand le comptage est activé, un clic ouvre exactement l’adresse du lien, même quand elle contient `&`. Il n’est compté que si un navigateur ouvre vraiment l’adresse, et plus quand une page la charge comme une image.
- **Affichages** : une image n’est comptée qu’une fois chargée et visible à moitié. Le comptage n’ajoute plus d’invités à « Qui est en ligne », même quand le fichier de l’image manque sur le serveur.
- Les accents du lien d’une image sont conservés : ils devenaient des points d’interrogation.
- La description d’une image garde ses 150 caractères, même avec des guillemets ou un `&`.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.15

- Nouvel onglet « Bloqueurs de publicité » (issue #95) : un bandeau en haut de chaque page du forum pour les visiteurs qui bloquent la publicité, à la place du petit message en bas de l’écran. Fermé, il ne revient pas avant 7 jours.
- Message personnalisable (500 caractères au maximum), affichage aux membres en plus des invités, aperçu sur le forum.
- Partie « Publicité » ajoutée en bas de la politique de confidentialité selon les paramètres, avec un lien « Pourquoi de la publicité ? » dans le bandeau. Elle se désactive dans l’onglet.
- Détection plus sûre : un bloqueur qui refuse le message de consentement de Google est maintenant reconnu, alors que rien ne s’affichait. Une connexion lente ou coupée, un fichier absent, un emplacement vide ou un consentement refusé ne déclenchent pas le message.
- Les emplacements bloqués sont masqués, sans vide dans la page. Une image du forum qui s’affiche malgré un bloqueur reste en place.
- Le résultat du test reste dans le navigateur. Rien pour les robots, sur les pages de connexion, sur la version imprimable ni sans JavaScript.
- Emplacements et message gardés dans le cache de phpBB : une requête de moins par page.
- Après la mise à jour, vider le cache. Migration `v1015`, facultative : le message fonctionne sans elle. Les publicités et les paramètres sont conservés ; un forum qui affichait déjà le message continue de l’afficher aussi aux membres.

## 1.0.14

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1014_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.13

- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v1013_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.12

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v1012_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.11

- La mention « Publicité » n’est plus atténuée : elle est lisible avec prosilver et avec tous les modèles de l’Éditeur de thèmes (issue #85).

## 1.0.10

- Le menu et la page d’administration s’appellent « Publicités » en français (issue #81).

## 1.0.9

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- « Avis aux bloqueurs de publicité » devient « Message aux visiteurs qui bloquent la publicité », et le bloc AdSense est appelé « bloc d’annonces », comme chez Google.

## 1.0.8

- Fichiers communs des pages d’administration mis à jour avec les autres extensions (issue #79). Cette page n’a pas d’onglets : rien ne change à l’affichage.

## 1.0.7

- Page de l’ACP à la présentation commune des extensions bryxfr : réglages et compteurs en cartes, un volet par emplacement (issue #78).
- L’avis aux bloqueurs de publicité prend la couleur de fond de Theme Editor quand un thème en règle une.
- Correction : la touche Entrée dans un champ enregistre les réglages, au lieu de remettre les compteurs à zéro.

## 1.0.6

- Les images des annonces ne sont plus gardées que par les navigateurs (`Cache-Control: private`) : phpBB peut joindre des cookies de session à la réponse, qu’un cache partagé (CDN, proxy) ne doit pas redonner à d’autres visiteurs (issue #77). Les durées ne changent pas.

## 1.0.5

- Les images des publicités s’envoient par fichier, au lieu d’une adresse à saisir : image et image pour petit écran de chaque emplacement, avec aperçu et case de suppression (issue #63).
- Contrôle par les classes d’envoi de phpBB : PNG, JPEG, GIF ou WebP, 2 Mio et 4000 pixels par côté au plus, contenu conforme à l’extension, nom aléatoire. Un fichier remplacé ou supprimé est effacé du serveur.
- Les adresses déjà enregistrées restent affichées jusqu’à leur remplacement.
- Route `/bryxfr/visual/{fichier}`, dossier `files/bryxfr_advertisements/`, migration `v105`.

## 1.0.4

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.3

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v103`.

## 1.0.2

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Advertisements ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v102`.

## 1.0.1

- AdSense chargé seulement après l’accord du visiteur dans le message de consentement de Google (TCF : finalité 1, fournisseur 755), ou hors RGPD ; plus aucune annonce demandée si l’accord est retiré.
- Blocs AdSense de taille fixe selon la largeur de l’écran, réservée dès l’affichage ; blocs hors du haut de page demandés à l’approche de l’écran ; bloc vide laissé invisible.
- Comptage facultatif des affichages et des clics des publicités image, tableau et remise à zéro dans l’ACP.
- Correction : les adresses d’image ou de lien commençant par `/` étaient refusées par le navigateur dans le formulaire de l’ACP.
- Migration `v101`.

## 1.0.0

- Quatre emplacements : haut et bas de l’index, des forums et des sujets, après le premier message, et dans les listes de sujets à une fréquence réglable.
- Pour chaque emplacement, un bloc Google AdSense ou une image (image pour petit écran, lien et description facultatifs), avec contrôle des identifiants et des adresses.
- Jamais sur les pages de connexion, dans l’ACP, dans les réponses AJAX ni à l’impression.
- Publicités réservées aux invités ou masquées pour des groupes choisis.
- Avis facultatif aux bloqueurs de publicité.
