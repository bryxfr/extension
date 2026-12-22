# Journal des modifications

## 1.0.3

- Dernière version : l’extension est reprise par SEO Meta 1.0.3 (issue #65). Désactiver puis réactiver SEO Meta fait la reprise, sans désactiver celle-ci avant.
- Après la reprise, l’extension ne peut plus être activée. « Supprimer les données » garde les données, qui servent à SEO Meta.

## 1.0.2

- Fichiers lus à partir du sujet qui les commence, repéré une fois par durée de cache, au lieu de sauter les lignes des fichiers précédents (plus rapide sur un grand forum).
- Index : date de la plus récente entrée de chaque fichier, au lieu d’une date commune.
- En-tête `X-Robots-Tag: noindex` ; réponse 404 jamais gardée en cache.

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- Index `/sitemap.xml` et fichiers `/sitemap-{n}.xml` : accueil, forums et catégories puis sujets approuvés lisibles par un invité, avec la date du dernier message.
- Découpage réglable (100 à 50 000 adresses par fichier), cache réglable, renouvelé dès qu’un changement de permissions, de forums ou de visibilité des sujets touche ce que voit un invité.
- Événement `bryxfr.sitemap.modify_entries`.
