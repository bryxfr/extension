# Journal des modifications

## 1.0.13

Suite des corrections (issue #99).

- **Restauration partielle** : un élément qui contient des messages de plusieurs sujets se restaure même quand l’un de ces sujets n’existe plus. Ce qui n’a plus sa place reste dans la corbeille.
- **Forums** : la copie d’un forum est faite à un instant donné, ce qui permet de le restaurer même si un sujet y était ouvert pendant sa suppression. Il reprend sa place exacte, même quand plusieurs forums ont été supprimés ou sont restaurés ensemble, ou quand un administrateur les déplace au même moment. Un grand forum se restaure avec 128 Mo de mémoire.
- **Messages très longs** : un forum ou des sujets dont les messages sont très longs peuvent de nouveau être supprimés, puis restaurés.
- **Restauration interrompue** : ce qui n’avait pas sa place sur le forum reste dans la corbeille, l’ordre des forums est réparé, et le journal des erreurs le signale.
- **Recherche** : les messages restaurés sont trouvés aussitôt, et une seule fois.
- **Messages** : la marque de rapport disparaît quand le rapport ne peut pas revenir, les réactions des comptes supprimés aussi, et un message modifié par un compte supprimé n’affiche plus d’avertissements.
- **Messages privés** : un message retiré de la boîte d’envoi n’y reste plus pour toujours quand son destinataire a déjà supprimé sa copie.
- Avec une base PostgreSQL, la suppression d’un message ou d’un sujet ne s’arrête plus sur une erreur.
- « Supprimer tous les messages » d’un membre : l’élément porte le nom de ses sujets.
- La date de l’effacement définitif s’affiche dans le format de date de la langue, sans une heure qui n’avait pas de sens.
- Vider le champ de la durée de conservation affiche une erreur, au lieu de la ramener à un jour.
- `README.md` : ce qui n’est pas gardé quand un compte est supprimé avec ses messages ; mots du pack français de phpBB.
- **Administration** : un double-clic sur un bouton n’envoie plus deux fois le même formulaire, et un texte collé à la souris ne fait plus perdre le premier clic sur « Envoyer ». Les pages s’affichent bien dans les langues écrites de droite à gauche.
- **Ligne de commande** : l’activation, la désactivation et la suppression des données vident le cache de phpBB, ce que phpBB ne fait pas. Le forum pouvait afficher une erreur jusque-là.
- Pas de migration. À faire après la mise à jour : vider le cache de phpBB. La migration `v1012_owners` de la version 1.0.12, corrigée ici, demande aussi de désactiver puis d’activer l’extension.

## 1.0.12

Corrections (issue #99).

- **Forums** : un forum ou une catégorie supprimé dans l’administration est maintenant gardé, avec ses sous-forums, son contenu et les avertissements donnés pour ses messages. Cette partie ne fonctionnait pas : un forum supprimé avant cette version n’est pas dans la corbeille. Le contenu effacé quand un forum devient une catégorie ou un lien est gardé aussi.
- **Restauration d’un message** : il revient dans son sujet, même déplacé, fusionné ou masqué depuis, avec ses pièces jointes, et suit les permissions du forum où se trouve le sujet. La page de confirmation indique le sujet et le forum où il ira.
- **Restauration d’un sujet** : refusée avec une explication quand son forum est devenu une catégorie ou un lien. Les marques de rapport et de participation, la liste des modérateurs, les compteurs de messages et de fichiers sont justes ensuite. Une grande restauration n’est plus coupée par la limite de temps du serveur.
- Les réactions de Member Toolkit et les versions de Post Toolkit reviennent avec les messages.
- **Messages privés** : un message retiré de la boîte d’envoi garde son texte ; celui d’un dossier disparu revient dans la boîte de réception ; la copie d’un message envoyé à soi-même aussi. Leurs pièces jointes ne sont visibles que des fondateurs, et sont effacées avec le compte.
- **Pièces jointes** : gardées aussi quand le dossier est en dehors du forum (`../files`) et avec « Supprimer toutes les pièces jointes » d’un membre. La place qu’elles occupent reste juste dans les statistiques.
- Une erreur SQL pendant une restauration annule tout et l’affiche dans la page, au lieu de l’arrêter. Un contenu dont la table a perdu une colonne se restaure.
- Plusieurs sujets supprimés en même temps portent tous leurs titres, une fusion ne laisse plus d’élément vide, et un sujet effacé par le délestage automatique ne porte plus le nom d’un visiteur.
- Pour les autres extensions : événements `bryxfr.recyclebin.post_tables` et `bryxfr.recyclebin.restored`.
- Migration `v1012_owners`, qui complète les pièces jointes privées déjà gardées. À faire après la mise à jour : vider le cache de phpBB, puis désactiver et réactiver l’extension. Rien n’est effacé.

## 1.0.11

- Menu « Bryxfr » de l’administration : Mode nuit (Night Mode) passe avant Publicités (Advertisements), au lieu d’être en dernier (issue #89).
- Migration `v1011_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.10

- Menu « Bryxfr » de l’administration : Outils des membres (Member Toolkit) passe avant Outils des posts (Post Toolkit), et Whois reste à la fin (issue #88).
- Migration `v1010_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range tout le menu.

## 1.0.9

- Catégorie « Bryxfr » de l’administration rangée dans l’ordre choisi par Bryx, au lieu de l’ordre alphabétique (issue #86) : SEO Suite, Menu du site, Panneau d’accueil, Sondages automatiques, Éditeur de thèmes, Remise à zéro du forum, Post Toolkit, Publicités, Corbeille, puis Member Toolkit et Whois. L’ordre ne dépend ni de la langue, ni de l’ordre d’activation.
- Migration `v109_menu`. À faire après la mise à jour si les extensions sont déjà activées : désactiver puis activer une seule extension bryxfr, qui range toute la catégorie.

## 1.0.8

- Textes français et anglais revus : un seul vocabulaire dans toutes les extensions, celui du pack français de phpBB, et des explications plus claires (issue #81).
- Typographie française : espaces insécables devant les signes doubles et à l’intérieur des guillemets.
- Les demandes de confirmation et les messages d’erreur disent clairement ce qui a été fait et ce qui reste dans la corbeille.

## 1.0.7

- Fichiers communs des pages d’administration mis à jour avec les autres extensions (issue #79). Cette page n’a pas d’onglets : rien ne change à l’affichage.

## 1.0.6

- Page de l’ACP à la présentation commune des extensions bryxfr (issue #78). Les réglages ne changent pas.

## 1.0.5

- Le journal d’administration inscrit le nom des pages de l’extension à l’activation et à la suppression des données, au lieu de leur clé de langue (`ACP_BRYXFR_…`). Les entrées déjà écrites ne changent pas (issue #62).

## 1.0.4

- Catégorie « Bryxfr » de l’ACP rangée par ordre alphabétique des noms affichés, dans la langue par défaut du forum (sans tenir compte des majuscules ni des accents). Les pages d’une même extension restent ensemble. Toute la catégorie est triée à chaque installation d’une extension bryxfr : l’ordre ne dépend plus de l’ordre d’installation.
- Migration `v104`.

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
