# Recycle Bin (bryxfr/recyclebin)

Garde un temps les sujets, messages, pièces jointes, messages privés et forums supprimés définitivement, pour qu’un administrateur puisse les restaurer.

## Prérequis

- phpBB 3.3.19 ou supérieur (3.3.x), PHP 7.2 ou supérieur.
- Le dossier des pièces jointes (`upload_path`) doit être accessible en écriture : les fichiers gardés vont dans `<upload_path>/recyclebin/<élément>/`. Il peut être en dehors du dossier du forum (`../files`).

## Installation

1. Copier l’extension dans `ext/bryxfr/recyclebin/`.
2. Dans le panneau de contrôle d’administration, Personnalisation › Gérer les extensions : activer **Recycle Bin**.
3. Extensions › Bryxfr › Corbeille : durée de conservation (1 à 90 jours, 30 par défaut).

## Ce qui est gardé

- Tout ce qui est supprimé définitivement par un membre, un modérateur, un administrateur ou le délestage automatique de phpBB. Dans ce dernier cas, l’élément ne porte le nom de personne.
- Avant que phpBB ne supprime, les lignes (avec celles des tables des autres extensions) et les fichiers joints sont copiés. Un fichier impossible à copier arrête la suppression : rien n’est supprimé, une entrée est écrite dans le journal critique.
- Un forum ou une catégorie supprimé dans l’administration est gardé comme un seul élément, avec ses sous-forums et son contenu quand ils sont supprimés aussi. Il en va de même du contenu effacé quand un forum devient une catégorie ou un lien, et des sous-forums effacés quand une catégorie devient un lien.
- Plusieurs sujets supprimés en même temps forment un seul élément, qui porte leurs titres.
- Une suppression de forum interrompue ne garde que ce qui a vraiment été supprimé.
- Un sujet vidé par une fusion ou par le déplacement de ses messages ne va pas dans la corbeille : ses messages existent toujours.
- Un compte supprimé n’est pas gardé, ni les messages supprimés avec lui. Pour pouvoir les restaurer, supprimez d’abord les messages du membre (« Supprimer tous les messages »), puis son compte.
- Une tâche planifiée efface les éléments plus anciens que la durée de conservation.

## Restauration

- Les fichiers sont remis en place avant de valider les changements en base ; tout échec annule l’ensemble et l’élément reste restaurable. Les compteurs, l’index de recherche et les marques des sujets sont recalculés ensuite.
- Un message revient dans son sujet, même déplacé entre-temps. Si ce sujet a été fusionné avec un autre, la page de confirmation indique le sujet et le forum où ira le message. Si le sujet a été supprimé de façon réversible, le message revient caché avec lui. Une pièce jointe suit son message.
- Un forum revient à la place qu’il avait parmi ses voisins, même quand plusieurs ont été supprimés. Si son forum parent n’existe plus, ou est devenu un lien, il revient à la racine du forum. Un sujet ne peut pas revenir dans un forum devenu une catégorie ou un lien : un message l’explique.
- Quand un élément réunit les messages ou les pièces jointes de plusieurs sujets, ce qui n’a plus sa place (sujet, message ou forum supprimé) reste dans la corbeille, et le reste revient. Restaurez d’abord ce qui manque pour retrouver la suite.
- Un message privé dont le dossier n’existe plus revient dans la boîte de réception. Un message retiré de la boîte d’envoi avant sa lecture revient avec son texte, pour son destinataire aussi.
- Un auteur dont le compte n’existe plus devient un invité du même nom. Les votes, les favoris, les abonnements, les réactions et les permissions des membres et des groupes disparus ne sont pas remis.
- Une seule action à la fois sur un élément (restauration, effacement, purge automatique). Une action interrompue est reprise par la tâche de purge. Si une restauration s’est arrêtée après le retour du contenu, le journal des erreurs le signale : utilisez alors « Resynchroniser les statistiques » sur l’accueil de l’administration, puis reconstruisez l’index de recherche.

## Permissions et confidentialité

- Écran de la corbeille : administrateurs avec `a_board`. Messages privés et pièces jointes retirées d’un message privé : fondateurs seulement, sans leur contenu ni le nom des fichiers.
- Quand un compte est supprimé, les messages privés gardés pour ce membre et leurs pièces jointes sont effacés.
- Les fichiers gardés ne sont jamais servis en HTTP : `files/.htaccess` de phpBB, plus un `.htaccess` qui refuse tout accès et un `index.htm` vide dans `<upload_path>/recyclebin`.

## Noms

- Tables `phpbb_bryxfr_recyclebin` et `phpbb_bryxfr_recyclebin_rows`, paramètres `bryxfr_recyclebin_days` et `bryxfr_recyclebin_purge_last`, pages d’administration dans la catégorie `ACP_CAT_BRYXFR`, commune aux extensions bryxfr.

## Pour les autres extensions

- phpBB donne lui-même, dans son événement `core.delete_posts_in_transaction_before`, les tables des extensions à garder avec un message ou un sujet.
- `bryxfr.recyclebin.post_tables` : une extension ajoute à `table_ary` le nom complet de ses tables qui ont une colonne `post_id`, pour qu’elles soient gardées avec les messages d’un forum supprimé, que phpBB ne signale pas.
- `bryxfr.recyclebin.restored` : après une restauration et le recalcul des compteurs, `topic_ids` donne les sujets concernés.

## Désactivation et suppression des données

- La désactivation arrête les copies ; les éléments gardés restent jusqu’à la suppression des données.
- La suppression des données retire les tables, les paramètres, le module d’administration et tous les fichiers et dossiers gardés.

## Limites

- Les liens laissés par phpBB à la place d’un sujet déplacé ne sont pas gardés.
- Un message envoyé pendant la suppression même de son forum disparaît avec lui.
- Avec un forum supprimé, le journal de modération de ce forum et les restrictions de ses groupes d’extensions de fichiers ne sont pas gardés.
- Un forum supprimé avant la version 1.0.12 n’a pas été gardé : cette partie ne fonctionnait pas.
- Les très grosses suppressions sont copiées et restaurées par lots, d’au plus 500 lignes ; sur un hébergement mutualisé, la suppression de dizaines de milliers de messages peut quand même atteindre la limite de temps de PHP, comme la suppression de phpBB elle-même.
- Pas de vérification de version à distance.
