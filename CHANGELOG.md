# Changelog

Toutes les modifications notables de la plateforme Code Ami sont consignées ici.
Format des versions : `majeur.mineur.correctif`.

## [0.0.5] - 2026-12-20

### Modifié
- Environnement Docker de test copié depuis le dépôt `bryxfr/codeami` à la
  racine du dépôt `bryxfr/phpbb_ext`, à côté des extensions.
- `docker-compose.yml` monte directement `autopolls/`, `recyclebin/` et
  `seourls/` dans `ext/bryxfr/` : plus besoin de cloner `phpbb_ext` à côté.

### Supprimé
- `docker-compose.ext.yml` et la variable `PHPBB_EXT_PATH`, devenus inutiles.

## [0.0.4] - 2026-12-20

### Ajouté
- `docker-compose.ext.yml` : monte une copie locale du dépôt
  `bryxfr/phpbb_ext` dans `ext/bryxfr/` (emplacement réglable par
  `PHPBB_EXT_PATH`), pour tester les extensions en direct.

### Corrigé
- Apache : `mod_rewrite` activé et fichiers `.htaccess` lus (`AllowOverride All`
  sur `/var/www/`), comme chez un hébergeur. Les protections de phpBB
  (`config.php`, `store/`…) et les adresses réécrites des extensions
  s'appliquent désormais.

## [0.0.3] - 2026-12-20

### Supprimé
- Références à d'anciens projets (README, commentaires, image Docker)
  et dossier d'extensions monté dans phpBB.
- Adresse de l'administrateur de test remplacée par `admin@example.com`.

## [0.0.2] - 2026-12-20

### Corrigé
- Erreur 500 de phpBB en environnement `development` : l'archive officielle
  ne contient pas `config/development/`. Ce dossier est repris du dépôt phpBB
  (`release-3.3.20`) avec `require_dev_dependencies: false`, copié dans
  l'image et restauré au démarrage s'il manque.

## [0.0.1] - 2026-12-20

### Ajouté
- Environnement de test Docker Compose : phpBB 3.3.20 (PHP 8.1 + Apache),
  MariaDB 10.11, phpMyAdmin 5 et Mailpit.
- Installation automatique de phpBB au premier démarrage (installeur en ligne
  de commande), envoi des e-mails vers Mailpit en SMTP.
- Configuration GitHub Codespaces (`.devcontainer/`) avec Docker-in-Docker
  et redirection des ports 8080, 8081 et 8025.
- Prise en compte des en-têtes `X-Forwarded-*` pour les adresses générées
  par phpBB derrière le proxy de Codespaces.
- Fichiers `README.md`, `VERSION`, `.env.example`, `.editorconfig`.
