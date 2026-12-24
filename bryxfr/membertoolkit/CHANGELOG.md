# Journal des modifications

## 1.0.10

Suite des corrections (issue #99).

- **Au même moment** : deux membres qui réagissent ensemble au même message n’ont plus de page d’erreur, et l’auteur n’est averti qu’une fois ; de même quand un niveau est atteint. Deux sujets ouverts ensemble par un membre ne donnent plus d’erreur SQL. Un double-clic sur une réaction ne la retire plus.
- **Notifications** : elles fonctionnent avec Jabber, qui arrêtait la page. Un auteur qui n’a choisi que l’e-mail en reçoit un par jour au maximum pour un même message. Une notification suit les droits de lecture actuels de son auteur. Les émojis des titres sont justes dans les e-mails.
- **Compteurs** : le nouveau premier auteur d’un sujet est recompté aussitôt quand des messages sont supprimés en nombre.
- **Avatars** : une grande photo en hauteur n’arrête plus la page, un GIF plus petit que son cadre n’est plus étiré. Le format WebP est retiré : phpBB ne l’accepte pas pour les avatars. Une image dont le contenu est en WebP est refusée avant que l’avatar actuel soit supprimé. L’initiale d’un nom qui commence par `<`, `>` ou `&` est juste.
- **Réactions** : la réponse du forum ne reprend plus la place du curseur, une coupure du réseau affiche un message au lieu de remplacer la page, et les panneaux restent dans l’écran. Au-delà de dix réactions, chacune donne de nouveau le nom de ses derniers membres.
- **Messages les plus appréciés** : un caractère refusé par XML n’affiche plus d’avertissements, les notes des modérateurs restent hors de l’extrait, et la page demande une requête de moins.
- **Lecteurs d’écran** : les barres de progression des niveaux et des badges ont un nom.
- Une session expirée invite à se connecter, au lieu de dire que la réaction est interdite.
- **Contrastes élevés de Windows** : les états qui n’étaient montrés que par une couleur de fond restent visibles.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- phpBB 3.3.2 au minimum : avec phpBB 3.3.0 et 3.3.1, l’activation s’arrêtait au milieu sur une erreur.
- `README.md` : descriptions rendues conformes à ce que fait l’extension, et mots du pack français de phpBB.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.9

Corrections (issue #99).

- **Messages les plus appréciés** : un message modifié, masqué ou supprimé change aussitôt dans l’encadré, au lieu de cinq minutes au plus. Le contenu des spoilers n’y figure plus, et un membre n’y voit plus les messages de ceux qu’il ignore.
- **Compteurs** : les sujets lancés et les réactions reçues sont justes aussitôt quand un sujet entier est masqué, approuvé ou restauré, quand son premier message est supprimé, quand un forum ou un membre est supprimé, et après une restauration par Recycle Bin.
- **Notifications** : un auteur averti par e-mail l’est de nouveau pour les réactions suivantes, une fois la première notification lue ; un membre qui retire et remet sa réaction n’envoie pas plus d’un e-mail par jour pour un même message. La notification disparaît avec la dernière réaction, même quand son auteur est supprimé.
- **Réactions** : après la fin de la session et sans JavaScript, la connexion ramène au message au lieu d’une page d’erreur. Appuyer deux fois sur Entrée ne fait plus perdre la réponse rapide en cours. Les réactions d’un forum supprimé sont effacées avec lui.
- Un avatar GIF transparent garde son fond quand il est réduit.
- Une page de sujet demande une requête de moins par message qui a des réactions, et le recalcul de la nuit ne relit plus tous les sujets pour chaque membre.
- Le journal d’administration affiche le nom de la page à l’activation de l’extension, au lieu de sa clé.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB.

## 1.0.8

- Corrigé : dans la fenêtre « Trouver un membre », les miniatures d’avatar s’affichaient sans leur mise en forme (issue #98).
- À faire après la mise à jour : vider le cache de phpBB.

## 1.0.7

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v107_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.6

- Le menu et la page d’administration s’appellent « Outils des membres » en français, au lieu de « Member Toolkit », comme dans le journal d’administration. Rien ne change en anglais (issue #88).
- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v106_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.5

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v105_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.4

- Couleurs plus lisibles (issue #85) : l’initiale d’un membre sans avatar est blanche ou noire selon la couleur de son groupe, les niveaux « Nouveau venu » et « Expert » sont plus foncés, et les icônes des badges à obtenir sont moins pâles.

## 1.0.3

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- Les préférences de notification s’adressent au membre comme celles de phpBB : « Quelqu’un a réagi à l’un de vos messages ».
- « Plus grande photo acceptée » devient « Taille maximale d’un fichier importé », et « Plus grande image traitée » devient « Nombre maximal de mégapixels ».

## 1.0.2

- Onglets de la page d’administration redessinés : barre de boutons, onglet ouvert bien visible, survol, contour au clavier et icônes ; sur téléphone, l’icône passe au-dessus du nom et tous les onglets restent visibles (issue #79).
- Liste « Qui a réagi ? » : même style pour les filtres, avec les couleurs du forum ou de Theme Editor.

## 1.0.1

- Une page pour l’extension : ACP › Extensions › Bryxfr › **Member Toolkit**, avec les onglets Avatars, Niveaux et badges, Réactions (issue #78). Les réglages quittent les Paramètres des avatars et les Fonctionnalités du forum ; leurs valeurs ne changent pas.
- Page des niveaux et badges : les niveaux deviennent des cartes, comme les badges ; ce qui est obtenu est mis en évidence, et le reste se lit mieux (plus de texte estompé).
- Liste « Qui a réagi ? » : filtres plus lisibles et colonnes alignées. Les fenêtres des réactions prennent la couleur de fond de Theme Editor.
- Migration `v101_page`. À faire après la mise à jour : désactiver puis activer Member Toolkit dans l’ACP.

## 1.0.0

- Première version (issue #73) : réunit Avatar Resize 1.0.2 et Badges and Levels 1.0.4 en une seule extension, avec toutes leurs fonctions : redimensionnement des avatars, avatars devant les noms, niveaux et badges, réactions.
- Un interrupteur pour chaque fonction, aux mêmes endroits de l’ACP (Paramètres des avatars et Fonctionnalités du forum). Les quatre sont activées à l’installation, y compris les avatars devant les noms.
- Noms propres à l’extension pour la table, les colonnes, les réglages, la permission, les routes, les notifications, les classes CSS et l’événement `bryxfr.membertoolkit.reaction_after`. Les adresses `/badges` et `/reactions/{id}` ne changent pas.
- Aucune reprise des données des anciennes extensions : leurs restes éventuels ne sont ni lus ni effacés, et ne gênent pas l’installation.
- Commande `bryxfr:membertoolkit:optimize-avatars` (avant : `bryxfr:avatarresize:optimize`).
