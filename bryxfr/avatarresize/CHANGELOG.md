# Journal des modifications

## 1.0.1

- Avatar à la bonne taille nettoyé sans réencodage : seuls les blocs utiles de l’image sont recopiés (JPEG, PNG, GIF, WebP) ; réencodé seulement s’il y gagne au moins 10 % (issue #40).
- Profil de couleurs gardé (ICC, gamma, chromaticités, cICP) et remis après le réencodage par GD ; PNG en palette quand elle ne perd rien.
- Images animées nettoyées sans réencodage (boucle des GIF gardée) ; JPEG CMJN sans en-tête Adobe jamais réencodé.
- Refus d’une image dont les métadonnées ne peuvent pas être retirées ou dont l’en-tête JPEG est piégé.
- Nouvelle commande `bryxfr:avatarresize:optimize` pour les avatars déjà envoyés (calcul du gain, `--apply`).

## 1.0.0

- Avatars envoyés redressés (orientation EXIF), réduits aux dimensions maximales du forum et réécrits dans leur format, sans métadonnées, avec GD.
- Photos plus lourdes que la taille maximale des avatars acceptées à l’envoi (réglable), la taille maximale du forum s’appliquant au fichier réduit.
- Protection du serveur : taille d’image maximale en mégapixels, contrôle de la mémoire, images animées laissées intactes, fichier remplacé seulement après vérification.
- Réglages dans ACP › Paramètres des avatars.
