# Règles de travail du dépôt `bryxfr/extension`

Ces règles s’appliquent à tout agent ou toute personne qui modifie ce dépôt.

## Organisation et suivi

* Traiter chaque discussion indépendamment. Réserver les discussions Chat aux
  explications, analyses et conseils ; orienter les demandes de code vers
  Code.
* Appliquer les règles GitHub ci-dessous à chaque intervention Code. Pour
  chaque plan, ouvrir une issue, y suivre l’avancement et la fermer une fois
  le travail terminé.

## GitHub

* Utiliser le plugin GitHub pour intervenir sur le dépôt `bryxfr/extension`.
* Travailler uniquement sur `master`, sans créer de branche ni de worktree.
* Lire les fichiers `README.md` et `AGENTS.md` applicables avant tout
  changement.
* Faire les contrôles dans le cloud avec les outils du dossier `tools` du
  dépôt (`php tools/check.php`, voir `README.md`), puis les autres contrôles
  décrits ci-dessous.
* Ne pas ajouter de tests aux workflows GitHub Actions existants et ne créer
  aucune nouvelle action ni aucun nouveau workflow.
  Seule exception, accordée par Bryx le 21/12/2026 : le workflow
  `.github/workflows/deploy-ftp.yml`, qui envoie uniquement le dossier
  `bryxfr/` en FTP (issue #25). Il ne contient aucun test.

## Objectifs du projet

* Créer des extensions phpBB originales et exclusives nommées
  `bryxfr/{nom}`.
* Garder le code personnalisé conforme aux normes de phpBB.
* Évaluer la compatibilité avec la prochaine version de phpBB et identifier
  les adaptations nécessaires.
* Éviter de modifier le cœur de phpBB. Déplacer les personnalisations
  existantes vers des extensions ou des composants distincts.
* Proposer des plans d’amélioration et de correction.

## Exigences techniques

* Tenir compte de l’hébergement chez o2switch, où PHP 8.1 est la version par
  défaut.
* Garder le code compatible avec les versions de PHP prises en charge par la
  version de phpBB ciblée.
* Vérifier que les fonctionnalités restent compatibles avec phpBB et avec les
  autres extensions du projet.
* Respecter les normes de codage et le style de phpBB, qui sont obligatoires.
  Organiser et aérer le code pour qu’il soit facile à lire.
* Vérifier que les extensions passent [EPV, le validateur d’extensions de
  phpBB](https://github.com/phpbb/epv).
* Factoriser le code pour améliorer les performances, la sécurité et la
  maintenance.
* Ne jamais modifier directement les dépendances tierces et ne jamais lancer
  `composer update` automatiquement.
* Tester les changements dans le cloud avant tout envoi sur `master`.
* Écrire le code, commentaires compris, en anglais. Tout le reste du dépôt
  (README, CHANGELOG, CLAUDE.md, issues) est en français (décision de Bryx du
  21/12/2026). Chaque extension fournit les packs de langue `en` et `fr`.

## Textes et traductions

* Reprendre les mots du pack français de phpBB : « paramètres » (et non
  réglages), « pièce jointe », « importer » un fichier, « accueil du forum »
  (et non index), « modérateurs généraux », « panneau de contrôle
  d’administration » (et non ACP), « vider le cache », « notification » (un
  « avertissement » est une sanction).
* Une même fonction porte le même nom dans le menu, l’onglet, la permission et
  le journal d’administration.
* Noms des extensions dans l’administration en français (décision de Bryx du
  22/12/2026) : Corbeille, Éditeur de thèmes du forum, Menu du forum, Mode nuit,
  Outils des membres (Member Toolkit), Outils des posts (Post Toolkit), Panneau
  d’accueil, Publicités, Remise à zéro du forum et Sondages automatiques. SEO
  Suite et Whois gardent leur nom. En anglais, rien ne change.
* Consignes au « vous » et à l’impératif, boutons et libellés à l’infinitif,
  confirmations sous la forme « Voulez-vous vraiment … ? », entrées du journal
  sous forme de noms (« Modification des paramètres de … »).
* Écrire « Si cette option est désactivée, … », « au maximum », « Indiquez 0
  pour … » et « conserver » des données. Chemins avec « › ».
* Pour l’enregistrement des paramètres, utiliser le message `CONFIG_UPDATED` de
  phpBB.
* Typographie de phpBB : espace fine insécable (U+202F) devant « ; ? ! % » et à
  l’intérieur des guillemets, espace insécable (U+00A0) devant « : »,
  apostrophe « ’ ». `php tools/check.php` signale les oublis.
* Ne jamais écrire de texte affiché en dur dans un template, un script ou du
  PHP. Ne pas modifier les textes déjà enregistrés en base.

## Environnement de test

* L’environnement de test Docker du dépôt (phpBB 3.3 sous PHP 8.1, MariaDB,
  phpMyAdmin, Mailpit) est décrit dans `README.md`. Il monte en direct le
  dossier `bryxfr/` comme `ext/bryxfr/` dans phpBB.
* Là où Docker n’est pas disponible, installer PHP, Composer et phpBB dans un
  dossier de travail hors du dépôt, et vérifier séparément les autres versions
  de PHP ciblées. Dans une session cloud où le démon Docker ne tourne pas, il
  peut être démarré avec `dockerd`.
* Vérifier les modules PHP chargés avec `php -m` : mysqli, PDO MySQL,
  mbstring, intl, GD, XML, ZIP et cURL.

## Base de données et sécurité

* Utiliser `utf8mb4`. N’utiliser que des bases de test jetables.
* Ne jamais afficher ni versionner de secrets ou de configurations locales
  (`.env`, `config.php`, mots de passe).
* Préserver les bases existantes. Tester les opérations destructives et les
  retours arrière sur une base isolée et jetable.
* Ne jamais utiliser de base de production pour les tests et ne jamais
  déployer automatiquement en production.

## Contrôles des extensions

* Vérifier la syntaxe de chaque fichier PHP modifié avec
  `php -l chemin/du/fichier.php`.
* Dans chaque composant concerné, lancer `composer validate --no-check-publish`
  et `composer check-platform-reqs --no-dev`. Distinguer les incompatibilités
  préexistantes de celles introduites par les changements.
* Copier chaque extension modifiée dans `ext/bryxfr/{nom}/` d’un forum de test
  phpBB isolé, compatible avec les versions déclarées dans son
  `composer.json`. Valider chaque manifeste depuis le dossier de l’extension.
* Pour chaque extension concernée, notamment `bryxfr/autopolls`,
  `bryxfr/recyclebin` et `bryxfr/seosuite`, tester l’installation,
  l’activation, la désactivation, la mise à jour, les migrations et la
  suppression des données sur une base jetable.
* Vérifier les fonctionnalités propres à l’extension, ses permissions, ses
  événements et ses services Symfony. Lancer EPV et signaler tout contrôle
  impossible à faire.
* Vérifier les migrations dans leur ordre attendu et tester leur
  réversibilité sur une copie de la base. Pour les adresses réécrites,
  vérifier les règles Apache et les redirections après la désactivation.
* Lire les journaux PHP et Apache et rechercher les régressions sur les
  parcours concernés.

## Versions

* Utiliser le format `majeure.mineure.correctif` pour chaque composant.
* Seul Bryx décide de changer la version majeure ou mineure.
* Augmenter le correctif à chaque changement, qu’il s’agisse d’une création,
  d’une modification ou d’une suppression.
* Quand le correctif dépasserait 999, augmenter la mineure de 1 et remettre le
  correctif à 0. Par exemple, `1.4.999` devient `1.5.0`.

## Journaux des modifications et migrations

* Tenir un fichier `CHANGELOG.md` dans chaque extension `bryxfr` et le mettre
  à jour à chaque changement de l’extension.
* L’environnement de test à la racine a ses propres `VERSION` et
  `CHANGELOG.md`.

## Bilan avant tout envoi sur master

* Lister les fichiers modifiés, les fonctionnalités concernées et les risques
  de régression.
* Séparer les contrôles réussis, échoués, bloqués et non exécutés. Donner les
  motifs, les incompatibilités et les avertissements constatés.
* Ne déclarer une fonctionnalité opérationnelle qu’après avoir vérifié
  qu’elle fonctionne.
