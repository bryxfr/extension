# Automatic Polls (bryxfr/autopolls)

Sondage pré-rempli pour chaque nouveau sujet des forums choisis.

## Prérequis

- phpBB 3.3.0 ou supérieur (3.3.x), PHP 7.2 ou supérieur. Vérifiée sur phpBB 3.3.20 avec PHP 8.1 (version par défaut chez o2switch).

## Installation

1. Copier l’extension dans `ext/bryxfr/autopolls/`.
2. ACP › Personnalisation › Gérer les extensions : activer **Automatic Polls**.
3. ACP › Extensions › Bryxfr › Sondages automatiques : choisir les forums, les options du sondage (une par ligne) et, si besoin, d’autres options pour un forum.

## Fonctionnement

- Chaque nouveau sujet d’un forum choisi reçoit le sondage ; le titre du sujet devient la question du sondage, coupée aux limites de phpBB (100 caractères, 255 octets).
- L’ACP contrôle le modèle commun et le modèle de chaque forum avec les règles de sondage de phpBB (`parse_poll`) : nombre de choix (`max_poll_options`), votes par membre, longueur. Un modèle que phpBB refuserait ne peut pas être enregistré.
- Si phpBB refuse malgré tout le sondage d’un nouveau sujet (par exemple après une baisse du nombre maximal d’options de sondage du forum sous la liste enregistrée), le sujet n’est pas publié : l’auteur voit un message explicite et une entrée est écrite dans le journal d’administration, une par forum et par heure au plus.

### Bon à savoir

- **Tout le monde reçoit le sondage.** Le sondage est un réglage du forum : un membre dont la permission « Peut créer des sondages » est réglée sur Jamais dans le forum, et un invité, le reçoivent quand même. `f_poll` ne concerne que les sondages manuels.
- **Personne ne peut modifier ni supprimer un sondage dans un forum choisi, modérateurs compris.** Les champs de sondage du formulaire de rédaction y sont retirés. Cela vaut aussi pour les sondages créés à la main avant que le forum soit choisi ; ils reviennent aux règles de phpBB quand le forum est retiré de la sélection.
- **La question ne suit pas le titre du sujet.** Modifier plus tard le titre du sujet garde la question du sondage telle qu’elle était à la publication, ainsi que les votes.

## Permissions

- Réglages : administrateurs avec `a_board`.
- Le vote (`f_vote`), le changement de vote (`f_votechg` et l’option du modèle) et la modération du sujet restent ceux de phpBB.

## Désactivation et suppression des données

- La désactivation arrête les sondages des nouveaux sujets ; les sondages existants restent.
- La suppression des données retire les réglages (`bryxfr_autopolls_*`) et le module ACP. Les sondages déjà publiés restent.

## Notes

- La version 1.0.10 a renommé les réglages `hs_feature_autopolls_*` en `bryxfr_autopolls_*` ; la mise à jour garde les valeurs enregistrées.
- Pas de vérification de version à distance.
