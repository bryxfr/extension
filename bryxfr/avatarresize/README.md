# Avatar Resize (bryxfr/avatarresize)

Deux fonctions pour les avatars, chacune avec son interrupteur :

- **Redimensionnement** : réduit les avatars envoyés aux dimensions maximales du forum au lieu de les refuser, les redresse et retire les informations des photos.
- **Avatars dans les listes** : affiche un petit avatar rond devant chaque nom d’utilisateur dans la liste des membres et sur la page de l’équipe (ancienne extension Member Avatar).

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Pour le redimensionnement seulement : l’extension GD de PHP (JPEG, PNG, GIF et WebP selon ce que GD prend en charge sur le serveur). Sans elle, cette fonction reste arrêtée et l’ACP le signale ; les vignettes fonctionnent.

## Installation

1. Copier l’extension dans `ext/bryxfr/avatarresize/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Avatar Resize**.
3. ACP › Configuration générale › Paramètres des avatars, sections **Redimensionnement des avatars** (activé au départ) et **Avatars dans les listes** (désactivé au départ).

## Passage depuis Member Avatar

1. Envoyer Avatar Resize 1.0.2, sans désactiver Member Avatar ni supprimer son dossier.
2. ACP › Personnaliser › Gestion des extensions : désactiver puis activer **Avatar Resize**, ou seulement l’activer si elle ne l’est pas.
3. Member Avatar n’est plus active et ses vignettes sont affichées par Avatar Resize. Son dossier `ext/bryxfr/memberavatar/` peut alors être supprimé.

Les vignettes ne sont actives après le passage que si Member Avatar l’était. Le redimensionnement est actif : l’arrêter dans les réglages si besoin.

## Redimensionnement

- À l’envoi d’un avatar (UCP, ACP › Utilisateurs, groupes ; fichier ou adresse distante), l’image est traitée avant que phpBB ne contrôle ses dimensions :
  - trop grande ou couchée : redressée selon l’orientation enregistrée par les téléphones (EXIF), réduite pour tenir dans les dimensions maximales des avatars (proportions gardées, jamais agrandie), puis réencodée dans le même format (JPEG progressif et WebP à la qualité réglée, PNG compressé au maximum, en palette quand elle ne perd rien, transparence gardée) ;
  - à la bonne taille : avec **Retirer les informations des photos** (activé par défaut), ses métadonnées sont retirées **sans réencodage** (aucune perte de qualité, jamais plus lourde). Elle n’est réencodée que si cela la rend au moins 10 % plus légère.
- Métadonnées retirées : position GPS, appareil, date de prise de vue, EXIF, XMP, IPTC, commentaires, textes, vignettes intégrées, blocs des logiciels et données placées après la fin de l’image.
- Gardé : le profil de couleurs (ICC jusqu’à 16 Kio, gamma, chromaticités et cICP d’un PNG), remis aussi dans l’image réencodée, la transparence et les animations.
- Images animées (GIF, PNG animé, WebP animé) : nettoyées sans être réencodées (la boucle d’un GIF est gardée).
- **Plus grande photo acceptée** (8 192 Kio par défaut) : une photo plus lourde que la taille maximale des avatars du forum est quand même acceptée à l’envoi, puis la taille maximale du forum s’applique au fichier réduit. La limite d’envoi de PHP du serveur (`upload_max_filesize`) s’applique toujours.
- Une image que l’extension ne peut pas traiter (trop grande pour le serveur, animée à réduire) reste telle qu’envoyée, et phpBB lui applique ses contrôles habituels.
- Une image refusée par l’extension : structure illisible dont les métadonnées ne peuvent pas être retirées et que GD ne peut pas réencoder, ou JPEG dont l’en-tête lu par le décodeur ne correspond pas aux dimensions lues par phpBB (image piégée).

## Avatars dans les listes

- Liste des membres (tous les membres, vue d’un groupe, résultats de la recherche de membres) et page de l’équipe : une vignette ronde de 32 pixels devant le nom. La page de profil ne change pas : elle affiche déjà l’avatar en grand.
- Le réglage du forum **Activer les avatars** et la préférence du membre **Afficher les avatars** (UCP › Préférences du forum) sont respectés : si l’un des deux est désactivé, rien n’est affiché.
- Un membre sans avatar reçoit une pastille ronde avec la première lettre de son nom, dans la couleur de son groupe par défaut.
- La vignette est produite par la fonction d’avatar de phpBB : tous les types d’avatars (envoyé, galerie, distant, Gravatar ou ajouté par une extension) et l’événement `core.get_avatar_after` s’appliquent comme ailleurs. Ses dimensions sont réduites à 32 pixels en gardant les proportions.
- Les images sont chargées en différé par le navigateur (`loading="lazy"`).
- Événements de template de prosilver utilisés : `memberlist_body_username_prepend`, `memberlist_team_username_prepend` et `overall_header_head_append`. Les styles dérivés de prosilver affichent aussi les vignettes.

## Avatars déjà envoyés

```sh
php bin/phpbbcli.php bryxfr:avatarresize:optimize          # calcule le gain, n’écrit rien
php bin/phpbbcli.php bryxfr:avatarresize:optimize --apply  # nettoie les avatars
```

- Avatars envoyés des membres et des groupes : métadonnées retirées, réencodés s’ils y gagnent au moins 10 %. Leurs dimensions, enregistrées par phpBB, ne changent pas, et un avatar encore couché garde son orientation.

## Sécurité du serveur

- Une image de plus de **Plus grande image traitée** (40 mégapixels par défaut) n’est pas ouverte.
- La mémoire libre de PHP est vérifiée avant d’ouvrir une image.
- Les images animées (GIF à plusieurs images, PNG ou WebP animé) ne sont jamais réencodées : GD n’en garderait que la première image. Trop grandes, elles sont refusées par phpBB comme sans l’extension.
- Un JPEG en CMJN sans en-tête Adobe n’est jamais réencodé (GD le rendrait presque noir).
- Le fichier envoyé n’est remplacé qu’après vérification de l’image réencodée (format et dimensions).

## Noms

- Réglages `bryxfr_avatarresize_enabled`, `bryxfr_avatarresize_thumbnails`, `bryxfr_avatarresize_strip`, `bryxfr_avatarresize_quality`, `bryxfr_avatarresize_max_megapixels` et `bryxfr_avatarresize_max_upload`.
- Variables de template `BRYXFR_AVATARRESIZE_THUMBNAIL` et `S_BRYXFR_AVATARRESIZE_THUMBNAILS`. Les classes CSS gardent leur nom d’origine, `bryxfr-memberavatar*`.

## Désactivation et suppression des données

- La désactivation rend à phpBB son fonctionnement normal et retire les vignettes ; les avatars déjà réduits restent tels quels. La suppression des données retire les réglages.

## Limites

- Les avatars déjà enregistrés avant l’activation ne sont traités que par la commande `bryxfr:avatarresize:optimize`.
- Pendant l’affichage d’un formulaire d’envoi d’avatar, la taille maximale indiquée est celle de **Plus grande photo acceptée** : c’est la taille que le navigateur peut envoyer. Elle n’est jamais enregistrée à la place du réglage du forum.
