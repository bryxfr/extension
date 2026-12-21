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
  - redressée selon l’orientation enregistrée par les téléphones (EXIF) ;
  - réduite pour tenir dans les dimensions maximales des avatars, proportions gardées, jamais agrandie ;
  - réécrite dans le même format (JPEG progressif et WebP à la qualité réglée, PNG compressé au maximum, transparence gardée).
- La réécriture retire les métadonnées : position GPS, appareil, date de prise de vue, XMP, IPTC, commentaires, vignettes intégrées. Avec **Retirer les informations des photos** (activé par défaut), chaque avatar envoyé est réécrit, même à la bonne taille.
- **Plus grande photo acceptée** (8 192 Kio par défaut) : une photo plus lourde que la taille maximale des avatars du forum est quand même acceptée à l’envoi, puis la taille maximale du forum s’applique au fichier réduit. La limite d’envoi de PHP du serveur (`upload_max_filesize`) s’applique toujours.
- Rien n’est refusé par l’extension elle-même : une image qu’elle ne peut pas traiter reste telle qu’envoyée, et phpBB lui applique ses contrôles habituels.

## Sécurité du serveur

- Une image de plus de **Plus grande image traitée** (40 mégapixels par défaut) n’est pas ouverte.
- La mémoire libre de PHP est vérifiée avant d’ouvrir une image.
- Les images animées (GIF à plusieurs images, WebP animé) ne sont jamais modifiées : GD n’en garderait que la première image. Trop grandes, elles sont refusées par phpBB comme sans l’extension.
- Le fichier envoyé n’est remplacé qu’après vérification de l’image réécrite (format et dimensions).

## Noms

- Réglages `bryxfr_avatarresize_strip`, `bryxfr_avatarresize_quality`, `bryxfr_avatarresize_max_megapixels` et `bryxfr_avatarresize_max_upload`.

## Désactivation et suppression des données

- La désactivation rend à phpBB son fonctionnement normal ; les avatars déjà réduits restent tels quels. La suppression des données retire les réglages.

## Limites

- Les avatars déjà enregistrés avant l’activation ne sont pas traités.
- Pendant l’affichage d’un formulaire d’envoi d’avatar, la taille maximale indiquée est celle de **Plus grande photo acceptée** : c’est la taille que le navigateur peut envoyer. Elle n’est jamais enregistrée à la place du réglage du forum.
