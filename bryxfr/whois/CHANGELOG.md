# Journal des modifications

## 1.0.10

Suite des corrections (issue #99).

- Les adresses IPv6 d’exemple ne sont plus envoyées au registre, quelle que soit la version de PHP. Les exemples de la page sont des adresses que les registres connaissent.
- Une réponse du registre avec un contact inhabituel s’affiche sans erreur.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- `README.md` : mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.9

Corrections (issue #99).

- Une adresse web ou une adresse IP avec un port est acceptée.
- Le domaine d’un nom d’hôte à plus de quatre parties est trouvé, et un nom refusé par le registre est cherché avec son domaine.
- Le résumé à copier et la valeur de DNSSEC suivent la langue de l’utilisateur.
- Une recherche ne part que d’une page ouverte depuis le forum ou en tapant son adresse.
- Les adresses partagées, d’exemple, de test et multicast ne sont plus envoyées aux registres, comme les adresses privées.
- La limite de recherches par heure tient aussi quand plusieurs demandes arrivent au même moment.
- Le journal d’administration affiche le nom de la page à l’activation de l’extension, au lieu de sa clé.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.8

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v108_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.7

- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v107_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.6

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v106_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.5

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- Correction : le message de refus disait que seuls les administrateurs et les modérateurs ont accès à la recherche, alors qu’une permission peut l’ouvrir à d’autres membres.

## 1.0.4

- Fichiers communs des pages d’administration mis à jour avec les autres extensions (issue #79). Cette page n’a pas d’onglets : rien ne change à l’affichage.

## 1.0.3

- Une page pour ses réglages : ACP › Extensions › Bryxfr › **Whois** (issue #78). Les limites par heure quittent les Paramètres de sécurité ; leurs valeurs et la permission demandée (`a_server`) ne changent pas.
- Page de recherche : champ et bouton sur une ligne, fiche en liste lisible sur téléphone.
- Migration `v103_page`. À faire après la mise à jour : désactiver puis activer Whois dans l’ACP.

## 1.0.2

- Lien **Whois** dans les liens rapides de la barre de navigation, pour les utilisateurs qui ont accès à la page.
- Journaux de l’ACP et du MCP : l’adresse IP de chaque entrée ouvre la page de recherche.
- Fiche d’un membre dans l’ACP et autres adresses d’un auteur dans le MCP : les liens Whois de phpBB ouvrent la page de recherche (script chargé seulement sur ces pages, pour les utilisateurs qui y ont accès).
- Bouton **Copier** pour le résumé en texte brut.
- Les liens ne sont plus réécrits pour les membres qui n’ont pas accès à la page (détail d’un message du MCP compris).
- Correction de la documentation : la suppression des données vide bien le cache (depuis 1.0.1).

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- Page de recherche `/whois` : nom de domaine ou adresse IPv4 / IPv6, interrogation RDAP du registre compétent (fichiers d’amorçage de l’IANA), fiche lisible et résumé à copier.
- Réservée aux administrateurs, aux modérateurs et aux utilisateurs ayant la permission `u_bryxfr_whois`.
- Saisie contrôlée, adresses privées et réservées refusées, HTTPS uniquement, limites par utilisateur et par forum, résultats en cache six heures.
- Liens Whois de « Qui est en ligne » et du détail d’un message dans le MCP dirigés vers la nouvelle page.
