# Journal des modifications

## 1.0.6

- Extension reprise par BBCode Box 1.1.7, avec ses données et ses réglages : elle ne peut plus être activée une fois la reprise faite. Dernière version avant son retrait du dépôt.

## 1.0.5

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.4

- Images WebP fixes acceptées aussi sous PHP 7.2 : elles étaient refusées comme illisibles, car GD ne les reconnaît par leur contenu qu’à partir de PHP 7.3 (issue #61).

## 1.0.3

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v103`.

## 1.0.2

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Hébergement d’images ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v102`.

## 1.0.1

- Images fixes converties en WebP (qualité 82), réglable dans l’ACP ; format d’origine gardé si GD ne sait pas écrire le WebP.
- Profil de couleurs ICC des JPEG, PNG et WebP conservé dans l’image enregistrée.
- GIF et WebP animés gardés avec toutes leurs images et leur boucle, nettoyés de leurs commentaires et métadonnées.
- Limite de 100 images par membre sur 24 heures (réglable) et de 20 essais en 10 minutes.
- Panneau « Mes images » dans l’éditeur : espace utilisé, vignettes, insertion en un clic, suppression en deux clics, pages suivantes.
- ACP : réglages WebP et limite quotidienne, liste filtrée par membre, suppression d’une image à partir de son adresse.
- Les essais d’envoi gardés en cache sont effacés avec les données de l’extension.
- Migration `v101`.

## 1.0.0

- Envoi d’images depuis l’éditeur des messages et des messages privés, par bouton, collage ou glisser-déposer, avec insertion du BBCode `[img]`.
- Images JPEG, PNG, GIF et WebP reconnues par leur contenu, redessinées sans métadonnées, remises à l’endroit et réduites au-delà d’un plus grand côté réglable.
- Limites par fichier, par membre et pour le forum.
- Page « Mes images » avec BBCode et suppression ; images servies par `app.php` avec des en-têtes de sécurité et de cache.
- Page ACP : réglages, espace utilisé, dernières images et suppression, journal d’administration.
- Permission `u_bryxfr_imagehost` ; images des membres supprimés retirées ou attribuées à l’invité.
