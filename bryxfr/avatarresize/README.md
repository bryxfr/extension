# Avatar Resize (bryxfr/avatarresize)

Réduit les avatars envoyés aux dimensions maximales du forum au lieu de les refuser, les redresse et retire les informations des photos.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur avec l’extension GD (JPEG, PNG, GIF et WebP selon ce que GD prend en charge sur le serveur).

## Installation

1. Copier l’extension dans `ext/bryxfr/avatarresize/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Avatar Resize**.
3. ACP › Configuration générale › Paramètres des avatars, section **Redimensionnement des avatars**.

## Fonctionnement

- À l’envoi d’un avatar (UCP, ACP › Utilisateurs, groupes ; fichier ou adresse distante), l’image est traitée avant que phpBB ne contrôle ses dimensions :
  - trop grande ou couchée : redressée selon l’orientation enregistrée par les téléphones (EXIF), réduite pour tenir dans les dimensions maximales des avatars (proportions gardées, jamais agrandie), puis réencodée dans le même format (JPEG progressif et WebP à la qualité réglée, PNG compressé au maximum, en palette quand elle ne perd rien, transparence gardée) ;
  - à la bonne taille : avec **Retirer les informations des photos** (activé par défaut), ses métadonnées sont retirées **sans réencodage** (aucune perte de qualité, jamais plus lourde). Elle n’est réencodée que si cela la rend au moins 10 % plus légère.
- Métadonnées retirées : position GPS, appareil, date de prise de vue, EXIF, XMP, IPTC, commentaires, textes, vignettes intégrées, blocs des logiciels et données placées après la fin de l’image.
- Gardé : le profil de couleurs (ICC jusqu’à 16 Kio, gamma, chromaticités et cICP d’un PNG), remis aussi dans l’image réencodée, la transparence et les animations.
- Images animées (GIF, PNG animé, WebP animé) : nettoyées sans être réencodées (la boucle d’un GIF est gardée).
- **Plus grande photo acceptée** (8 192 Kio par défaut) : une photo plus lourde que la taille maximale des avatars du forum est quand même acceptée à l’envoi, puis la taille maximale du forum s’applique au fichier réduit. La limite d’envoi de PHP du serveur (`upload_max_filesize`) s’applique toujours.
- Une image que l’extension ne peut pas traiter (trop grande pour le serveur, animée à réduire) reste telle qu’envoyée, et phpBB lui applique ses contrôles habituels.
- Une image refusée par l’extension : structure illisible dont les métadonnées ne peuvent pas être retirées et que GD ne peut pas réencoder, ou JPEG dont l’en-tête lu par le décodeur ne correspond pas aux dimensions lues par phpBB (image piégée).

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

- Réglages `bryxfr_avatarresize_strip`, `bryxfr_avatarresize_quality`, `bryxfr_avatarresize_max_megapixels` et `bryxfr_avatarresize_max_upload`.

## Désactivation et suppression des données

- La désactivation rend à phpBB son fonctionnement normal ; les avatars déjà réduits restent tels quels. La suppression des données retire les réglages.

## Limites

- Les avatars déjà enregistrés avant l’activation ne sont traités que par la commande `bryxfr:avatarresize:optimize`.
- Pendant l’affichage d’un formulaire d’envoi d’avatar, la taille maximale indiquée est celle de **Plus grande photo acceptée** : c’est la taille que le navigateur peut envoyer. Elle n’est jamais enregistrée à la place du réglage du forum.
