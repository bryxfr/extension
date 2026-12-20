# Journal des modifications

## 1.0.17

- Préfixe du vendor `bryxfr` sur tous les noms (plus aucun `hs`) : tables `bryxfr_recyclebin` et `bryxfr_recyclebin_rows`, réglages `bryxfr_recyclebin_days` et `bryxfr_recyclebin_purge_last`, module de l'ACP `ACP_BRYXFR_RECYCLEBIN`, clés de langue `ACP_BRYXFR_RECYCLEBIN_*`, `BRYXFR_RECYCLEBIN_*` et `LOG_BRYXFR_RECYCLEBIN_*`, clé de formulaire `bryxfr_recyclebin`, template `acp_bryxfr_recyclebin.html`.
- Migration `v103` : tables renommées sans perte du contenu, valeurs des anciens réglages `hs_recyclebin_*` reprises puis ces réglages retirés, module de l'ACP renommé. Le retour arrière remet les anciens noms avant que `v100` ne retire tout.
- Classes CSS `hs-*` de la plateforme remplacées par des classes `bryxfr-recyclebin-*` déclarées dans `adm/style/bryxfr_recyclebin.css` : l'écran de l'ACP ne dépend plus de la feuille de style de l'hébergement.
- Les anciennes clés `ACP_RECYCLEBIN` et `LOG_RECYCLEBIN_*` restent traduites pour les entrées déjà inscrites au journal.

## 1.0.16

- Documentation : `README.md` (prérequis, installation, fonctionnement, permissions, désactivation et suppression des données, limites). Les aides communes (trait du module ACP, en-tête ACP) restent copiées dans chaque extension, volontairement, pour qu'aucune extension bryxfr ne dépende d'une autre.

## 1.0.15

- Coût de la restauration : lignes déjà présentes, groupes existants, messages privés et pièces jointes contrôlés par une requête par lot de 500 lignes, et non une requête par ligne (1 204 messages restaurés en 12 requêtes sur phpBB 3.3.20).

## 1.0.14

- Coût de la sauvegarde : les lignes des tables à clé numérique simple (forums, sujets, messages, rapports, messages privés) sont copiées par lots lus à partir de la dernière clé, sans `OFFSET`.

## 1.0.13

- Fichiers gardés : le dossier `<upload_path>/recyclebin` reçoit un `.htaccess` qui refuse tout accès HTTP et un `index.htm` vide, en plus de la protection du dossier des pièces jointes de phpBB (migration `v102` ; les deux fichiers sont retirés à la suppression des données).

## 1.0.12

- Confidentialité : à la suppression d'un compte, les messages privés gardés pour ce membre (éléments `pm` dont il est le propriétaire) sont effacés avec leurs fichiers, comme phpBB efface ses dossiers.

## 1.0.11

- Suppression de forum interrompue : un élément en attente dont les forums ou sujets ne sont que partiellement supprimés ne garde que ce qui l'a vraiment été. Forums, sujets et messages encore présents (avec leurs permissions, abonnements, sondages, rapports, pièces jointes et fichiers gardés) sont retirés de l'élément ; sa restauration ne heurte plus des lignes existantes.

## 1.0.10

- Contrôle de version de composer.json vers l’ancien serveur www.phpbbhost.com (arrêté) retiré, en attendant un point d’accès bryx.fr validé.

## 1.0.9

- Migration `v101` : crée la table `recyclebin_rows` si une installation 1.0.0 interrompue l’a laissée absente, sans réécrire `v100`. La suppression des données efface aussi les fichiers gardés (plus de dossiers orphelins dans `<upload_path>/recyclebin`).

## 1.0.8

- Effacement d’un élément : lignes, puis fichiers, puis l’élément lui-même ; un fichier gardé impossible à effacer est signalé (message et journal critique) au lieu d’être ignoré.

## 1.0.7

- Données archivées : une ligne JSON illisible n’est plus ignorée en silence et n’interrompt plus la lecture des lots suivants ; la restauration est refusée avec un message explicite.

## 1.0.6

- Actions concurrentes : restauration, effacement manuel et purge prennent l’élément en charge de façon atomique (état 2, date `item_lock`) ; une seconde action sur le même élément est refusée. Une action interrompue depuis plus d’une heure est reprise par la purge (élément déjà restauré effacé, sinon rendu restaurable).

## 1.0.5

- Restauration fiable : les fichiers des pièces jointes sont remis avant la validation de la transaction ; un fichier non remis annule tout (base et fichiers) et l’élément reste restaurable. Échec du recalcul des compteurs et lignes de tables d’extensions non remises signalés (message et journal critique) au lieu d’un succès complet.

## 1.0.4

- Sauvegarde des pièces jointes vérifiée (présence et taille de chaque copie, fichier et miniature). Si un fichier présent sur le forum ne peut pas être copié, la suppression est annulée avant tout effacement (transaction de phpBB annulée, forum de l’ACP non supprimé), l’échec est journalisé et signalé.

## 1.0.3

- Restauration : nombres de sujets et de messages des forums recalculés (`sync()` avec `$sync_extra`), l’index et la liste des forums affichent de nouveau les bons totaux.

## 1.0.2

- ACP : page au design des autres extensions bryxfr : légendes avec icône, liste dans le cadre de tableau commun, actions Restaurer et Effacer en icônes (titre et nom accessible), bouton d’envoi avec icône.

## 1.0.1

- Restauration : un échec, validation comprise, affiche une erreur ; rien n’est écrit et l’élément reste dans la corbeille (ni fichiers remis, ni recalcul, ni journal).
- Tables des autres extensions écrites après la validation, au mieux : table ou colonne absente et ligne déjà présente écartées sans annuler la restauration.
- Copie par lots triés sur la clé de chaque table : aucune ligne perdue ni en double.
- Commentaires : écran rangé dans Extensions › Fonctionnalités › Corbeille.

## 1.0.0

- Corbeille : sujets, messages, pièces jointes, messages privés et forums supprimés définitivement sont gardés 30 jours (durée réglable).
- Restauration depuis l’ACP. Les membres supprimés n’y passent jamais.
