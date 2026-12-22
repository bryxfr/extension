# Journal des modifications

## 1.0.4

- Dernière version : l’extension est reprise par SEO Meta 1.0.3 (issue #65). Désactiver puis réactiver SEO Meta fait la reprise, sans désactiver celle-ci avant.
- Après la reprise, l’extension ne peut plus être activée. « Supprimer les données » garde les données, qui servent à SEO Meta.

## 1.0.3

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.2

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v102`.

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
