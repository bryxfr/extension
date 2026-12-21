# Journal des modifications

## 1.0.2

- Nouvelle présentation du bloc, sur le modèle demandé (issue #29) : total des utilisateurs en ligne sur la période détaillé en membres enregistrés, membres invisibles, robots et invités ; nouveaux membres, messages et sujets ; record avec sa date ; liste des utilisateurs connectés colorés selon leur groupe, membres puis robots.
- Les robots sont comptés et listés, et entrent dans le record.
- La comparaison avec la période précédente est retirée : le calcul correspondant n’est plus fait.

## 1.0.1

- La suppression des données vide aussi le cache du forum, où l’extension gardait des données (issue #22).

## 1.0.0

- Bloc d’activité sous les statistiques de l’index : membres actifs sur la période (couleurs de groupe, membres invisibles réservés à ceux qui peuvent les voir), invités, nouveaux messages, sujets et membres avec la période précédente, record d’utilisateurs actifs.
- Période réglable en heures, jours ou semaines (31 jours au plus), 24 heures par défaut.
- Permission `u_bryxfr_activity24hours_view`, accordée aux membres inscrits.
- Cache de cinq minutes, comptage par repères d’identifiants, index sur la dernière visite des membres.
