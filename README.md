# Code Ami

Extensions phpBB `bryxfr` et leur environnement de test phpBB 3.3 sous PHP 8.1.

## Environnement de test Docker

L'environnement fonctionne à l'identique dans le cloud, dans GitHub Codespaces
et sur un poste local disposant de Docker.

| Service    | Image                    | Adresse                 |
|------------|--------------------------|-------------------------|
| phpBB      | `php:8.1-apache` + phpBB | http://localhost:8080   |
| phpMyAdmin | `phpmyadmin:5`           | http://localhost:8081   |
| Mailpit    | `axllent/mailpit`        | http://localhost:8025   |
| MariaDB    | `mariadb:10.11`          | interne (`mariadb:3306`) |

### Démarrage

```sh
docker compose up -d --build
```

Au premier démarrage, phpBB est téléchargé depuis `download.phpbb.com`
(vérification SHA-256), puis installé automatiquement :

- administrateur : `admin` / `adminadmin`
- base de données : `phpbb` / `phpbb` (root : `root`)
- tous les e-mails envoyés par phpBB arrivent dans Mailpit
- environnement phpBB : `development` (erreurs affichées, pas de cache conteneur)

### GitHub Codespaces

Ouvrir le dépôt dans un Codespace : la configuration `.devcontainer/`
construit et démarre automatiquement l'environnement. Les ports 8080
(phpBB), 8081 (phpMyAdmin) et 8025 (Mailpit) sont redirigés et
accessibles depuis l'onglet « Ports ».

### Personnalisation

Copier `.env.example` en `.env` pour changer les versions, les ports ou les
identifiants. Exemple pour tester la prochaine version de phpBB :

```sh
PHPBB_VERSION=3.3.21 docker compose up -d --build
```

Sans accès à `download.phpbb.com`, déposer `phpBB-<version>.zip` (et son
fichier `.sha256`) dans `docker/phpbb/archives/` avant la construction.

### Extensions

Les extensions de ce dépôt sont montées en direct dans `ext/bryxfr/` :

| Dossier       | Extension           | Nom affiché     |
|---------------|---------------------|-----------------|
| `autopolls/`  | `bryxfr/autopolls`  | Automatic Polls |
| `recyclebin/` | `bryxfr/recyclebin` | Corbeille       |
| `seourls/`    | `bryxfr/seourls`    | SEO Urls        |

```sh
docker compose exec -u www-data phpbb php bin/phpbbcli.php extension:enable bryxfr/seourls
docker compose exec -u www-data phpbb php bin/phpbbcli.php cache:purge
```

Une modification d'une extension est visible sans reconstruire l'image
(`cache:purge` si besoin). Chaque extension a son propre `README.md`, son
`CHANGELOG.md` et sa version dans son `composer.json` ; les consignes de
travail sont dans `AGENTS.md`.

Apache a `mod_rewrite` actif et lit les fichiers `.htaccess`, comme chez un
hébergeur : les protections de phpBB (`config.php`, `store/`, `cache/`…) et
les adresses réécrites des extensions s'appliquent.

### Commandes utiles

```sh
docker compose logs -f phpbb                   # suivre l'installation
docker compose exec phpbb bash                 # shell dans le conteneur phpBB
docker compose exec phpbb php bin/phpbbcli.php extension:show
docker compose down                            # arrêter
docker compose down -v                         # arrêter et repartir de zéro
```

## Versions

Format `majeur.mineur.correctif`. La version de l'environnement de test est
dans `VERSION` et `CHANGELOG.md` à la racine ; chaque extension a la sienne
dans son `composer.json` et son `CHANGELOG.md` :

- majeur : décidé par Bryx uniquement ;
- mineur : +1 lorsque le correctif dépasse 999 ;
- correctif : +1 à chaque modification.
