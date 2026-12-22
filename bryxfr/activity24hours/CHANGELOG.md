# Journal des modifications

## 1.0.4

- Extension reprise par Home Panel 1.0.8, avec ses données et ses réglages : elle ne peut plus être activée une fois la reprise faite. Dernière version avant son retrait du dépôt (issue #70).

## 1.0.3

- Visites enregistrées par l’extension (table `bryxfr_a24h_visits`) : les invités sont comptés sur toute la période, et plus seulement tant que phpBB garde leur session. Un invité n’est connu que par une clé anonyme courte tirée de son adresse et de son navigateur avec un sel changé chaque jour ; ni l’adresse ni le navigateur ne sont enregistrés. Une visite est réécrite au plus toutes les 15 minutes ; les appels qui ne sont pas une navigation (scripts, préchargements) sont ignorés.
- Un membre qui navigue en invisible reste compté invisible même après la fin de sa session.
- Record tenu dans un historique (table `bryxfr_a24h_history`) : le plus grand total de chaque heure, par durée de période, gardé six semaines. Revenir à une durée déjà utilisée retrouve son record ; l’ancien record est repris par la migration.
- Tâche planifiée de phpBB `bryxfr.activity24hours.cron.task.refresh` : les chiffres sont recalculés en arrière-plan, l’index les lit dans le cache et ne les calcule lui-même que s’ils manquent.
- Durée entre deux calculs adaptée à la période : 5 minutes pour un jour, plus longue pour une longue période, une heure au plus.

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
