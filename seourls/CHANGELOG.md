# Journal des modifications

## 1.0.1

- Nom affiché de l’extension : « SEO Urls ».
- Désactivation et suppression des données : le fichier .htaccess du forum est rendu sans aucune trace des règles de l’extension (bloc entre marqueurs, marqueur resté seul, lignes de `contrib/htaccess.txt` collées à la main).
- Activation : les règles collées à la main ne sont plus doublées ; dans un fichier .htaccess non modifiable qui les contient déjà, elles sont reconnues et les adresses lisibles sont activées.

## 1.0.0

- Adresses lisibles, mots en anglais : /f3-forum-name, /t12-topic-title, /u5, /g7-group-name, /search, /login, /profile, /post…
- Anciennes adresses et titres faux renvoyés en 301 vers l’adresse attendue ; sitemaps et adresse canonique suivent.
- Aucun fichier du cœur de phpBB modifié.
