# Journal des modifications

## 1.0.1

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Robots ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v101`.

## 1.0.0

- Fichier `robots.txt` servi par le forum (route `/robots.txt`, texte brut, ETag et réponse 304, mis en cache une heure), activable ou non.
- Règles phpBB : dossiers système, panneaux, rédaction, recherche, liste des membres, « Qui est en ligne » et pièces jointes interdits (avatars autorisés), sous le chemin du forum.
- Robots d’IA du groupe « Robots d’IA » de phpBB (3.3.15 ou supérieur) autorisés ou refusés ; liste de robots indésirables refusés partout, préremplie avec des robots d’outils SEO.
- Refus d’accès (403) facultatif aux robots refusés, jamais aux membres inscrits, `robots.txt` restant lisible.
- Règles personnalisées contrôlées, adresses `Sitemap:` et ajout automatique du plan de l’extension Sitemap quand elle est activée.
- Page ACP avec aperçu du fichier et avertissement pour un forum en sous-dossier ; permission `a_bryxfr_robots`, journal d’administration, suppression complète des données.
