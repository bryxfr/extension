# Journal des modifications

## 1.0.2

- Avatar Resize reprend l’extension Member Avatar (1.0.1) : petit avatar rond devant chaque nom dans la liste des membres et sur la page de l’équipe (issue #69). L’affichage et les classes CSS ne changent pas.
- Un interrupteur pour chaque fonction dans ACP › Paramètres des avatars : « Redimensionner les avatars envoyés » (activé) et « Afficher les avatars devant les noms ».
- Migration `v102` : les vignettes ne sont actives ensuite que si Member Avatar l’était, puis Member Avatar est retirée de la liste des extensions de phpBB.
- L’extension GD de PHP n’est plus exigée pour l’activation : sans elle, seul le redimensionnement est arrêté, et l’ACP le signale.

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
