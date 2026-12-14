# Journal des modifications

## 1.0.4

- Pièces jointes de nouveau affichées : les liens vers `download/file.php` ne sont plus réécrits en `/download`. « download » étant un vrai dossier de phpBB, le serveur web renvoyait /download vers /download/, que l’extension renvoyait vers /download : boucle de redirections, images et fichiers joints jamais chargés.
- Les adresses /download/?id=… déjà données ouvrent toujours la pièce jointe, sans redirection.

## 1.0.3

- Désactivation et suppression des données : les adresses lisibles sont redirigées en 301 vers leur adresse phpBB (/f6-truc vers viewforum.php?f=6&seourls=0), entre les marqueurs `# BEGIN/END bryxfr/seourls readable addresses redirected`.
- Le paramètre `seourls=0` évite une boucle avec les 301 de l’extension gardées en cache par les navigateurs ; extension réactivée, une page qui le porte n’est pas redirigée.
- Les redirections partent du chemin du forum (`script_path`), forum en sous-dossier compris. Le bloc de la 1.0.2 est remplacé.

## 1.0.2

- Désactivation et suppression des données : les règles restent dans le fichier .htaccess du forum, entre les marqueurs `# BEGIN/END bryxfr/seourls readable addresses kept`, pour que les adresses lisibles déjà partagées ou indexées ouvrent toujours leur page (réécriture interne, sans redirection qu’un navigateur aurait pu garder en cache dans l’autre sens). phpBB donne l’adresse classique comme lien canonique. Une nouvelle activation remet le bloc habituel, sans doublon.

## 1.0.1

- Nom affiché de l’extension : « SEO Urls ».
- Désactivation et suppression des données : le fichier .htaccess du forum est rendu sans aucune trace des règles de l’extension (bloc entre marqueurs, marqueur resté seul, lignes de `contrib/htaccess.txt` collées à la main).
- Activation : les règles collées à la main ne sont plus doublées ; dans un fichier .htaccess non modifiable qui les contient déjà, elles sont reconnues et les adresses lisibles sont activées.

## 1.0.0

- Adresses lisibles, mots en anglais : /f3-forum-name, /t12-topic-title, /u5, /g7-group-name, /search, /login, /profile, /post…
- Anciennes adresses et titres faux renvoyés en 301 vers l’adresse attendue ; sitemaps et adresse canonique suivent.
- Aucun fichier du cœur de phpBB modifié.
