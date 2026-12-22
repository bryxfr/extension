# Journal des modifications

## 1.0.2

- L’image de partage s’envoie par fichier, au lieu d’une adresse à saisir, avec aperçu et case de suppression (issue #63).
- Contrôle par les classes d’envoi de phpBB : PNG, JPEG, GIF ou WebP, 2 Mio et 4000 pixels par côté au plus, contenu conforme à l’extension, nom aléatoire.
- L’adresse déjà enregistrée reste utilisée jusqu’à son remplacement. Correction : le signe `&` d’une telle adresse était échappé deux fois dans `og:image`.
- Route `/seometa/image/{fichier}`, dossier `files/bryxfr_seometa/`, migration `v102`.

## 1.0.1

- Pages minces (catégorie, lien, forum sans sujet visible) : `noindex, follow` et pas d’adresse canonique.
- Image de partage d’un sujet : première image `[img]` des messages de la page, sinon l’image réglée ; reprise dans les données structurées.
- `DiscussionForumPosting` : `mainEntityOfPage`, nombre de vues (`ViewAction`) en plus des réponses, et réponses de la page en `Comment` (300 caractères) ; l’auteur n’est plus donné que par son nom (sans lien vers son profil).
- Les adresses des images `[img]` ne vont plus dans les descriptions.
- `og:url` et les données structurées ne sont donnés qu’avec une adresse canonique absolue.

## 1.0.0

- Balise `description` sur l’index, les forums et les sujets (extrait du premier message nettoyé, censuré, coupé sur un mot à 160 caractères).
- Aperçus de partage Open Graph et carte Twitter, avec une image de partage facultative.
- Données structurées schema.org : `WebSite` sur l’index, `DiscussionForumPosting` sur la première page d’un sujet.
- Réglages dans ACP › Paramètres du forum ; événement `bryxfr.seometa.removed_bbcodes` ; aucune requête SQL ajoutée.
