# Image Hosting (bryxfr/imagehost)

Permet aux membres d’envoyer des images depuis l’éditeur des messages et des messages privés. Les images sont vérifiées, redessinées sans leurs métadonnées et conservées sur le forum, dans des limites par fichier, par membre et pour le forum.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur avec l’extension GD (JPEG, PNG, GIF ; WebP si GD le prend en charge).
- Le dossier `files/` du forum doit être accessible en écriture par PHP.

## Installation

1. Copier l’extension dans `ext/bryxfr/imagehost/`.
2. ACP › Personnaliser › Gestion des extensions : activer **Image Hosting**. Le dossier `files/bryxfr_imagehost/` est créé.
3. ACP › Extensions › Hébergement d’images › Réglages et images.

## Utilisation

- Sous les boutons de l’éditeur des messages et des messages privés : **Envoyer une image** (plusieurs fichiers possibles). Les images peuvent aussi être collées ou glissées dans le message. Le BBCode `[img]…[/img]` de chaque image est inséré à l’endroit du curseur.
- **Mes images** (`/imagehost/mine`) : les images du membre, avec leur BBCode, leurs dimensions, leur poids et un bouton de suppression (avec confirmation). Une image supprimée disparaît des messages qui l’affichent.
- Les images sont publiques pour toute personne qui connaît leur adresse, comme une image dans un message.

## Traitement des images

- Formats acceptés : JPEG, PNG, GIF et WebP, reconnus par leur contenu et non par leur nom. Tout autre fichier est refusé.
- 8000 pixels par côté et 16 mégapixels au plus à la lecture, pour garder la mémoire utilisée sous contrôle.
- Chaque image est redessinée par GD : les métadonnées (EXIF, lieu, appareil, commentaires) et tout contenu caché du fichier d’origine disparaissent. Les photos sont d’abord remises à l’endroit d’après leur orientation EXIF. La transparence des PNG, WebP et GIF est gardée.
- Les images plus grandes que le réglage « Plus grand côté conservé » (2048 pixels par défaut) sont réduites.
- Les GIF animés ne gardent que leur première image.

## Stockage et adresses

- Fichiers dans `files/bryxfr_imagehost/xx/clé.ext` (clé aléatoire de 32 caractères), fermés à l’accès direct comme le reste de `files/`.
- Adresse publique `…/app.php/imagehost/clé.ext`, servie avec le bon type, `X-Content-Type-Options: nosniff`, une politique de sécurité stricte et un cache d’un an. L’adresse passe toujours par `app.php`, quel que soit le réglage de réécriture des adresses.

## Réglages (ACP)

| Réglage | Défaut | Limites |
|---|---|---|
| Autoriser l’envoi d’images | Oui | désactivé, les images déjà envoyées restent visibles |
| Taille maximale d’un fichier envoyé | 2 Mio | 1 à 100 Mio, avertissement si PHP accepte moins |
| Espace par membre | 50 Mio | 1 à 100 000 Mio |
| Espace pour le forum | 1024 Mio | 1 à 1 000 000 Mio |
| Plus grand côté conservé | 2048 px | 0 (taille gardée) ou 320 à 8000 |

Taille par fichier ≤ espace par membre ≤ espace du forum. La même page montre l’espace utilisé et les dernières images, avec leur auteur, pour supprimer celles qui posent problème. Les réglages et les suppressions sont inscrits dans le journal d’administration.

## Permission

- `u_bryxfr_imagehost` (Messages) : peut envoyer des images depuis l’éditeur. Attribuée au groupe Utilisateurs inscrits et aux rôles Fonctionnalités standards et Toutes les fonctionnalités. Un membre peut toujours voir et supprimer ses propres images.

## Membres supprimés

- Suppression avec les messages : les images du membre sont supprimées.
- Suppression en gardant les messages : les images restent, attribuées à l’invité.

## Noms

- Table `phpbb_bryxfr_imagehost`, dossier `files/bryxfr_imagehost/`, réglages `bryxfr_imagehost_enabled`, `bryxfr_imagehost_file_limit`, `bryxfr_imagehost_user_limit`, `bryxfr_imagehost_board_limit` et `bryxfr_imagehost_max_side`, routes `/imagehost/upload`, `/imagehost/mine` et `/imagehost/{clé}.{ext}`, module ACP `ACP_BRYXFR_IMAGEHOST`.

## Désactivation et suppression des données

- Désactivée, l’extension ne sert plus les images : elles n’apparaissent plus dans les messages, mais restent sur le disque. La suppression des données retire la table, les réglages, la permission, le module et **toutes les images** du dossier `files/bryxfr_imagehost/`.
