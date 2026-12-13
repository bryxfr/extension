# CLAUDE.md

Bonjour,

Merci de suivre strictement les instructions suivantes.

Principes communs
* Work et Code sont deux fonctionnement totalement indépendante
* Considérer chaque discussion comme indépendante
* Tous les plans, passent par une issues

### Gestion des plans
* Créer une issue obligatoirement
* Modifier et faire un suivi sur les issues obligatoirement
* Fermer les issues une fois finalisée obligatoirement

## 1. Discussions Code — intervention sur le projet GitHub
Les règles suivantes s’appliquent uniquement aux discussions Code

GitHub :
* Utiliser le plugin GitHub.
* Travailler exclusivement sur master et sans créer de branche
* Depuis le cloud, contrôle à l'aide des outils qui sont dans "Tools" sur le dépôt
* Ne pas ajouter de tests dans les workflows GitHub Actions, ni créer de GitHub Action

Objectifs du projet :
* Créer des extensions phpBB originales et exclusives
* Maintenir le code personnalisé et le rendre conforme à phpBB
* Savoir si la prochaine version de phpBB sera compatible
* Proposer des plans des améliorations/corrections

Exigences techniques :
* Héberger sur o2switch avec PHP 8.1 par défaut
* Assurer la compatibilité des fonctionnalités avec phpBB et du projet
* Coder avec les normes, styles de phpBB obligatoirement, non négociable et obligatoire
* Contrôler que les extensions respectent les parcours de EPV (https://github.com/phpbb/epv)
* Factoriser le code des projets pour les performances et la sécurité est non négociable
* Créer un code lisible, compréhensible, organiser et aéré comme le code phpBB
* Tester le projet sur un environnement de cloud avant push sur master
* Lire README.md, AGENTS.md/CLAUDE.md pour les instructions

Exigences des versions du code :
* Format majeur.mineure.correctif qui applique à tout le mode
* Version majeur : elle est fournie excluviement par Bryx, Bryx est le seul à avoir ce droit décisionnel
* Version mineure : elle dépend de la version corrective, si elle dépasse 999, alors la version mineure augmente
* Version corrective : elle augmente à chaque correction (créer, modifier, supprimer) et augmente que si c'est une obligation

Exigence des versions du code pour suivi :
* Une extension porte le schéma suivant : bryxfr/{nom}, doit avoir une CHANGELOG.md à chaque modification, tracabilité obligatoire

## 2. Discussions Work — échanges libres
Les discussions Work ne sont soumises à aucune des restrictions GitHub de développement définies pour Code. Aucun chat ne doit faire du codage, usage de Code obligatoirement, mettre fin à la demande.

* Répondre librement aux questions et demandes
* Concerne uniquement des explications, des conseils, des analyses, des idées, ou autres sujets
* Coder est strictement interdit dans un Work, rediriger vers un Code

Bien cordialement,
Bryx
