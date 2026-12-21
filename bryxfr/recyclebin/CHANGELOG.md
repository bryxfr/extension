# Journal des modifications

## 1.0.3

- Page de l’ACP rangée dans la catégorie « Bryxfr » de l’onglet Extensions, commune aux extensions bryxfr : la première extension installée la crée, la dernière désinstallée la retire. Lien du menu « Corbeille ».
- Retour arrière : la catégorie propre à l’extension est rétablie.
- Migration `v103`.

## 1.0.2

- Documentation en français : `README.md` et ce journal (issue #17). Aucun changement du code.

## 1.0.1

- L’extension ne peut être activée que sur phpBB 3.3.19 ou supérieur et PHP 7.2 ou supérieur (`is_enableable()` de `ext.php`), comme déclaré dans `composer.json` ; la migration `v100` dépend déjà de phpBB 3.3.19.

## 1.0.0

- Corbeille pour les contenus supprimés définitivement : sujets, messages, pièces jointes retirées seules, messages privés retirés d’un dossier, et forums ou catégories supprimés dans l’ACP. Les lignes des tables d’extensions listées par phpBB (`table_ary`) sont gardées aussi.
- Conservation de 30 jours par défaut (1 à 90 jours, réglable dans l’ACP), puis effacement par une tâche cron horaire.
- Les fichiers joints (et vignettes) sont copiés dans `<upload_path>/recyclebin/<élément>/`, protégés par un `.htaccess` qui refuse tout accès HTTP et un `index.htm` vide. Chaque copie est vérifiée ; un fichier impossible à copier annule la suppression avant que phpBB n’efface quoi que ce soit, avec une entrée dans le journal critique.
- ACP › Extensions › Corbeille : liste des éléments supprimés (les plus récents d’abord, 25 par page), Restaurer et Effacer avec la boîte de confirmation de phpBB, durée de conservation. Les messages privés ne sont listés que pour les fondateurs, sans leur contenu.
- La restauration remet les lignes avec leurs identifiants d’origine dans une transaction, les fichiers avant la validation ; tout échec annule l’ensemble et l’élément reste restaurable. Les auteurs dont le compte n’existe plus sont restaurés comme invités sous leur nom ; les compteurs de forums, sujets, utilisateurs et statistiques et l’index de recherche sont recalculés.
- Une seule action à la fois sur un élément (restauration, effacement, purge) ; une action ou une suppression de forum interrompue est réglée par la tâche de purge au bout d’une heure.
- Les membres supprimés ne sont jamais gardés ; quand un compte est supprimé, les messages privés gardés pour ce membre sont effacés.
- La suppression des données de l’extension retire les tables, les réglages, le module ACP et tous les fichiers et dossiers gardés.
