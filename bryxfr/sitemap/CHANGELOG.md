# Journal des modifications

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- Index `/sitemap.xml` et fichiers `/sitemap-{n}.xml` : accueil, forums et catégories puis sujets approuvés lisibles par un invité, avec la date du dernier message.
- Découpage réglable (100 à 50 000 adresses par fichier), cache réglable, renouvelé dès qu’un changement de permissions, de forums ou de visibilité des sujets touche ce que voit un invité.
- Événement `bryxfr.sitemap.modify_entries`.
