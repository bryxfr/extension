# Journal des modifications

## 1.0.1

- Une modification qui ne change que les options de mise en forme du message (BBCode, smileys, liens automatiques) est aussi enregistrée, puisqu’elle change l’affichage.
- Restaurer une version identique à la version actuelle ne crée plus de nouvelle modification.
- Restauration refusée pendant le test des permissions d’un autre membre (« Utiliser ses permissions »).
- L’auteur qui lit l’historique de ses messages y accède aussi pour ses messages en attente d’approbation, quand le forum les lui affiche.
- Le journal de modération nomme bien l’auteur du message restauré (au lieu de « Invité »).
- Page d’historique non indexée et non gardée en cache partagé (`X-Robots-Tag`, `Cache-Control`).
- Sujets : le nombre de versions n’est demandé que pour les messages dont le lecteur peut voir l’historique (aucune requête pour les visiteurs et les robots).
- La tâche planifiée supprime aussi les versions des messages qui n’existent plus (par lots de 500).
- Suivi : issue #55.

## 1.0.0

- Enregistrement de la version remplacée à chaque modification du texte ou du titre d’un message, avec un nombre maximal de versions par message et une durée de conservation.
- Bouton « Historique des modifications » sur les messages et page d’historique avec les différences mot à mot.
- Restauration d’une ancienne version par les modérateurs, avec contrôle des modifications concurrentes.
- Lecture de l’historique de ses propres messages par l’auteur, sur option.
- Effacement des versions avec les messages et les sujets supprimés définitivement ; purge quotidienne des versions trop anciennes.
