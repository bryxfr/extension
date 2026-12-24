# Member Toolkit (bryxfr/membertoolkit)

Quatre fonctions pour les membres, chacune avec son interrupteur :

- **Redimensionnement des avatars** : réduit les avatars envoyés aux dimensions maximales du forum au lieu de les refuser, les redresse et retire les informations des photos.
- **Avatars devant les noms** : affiche un petit avatar rond devant chaque nom d’utilisateur dans la liste des membres et sur la page de l’équipe.
- **Niveaux et badges** : donne aux membres des points selon leur participation, des niveaux de « Nouveau venu » à « Légende » et des badges pour leurs étapes.
- **Réactions** : permet aux membres de réagir aux messages avec six émojis, montre qui a réagi et met en avant les messages les plus appréciés des longs sujets.

## Prérequis

- phpBB 3.3.2 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Pour le redimensionnement seulement : l’extension GD de PHP (JPEG, PNG et GIF, les formats que phpBB accepte pour un avatar). Sans elle, cette fonction reste arrêtée et l’administration le signale ; les autres fonctionnent.

## Installation

1. Copier l’extension dans `ext/bryxfr/membertoolkit/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Member Toolkit**.

3. Extensions › Bryxfr › **Outils des membres** : tous les paramètres, dans trois onglets.

Les quatre fonctions sont activées au départ.

Après l’installation, la tâche planifiée compte les sujets de tous les membres (500 membres par passage). Tant que ce premier comptage n’est pas fini, personne n’est notifié d’un changement de niveau, pour ne pas notifier tout le forum à l’installation.

### Anciennes extensions

Member Toolkit remplace Avatar Resize (`bryxfr/avatarresize`, avec l’ancienne Member Avatar) et Badges and Levels (`bryxfr/badges`, avec l’ancienne Reactions). C’est une nouvelle extension : les paramètres et les réactions des anciennes ne sont pas repris. Leurs restes éventuels dans la base de données portent d’autres noms : ils ne gênent pas l’installation, et Member Toolkit ne les lit pas et ne les efface pas.

## Paramètres

Extensions › Bryxfr › **Outils des membres** (permission `a_board`). Un onglet dont toutes les fonctions sont arrêtées porte la mention « Désactivé ».

| Fonction | Onglet | Interrupteur |
|---|---|---|
| Redimensionnement des avatars | Avatars | **Redimensionner les avatars importés** |
| Avatars devant les noms | Avatars | **Afficher les avatars devant les noms** |
| Niveaux et badges | Niveaux et badges | **Activer les niveaux et les badges** |
| Réactions | Réactions | **Activer les réactions** |

Les dimensions maximales des avatars restent un paramètre de phpBB (panneau de contrôle d’administration, Général › Paramètres des avatars).

- **Niveaux et badges** sur Non : les niveaux, les badges, leur page et leurs notifications disparaissent. Les points restent comptés, pour être justes si la fonction est remise en marche ; les niveaux passés entre-temps ne sont pas notifiés.
- **Activer les réactions** sur Non : la barre, la liste, l’encadré des messages les plus appréciés et les nouvelles notifications disparaissent. Les réactions déjà données sont gardées et comptent toujours dans les points.

## Redimensionnement des avatars

- À l’envoi d’un avatar (panneau de contrôle utilisateur, ou administration des utilisateurs et des groupes ; fichier ou adresse distante), l’image est traitée avant que phpBB ne contrôle ses dimensions :
  - trop grande ou couchée : redressée selon l’orientation enregistrée par les téléphones (EXIF), réduite pour tenir dans les dimensions maximales des avatars (proportions gardées, jamais agrandie), puis réencodée dans le même format (JPEG progressif à la qualité réglée, PNG compressé au maximum, en palette quand elle ne perd rien, transparence gardée) ;
  - à la bonne taille : avec **Retirer les informations cachées des photos** (activé par défaut), ses métadonnées sont retirées **sans réencodage** (aucune perte de qualité, jamais plus lourde). Elle n’est réencodée que si cela la rend au moins 10 % plus légère.
- Métadonnées retirées : position GPS, appareil, date de prise de vue, EXIF, XMP, IPTC, commentaires, textes, vignettes intégrées, blocs des logiciels et données placées après la fin de l’image.
- Gardé : le profil de couleurs (ICC jusqu’à 16 Kio, gamma, chromaticités et cICP d’un PNG), remis aussi dans l’image réencodée, la transparence et les animations.
- Images animées (GIF, PNG animé) : nettoyées sans être réencodées (la boucle d’un GIF est gardée).
- **Taille maximale d’un fichier importé** (8 192 Kio par défaut) : une photo plus lourde que la taille maximale des avatars du forum est quand même acceptée à l’envoi, puis la taille maximale du forum s’applique au fichier réduit. La limite d’envoi de PHP du serveur (`upload_max_filesize`) s’applique toujours.
- Une image que l’extension ne peut pas traiter (trop grande pour le serveur, animée à réduire) reste telle qu’envoyée, et phpBB lui applique ses contrôles habituels.
- Une image refusée par l’extension : structure illisible dont les métadonnées ne peuvent pas être retirées et que GD ne peut pas réencoder, ou JPEG dont l’en-tête lu par le décodeur ne correspond pas aux dimensions lues par phpBB (image piégée).

### Avatars déjà envoyés

```sh
php bin/phpbbcli.php bryxfr:membertoolkit:optimize-avatars          # calcule le gain, n’écrit rien
php bin/phpbbcli.php bryxfr:membertoolkit:optimize-avatars --apply  # nettoie les avatars
```

- Avatars envoyés des membres et des groupes : métadonnées retirées, réencodés s’ils y gagnent au moins 10 %. Leurs dimensions, enregistrées par phpBB, ne changent pas, et un avatar encore couché garde son orientation.

### Sécurité du serveur

- Une image de plus de **Nombre maximal de mégapixels** (40 mégapixels par défaut) n’est pas ouverte.
- La mémoire libre de PHP est vérifiée avant d’ouvrir une image.
- Les images animées (GIF à plusieurs images, PNG animé) ne sont jamais réencodées : GD n’en garderait que la première image. Trop grandes, elles sont refusées par phpBB comme sans l’extension.
- Un JPEG en CMJN sans en-tête Adobe n’est jamais réencodé (GD le rendrait presque noir).
- Le fichier envoyé n’est remplacé qu’après vérification de l’image réencodée (format et dimensions).

## Avatars devant les noms

- Liste des membres (tous les membres, vue d’un groupe, résultats de la recherche de membres) et page de l’équipe : une vignette ronde de 32 pixels devant le nom. La page de profil ne change pas : elle affiche déjà l’avatar en grand.
- Le paramètre du forum **Activer les avatars** et la préférence du membre **Afficher les avatars** (panneau de contrôle utilisateur, Préférences du forum) sont respectés : si l’un des deux est désactivé, rien n’est affiché.
- Un membre sans avatar reçoit une pastille ronde avec la première lettre de son nom, dans la couleur de son groupe par défaut. La lettre est blanche ou noire, selon ce qui se lit le mieux sur cette couleur.
- La vignette est produite par la fonction d’avatar de phpBB : tous les types d’avatars (envoyé, galerie, distant, Gravatar ou ajouté par une extension) et l’événement `core.get_avatar_after` s’appliquent comme ailleurs. Ses dimensions sont réduites à 32 pixels en gardant les proportions.
- Les images sont chargées en différé par le navigateur (`loading="lazy"`).
- Événements de template de prosilver utilisés : `memberlist_body_username_prepend`, `memberlist_team_username_prepend`, `overall_header_head_append` et `simple_header_head_append` (fenêtre « Trouver un membre »). Les styles dérivés de prosilver affichent aussi les vignettes.

## Niveaux et badges

### Points

- 1 point par message, d’après le compteur de messages de phpBB (forums qui comptent les messages).
- 2 points par sujet lancé et visible, dans un forum qui compte les messages (réglable de 0 à 100).
- 1 point par réaction reçue d’un autre membre sur un message visible (réglable de 0 à 100).

### Niveaux

| Niveau | À partir de |
|---|---|
| Nouveau venu | l’inscription |
| Membre actif | 10 points |
| Habitué | 50 points |
| Confirmé | 200 points |
| Expert | 1 000 points |
| Légende | 5 000 points |

Le niveau s’affiche sous le rang de l’auteur dans les sujets (désactivable) et dans le profil. Un membre qui atteint un niveau supérieur reçoit la notification « Vous avez atteint un nouveau niveau » (désactivable dans son panneau de contrôle utilisateur). S’il active aussi l’e-mail pour cette notification, il reçoit un e-mail dans sa langue avec ses points et le lien vers la page des badges.

### Badges

- Messages : 1, 100, 500, 1 000 et 5 000 messages.
- Sujets : 10 et 50 sujets lancés.
- Réactions reçues : 10, 100 et 500 (affichés sur la page des badges seulement quand les réactions sont activées).
- Ancienneté : un, deux et cinq ans d’inscription.

Les badges obtenus s’affichent dans le profil. La page `/badges` (`app.php/badges` sans réécriture des adresses) explique les points, les niveaux et les badges, et montre à chaque membre sa progression.

### Compteurs

- Les compteurs sont gardés dans la table des utilisateurs : rien n’est recompté à l’affichage.
- Une réaction est comptée dès qu’elle est ajoutée ou retirée, via l’événement `bryxfr.membertoolkit.reaction_after`.
- Les sujets lancés et les réactions reçues des membres concernés sont recomptés exactement à chaque changement : nouveau sujet ; messages ou sujets supprimés, approuvés, désapprouvés, supprimés de façon réversible ou restaurés ; changement d’auteur par un modérateur ; messages déplacés, scindés ou fusionnés ; forum ou membre supprimé ; contenu remis par l’extension Recycle Bin. Les niveaux sont vérifiés au passage, ce qui notifie aussi un membre dont le message vient d’être approuvé.
- Chaque nuit, la tâche planifiée recompte tous les membres (500 par passage) puis met les niveaux à jour.

## Réactions

- Six réactions : J’aime 👍, J’adore ❤️, Drôle 😂, Waouh 😮, Triste 😢 et En colère 😠. Un membre a au maximum une réaction par message : il peut l’ajouter, la changer ou la retirer (un clic sur sa réaction la retire).
- Sous chaque message, une barre montre le nombre de chaque réaction ; au survol, les noms des derniers membres qui l’ont choisie. Le bouton **Réagir** ouvre le choix des émojis.
- Les réactions s’enregistrent sans recharger la page, par un formulaire (POST) : le focus reste sur le bouton utilisé et le résultat est annoncé aux lecteurs d’écran. Sans JavaScript, le formulaire fonctionne aussi et ramène au message. Un double clic ne change la réaction qu’une fois.
- **Qui a réagi ?** ouvre sous le message un panneau avec les derniers membres de chaque réaction, chargé à la première ouverture. Son lien mène à la liste complète, du plus récent au plus ancien, filtrable par réaction et paginée (50 par page). Adresse `/reactions/{id}` (`app.php/reactions/{id}` sans réécriture des adresses). Un seul panneau reste ouvert ; un clic ailleurs ou Échap le ferme.
- Sur la première page d’un sujet d’au moins 20 messages (réglable), un encadré **Messages les plus appréciés** liste, avec un extrait, les trois messages qui ont reçu le plus de réactions (réglable, au moins deux réactions par message). Les citations, le contenu masqué, les spoilers, les notes `[mod]` des modérateurs, les images et les pièces jointes ne figurent pas dans l’extrait. Un membre n’y voit pas les messages de ceux qu’il ignore. Le classement est gardé cinq minutes en cache et renouvelé à chaque réaction dans le sujet ; le texte des messages est relu à chaque affichage : un message modifié, masqué ou supprimé change aussitôt.
- L’auteur du message reçoit une notification « Quelqu’un a réagi à l’un de vos messages » (désactivable dans son panneau de contrôle utilisateur). Une seule notification par message : tant qu’elle n’est pas lue, elle est mise à jour avec les derniers membres et remonte en tête de liste ; une fois lue, seule une nouvelle réaction la renouvelle. Elle disparaît si toutes les réactions sont retirées, ou avec le message. L’auteur peut aussi la recevoir par e-mail en l’activant dans ses préférences de notification ; un membre qui retire et remet sa réaction ne lui envoie pas plus d’un e-mail par jour pour un même message. S’il n’a choisi que l’e-mail, il en reçoit un par jour au maximum pour chaque message, quel que soit le nombre de réactions.

### Règles

- Réservé aux membres inscrits ayant la permission `u_bryxfr_membertoolkit_react`, jamais aux robots ni aux invités, ni pendant le test des permissions d’un autre membre.
- Pas de réaction à ses propres messages.
- Seulement sur les messages approuvés des forums lisibles. Dans un sujet ou un forum verrouillé, seuls les modérateurs du forum peuvent encore réagir.
- Limite de 30 réactions ajoutées, changées ou retirées par minute et par membre (réglable, 0 sans limite).
- Les compteurs et la liste restent visibles par tous ceux qui peuvent lire le message.
- Les réactions d’un message supprimé définitivement, des messages d’un sujet ou d’un forum supprimé et d’un membre supprimé sont effacées avec eux. L’extension Recycle Bin garde celles des messages et les remet avec eux.

### Permission

- `u_bryxfr_membertoolkit_react` (onglet Divers des permissions utilisateur) : accordée à l’installation au groupe des utilisateurs inscrits et aux rôles « Fonctionnalités standard » et « Toutes les fonctionnalités ».

### Pour les autres extensions

L’événement `bryxfr.membertoolkit.reaction_after` est déclenché après chaque ajout, changement ou retrait, avec les variables `post_id`, `poster_id` (auteur du message), `user_id` (membre qui a réagi), `old` et `new` (type de réaction, vide quand il n’y en a pas).

## Noms

`mtk` est l’abréviation de Member Toolkit dans les noms qui doivent rester courts.

- Interrupteurs : `bryxfr_membertoolkit_resize`, `bryxfr_membertoolkit_thumbnails`, `bryxfr_membertoolkit_badges` et `bryxfr_membertoolkit_reactions`. Les autres paramètres d’une fonction commencent par le nom de son interrupteur (par exemple `bryxfr_membertoolkit_resize_quality`).
- Base de données : table `phpbb_bryxfr_mtk_reactions`, colonnes `user_bryxfr_mtk_topics`, `user_bryxfr_mtk_reactions` et `user_bryxfr_mtk_level` de la table des utilisateurs.
- Routes : `bryxfr_membertoolkit_badges` (`/badges`), `bryxfr_membertoolkit_reactions_who` (`/reactions/{id}`) et `bryxfr_membertoolkit_reactions_react` (`/reactions/{id}/react`, POST).
- Tâche planifiée `bryxfr.membertoolkit.cron.resync`, notifications `bryxfr.membertoolkit.notification.type.level` et `bryxfr.membertoolkit.notification.type.reaction`.
- Clés de langue et variables de template `BRYXFR_MTK_*`, classes CSS `bryxfr-mtk-*`, entrées de cache `_bryxfr_mtk_reactions_*`.

## Désactivation et suppression des données

- La désactivation rend à phpBB son fonctionnement normal et retire les vignettes, les niveaux, les badges, la page, les réactions et les notifications. Les avatars déjà réduits restent tels quels.
- La suppression des données retire les colonnes, **toutes les réactions**, la permission, les paramètres, les notifications, les préférences de notification des membres et les e-mails de notification gardés par phpBB.

## Limites

- Les avatars déjà enregistrés avant l’activation ne sont traités que par la commande `bryxfr:membertoolkit:optimize-avatars`.
- Pendant l’affichage d’un formulaire d’envoi d’avatar, la taille maximale indiquée est celle de **Taille maximale d’un fichier importé** : c’est la taille que le navigateur peut envoyer. Elle n’est jamais enregistrée à la place du paramètre du forum.
- Les changements de messages faits pendant que l’extension est désactivée, ou par un outil qui ne passe pas par les fonctions de phpBB, ne sont rattrapés qu’au recompte de la nuit.
- L’affichage est prévu pour les styles basés sur prosilver ; un style très différent peut demander une adaptation des feuilles de style.
