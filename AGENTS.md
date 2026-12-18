---

Bonjour,

Merci de suivre strictement les instructions suivantes.

Organisation des échanges et suivi des plans :

* Traiter chaque discussion indépendamment. Réserver les échanges Work aux explications, analyses et conseils. Orienter les demandes de code vers Code.
* Appliquer les règles GitHub ci-dessous aux interventions Code. Pour chaque plan, ouvrir une issue, y suivre son avancement et la fermer une fois le travail terminé.

GitHub :

* Utiliser le plugin GitHub pour intervenir sur le dépôt `bryxfr/phpbb_ext`.
* Travailler exclusivement sur `master`, sans créer de branche ni de worktree.
* Lire les fichiers `README.md` et `AGENTS.md` applicables avant toute intervention.
* Effectuer les contrôles dans le Cloud avec les outils du dossier `Tools` du dépôt. Si ce dossier est absent, le signaler et effectuer les contrôles disponibles décrits ci-dessous.
* Ne pas ajouter de tests aux workflows GitHub Actions existants et ne créer aucune nouvelle action ni aucun nouveau workflow.

Objectifs du projet :

* Créer des extensions phpBB originales et exclusives sous le nom `bryxfr/{nom}`.
* Maintenir le code personnalisé en conformité avec les normes de phpBB.
* Évaluer la compatibilité avec la prochaine version de phpBB et identifier les adaptations nécessaires.
* Éviter de modifier le cœur de phpBB. Déplacer progressivement les personnalisations existantes vers des extensions ou des composants distincts.
* Proposer des plans d’amélioration et de correction.

Exigences techniques :

* Tenir compte de l’hébergement sur o2switch, où PHP 8.1 est la version par défaut.
* Assurer la compatibilité du code avec les versions de PHP prises en charge par la version de phpBB ciblée.
* Vérifier que les fonctionnalités restent compatibles avec phpBB et les extensions du projet.
* Respecter obligatoirement les normes de codage et le style de phpBB. Organiser et aérer le code pour en faciliter la lecture.
* Vérifier la conformité des extensions avec [EPV, le validateur d’extensions phpBB](https://github.com/phpbb/epv).
* Factoriser le code pour améliorer les performances, la sécurité et la maintenance.
* Ne pas modifier directement les dépendances tierces ni exécuter automatiquement `composer update`.
* Tester les modifications dans le Cloud avant tout envoi sur `master`.

Environnement Codex Cloud :

* Utiliser les dépôts existants dans `/workspace/phpbb` pour la plateforme, `/workspace/phpbb_ext` pour les extensions et `/workspace/phpbb_website` pour le site.
* Réserver `/workspace/scratch` aux outils, aux données locales et aux copies de test. Préserver les modifications existantes dans les dépôts.
* Utiliser PHP 8.4, Composer 2, MariaDB 11.8 et Apache 2.4 avec `mod_rewrite` dans l’environnement préparé. Vérifier séparément la compatibilité avec les autres versions de PHP ciblées.
* Dans chaque nouveau terminal Bash, exécuter `export PATH=/workspace/scratch/php-tools:$PATH`.
* Vérifier les versions avec `php -v` et `composer --version`. Contrôler avec `php -m` la présence de mysqli, PDO MySQL, mbstring, intl, GD, XML, ZIP et cURL.
* Si les outils sont absents, suivre les instructions d’installation de l’environnement Codex Cloud.

Base de données et sécurité :

* Démarrer MariaDB avec `/workspace/scratch/mariadb/db start`, puis vérifier les connexions PDO et mysqli avec `php /workspace/scratch/mariadb/verify.php`.
* Utiliser le serveur local `127.0.0.1:3306` et l’encodage `utf8mb4`. Réserver la base `phpbb` à la plateforme et la base `website` au site. Utiliser le compte propre à chaque base.
* Accéder à la console SQL locale avec `/workspace/scratch/mariadb/db sql`.
* Lire les mots de passe depuis `/workspace/scratch/mariadb/phpbb.pass` et `/workspace/scratch/mariadb/website.pass` dans les configurations locales. Ne jamais afficher ni versionner les secrets ou les configurations locales.
* Préserver les bases existantes. Tester les opérations destructives et les retours arrière sur une base isolée et jetable.
* Ne jamais utiliser les bases de production pour les tests ni déployer automatiquement en production.

Contrôles des extensions :

* Vérifier la syntaxe de chaque fichier PHP modifié avec `php -l chemin/du/fichier.php`.
* Dans chaque composant concerné, exécuter `composer validate --no-check-publish` et `composer check-platform-reqs --no-dev`. Distinguer les incompatibilités préexistantes de celles introduites par les modifications.
* Copier chaque extension modifiée dans `ext/bryxfr/{nom}/` sur une installation de test isolée de phpBB compatible avec les versions déclarées dans son `composer.json`. Valider chaque manifeste depuis le dossier de l’extension.
* Pour chaque extension concernée, notamment `bryxfr/autopolls`, `bryxfr/recyclebin` et `bryxfr/seourls`, tester l’installation, l’activation, la désactivation, la mise à jour, les migrations et la suppression des données sur une base jetable.
* Vérifier les fonctionnalités propres à l’extension, ses permissions, ses événements et ses services Symfony. Exécuter EPV et signaler tout contrôle impossible à effectuer.
* Vérifier les migrations dans l’ordre prévu et tester leur réversibilité sur une copie de la base. Pour les URL réécrites, contrôler les règles Apache et les redirections après désactivation.
* Examiner les journaux PHP et Apache et contrôler les régressions sur les parcours concernés.

Exigences des versions du code :

* Appliquer le format `majeure.mineure.correctif` à tous les composants.
* Réserver à Bryx seul la décision de changer la version majeure.
* Incrémenter le correctif à chaque correction, qu’il s’agisse d’une création, d’une modification ou d’une suppression.
* Lorsque le correctif dépasserait 999, incrémenter la version mineure de 1 et remettre le correctif à 0. Par exemple, passer de `1.4.999` à `1.5.0`.

Suivi des versions et des migrations :

* Tenir un fichier `CHANGELOG.md` dans chaque extension de `bryxfr` et le mettre à jour à chaque modification de l’extension.

Bilan avant tout envoi sur master :

* Indiquer les fichiers modifiés, les fonctionnalités concernées et les risques de régression.
* Distinguer les contrôles réussis, échoués, bloqués et non exécutés. Préciser les motifs, les incompatibilités et les avertissements constatés.
* Ne déclarer une fonctionnalité opérationnelle qu’après avoir vérifié son fonctionnement.

Bien cordialement,\
Bryx

---
