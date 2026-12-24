# Journal des modifications

## 1.0.11

Suite des corrections (issue #99).

- Un fichier dont le nom n’est pas en UTF-8 s’affiche dans la liste de ce qui est effacé, au lieu d’une ligne vide.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- `README.md` : mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.10

Corrections (issue #99).

- Tous les paramètres d’envoi des e-mails sont conservés : il manquait la vérification du certificat du serveur SMTP, l’adresse d’expéditeur imposée et la taille des envois.
- « Annuler » et la désactivation de l’extension attendent la fin de l’étape en cours, ne laissent plus de tables ni de dossier derrière elles, et rouvrent toujours le forum s’il était ouvert. Si le nouveau forum vient d’être mis en place, la page dit qu’il est trop tard.
- Le nouveau forum n’est mis en place que si toutes ses tables sont là.
- Un dossier de fichiers (`files/`, `images/…`) qui est un lien vers un autre emplacement est signalé avant de commencer.
- Le compte d’AI Assistant n’est plus copié avec les membres : l’extension le crée de nouveau, sans « AI Assistant 2 ».
- Page de confirmation : le texte de la case qui conserve les comptes des membres s’affiche en entier.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.9

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v109_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.8

- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v108_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.7

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v107_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.6

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- Toutes les consignes, dont celles du fichier `README.txt` de la sauvegarde, s’adressent à l’administrateur de la même façon.

## 1.0.5

- Fichiers communs des pages d’administration mis à jour avec les autres extensions (issue #79). Cette page n’a pas d’onglets : rien ne change à l’affichage.

## 1.0.4

- Page de l’ACP à la présentation commune des extensions bryxfr (issue #78). Les étapes et les contrôles de la remise à zéro ne changent pas.

## 1.0.3

- Case à cocher avant la remise à zéro pour garder les comptes des membres (nom, mot de passe, adresse e-mail, date d’inscription) et la date de création du forum (décision de Bryx, issue #76). Sans elle, le forum repart avec le seul compte du fondateur.
- Comptes copiés par étapes avant l’échange des tables, avec reprise après une interruption. Tous deviennent de simples membres ; les comptes inactifs et les bannissements en cours le restent.

## 1.0.2

- Les fichiers des styles et des langues ajoutés restent aussi en place (décision de Bryx, issue #66). Ils sont à installer de nouveau depuis l’ACP.

## 1.0.1

- Les fichiers des extensions restent dans `ext/`, celle-ci comprise (demande de Bryx, issue #66). Leurs données et leurs réglages partent toujours avec les tables : elles sont à activer de nouveau sur le nouveau forum.

## 1.0.0

- Première version (issue #66) : remise du forum dans l’état d’une nouvelle installation de phpBB, depuis une page de l’ACP réservée aux fondateurs. Activer l’extension n’efface rien.
- Sauvegarde des tables par l’extracteur de phpBB, rechargée et comparée à l’original, visible dans Maintenance › Restaurer.
- Nouveau forum construit par les tâches de l’installateur de phpBB dans des tables provisoires, puis échange en une seule requête.
- Fichiers ajoutés déplacés dans un dossier protégé de `store/`, avec une notice de restauration.
- Compte du fondateur et réglages du serveur gardés, `config.php` intact.
- Reprise après une interruption, annulation jusqu’à la confirmation.
- phpBB 3.3.19 et 3.3.20, MySQL ou MariaDB, PHP 7.2 ou supérieur.
