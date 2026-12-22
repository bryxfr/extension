# Recycle Bin (bryxfr/recyclebin)

Garde un temps les sujets, messages, pièces jointes, messages privés et forums supprimés définitivement, pour qu’un administrateur puisse les restaurer.

## Prérequis

- phpBB 3.3.19 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Le dossier des pièces jointes (`upload_path`) doit être accessible en écriture : les fichiers gardés vont dans `<upload_path>/recyclebin/<élément>/`.

## Installation

1. Copier l’extension dans `ext/bryxfr/recyclebin/`.
2. ACP › Personnalisation › Gérer les extensions : activer **Recycle Bin**.
3. ACP › Extensions › Bryxfr › Corbeille : durée de conservation (1 à 90 jours, 30 par défaut).

## Fonctionnement

- Avant que phpBB ne supprime, les lignes (et celles des tables d’extensions listées par phpBB) et les fichiers joints sont copiés. Un fichier impossible à copier arrête la suppression : rien n’est supprimé, une entrée est écrite dans le journal critique.
- Les forums et catégories supprimés dans l’ACP (avec leur contenu quand il est supprimé aussi) sont gardés comme un seul élément.
- La restauration remet les fichiers en place avant de valider les changements en base ; tout échec annule l’ensemble et l’élément reste restaurable. Les compteurs et l’index de recherche sont recalculés ensuite.
- Une seule action à la fois sur un élément (restauration, effacement, purge automatique). Une action interrompue est reprise par la tâche de purge.
- Une suppression de forum interrompue ne garde que ce qui a vraiment été supprimé.
- La tâche cron de purge efface les éléments plus anciens que la durée de conservation.

## Permissions et confidentialité

- Écran de la corbeille : administrateurs avec `a_board`. Messages privés : fondateurs seulement, sans leur contenu.
- Les membres supprimés ne sont jamais gardés. Quand un compte est supprimé, les messages privés gardés pour ce membre sont effacés.
- Les fichiers gardés ne sont jamais servis en HTTP : `files/.htaccess` de phpBB, plus un `.htaccess` qui refuse tout accès et un `index.htm` vide dans `<upload_path>/recyclebin`.

## Noms

- Tables `phpbb_bryxfr_recyclebin` et `phpbb_bryxfr_recyclebin_rows`, réglages `bryxfr_recyclebin_days` et `bryxfr_recyclebin_purge_last`, pages ACP dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.

## Désactivation et suppression des données

- La désactivation arrête les copies ; les éléments gardés restent jusqu’à la suppression des données.
- La suppression des données retire les tables, les réglages, le module ACP et tous les fichiers et dossiers gardés.

## Limites

- Les très grosses suppressions sont copiées et restaurées par lots de 500 lignes ; sur un hébergement mutualisé, la suppression de dizaines de milliers de messages peut quand même atteindre la limite de temps de PHP, comme la suppression de phpBB elle-même.
- Pas de vérification de version à distance.
