# Extensions phpBB de Bryx

Extensions phpBB `bryxfr/*` et leur environnement de test phpBB 3.3 sous PHP 8.1.

## Extensions

Les extensions sont dans `bryxfr/` :

| Dossier                   | Extension                | Nom affiché       |
|---------------------------|--------------------------|-------------------|
| `bryxfr/advertisements/`  | `bryxfr/advertisements`  | Advertisements    |
| `bryxfr/aiassistant/`     | `bryxfr/aiassistant`     | AI Assistant      |
| `bryxfr/autopolls/`       | `bryxfr/autopolls`       | Automatic Polls   |
| `bryxfr/boardreset/`      | `bryxfr/boardreset`      | Board Reset       |
| `bryxfr/homepage/`        | `bryxfr/homepage`        | Home Panel        |
| `bryxfr/membertoolkit/`   | `bryxfr/membertoolkit`   | Member Toolkit    |
| `bryxfr/nightmode/`       | `bryxfr/nightmode`       | Night Mode        |
| `bryxfr/posttoolkit/`     | `bryxfr/posttoolkit`     | Post Toolkit      |
| `bryxfr/recyclebin/`      | `bryxfr/recyclebin`      | Recycle Bin       |
| `bryxfr/seosuite/`        | `bryxfr/seosuite`        | SEO Suite         |
| `bryxfr/sitemenu/`        | `bryxfr/sitemenu`        | Site Menu         |
| `bryxfr/theme/`           | `bryxfr/theme`           | Theme Editor      |
| `bryxfr/whois/`           | `bryxfr/whois`           | Whois             |

Chaque extension a son propre `README.md` et son propre `CHANGELOG.md`, et sa
version dans son `composer.json`.

## Contrôle des extensions

Le script `tools/check.php` contrôle toutes les extensions de `bryxfr/`, ou
seulement celles qui sont nommées :

```sh
php tools/check.php                         # toutes les extensions
php tools/check.php membertoolkit seosuite  # seulement celles-ci
```

| Contrôle   | Contenu                                                                  |
|------------|--------------------------------------------------------------------------|
| `syntax`   | `php -l` sur chaque fichier PHP, avec la version de PHP qui lance le script |
| `composer` | `composer validate --no-check-publish` sur chaque `composer.json`        |
| `epv`      | [EPV](https://github.com/phpbb/epv), le validateur d’extensions de phpBB |
| `language` | packs `en` et `fr` : fichiers, clés, variables, formes du pluriel, modèles d’e-mail, typographie des textes français |
| `shared`   | fichiers communs : la même version dans chaque extension qui les utilise |

Il faut PHP 8.1 ou plus récent et Composer. Au premier lancement, le script
installe dans `tools/vendor/` les dépendances figées par
`tools/composer.lock`, dont EPV. Il ne modifie jamais les extensions.

Code de sortie : `0` si rien n’est à corriger (les lignes `notice` sont
données pour information), `1` s’il y a des erreurs ou des avertissements, `2`
si le script n’a pas pu fonctionner.

### Fichiers communs des pages d’administration

Chaque extension a une seule entrée dans *Extensions › Bryxfr* du panneau
d’administration, avec des onglets quand elle a plusieurs fonctions. Les pages
ont la même présentation grâce à des fichiers copiés dans chaque extension,
pour que les extensions restent indépendantes les unes des autres :

| Fichier                         | Rôle                                                     |
|---------------------------------|----------------------------------------------------------|
| `adm/style/bryxfr_page.css`     | présentation des pages, limitée à `.bryxfr-page`         |
| `adm/style/bryxfr_header.html`, `bryxfr_footer.html` | titre, onglets, messages, introduction |
| `adm/style/bryxfr_macros.html`  | choix oui/non et boutons d’envoi                         |
| `adm/style/bryxfr_settings.html`, `acp/settings_page.php` | page faite seulement de paramètres |
| `acp/tabs.php`                  | module à onglets                                         |
| `acp/menu_order.php`            | ordre des extensions dans le menu                        |

Une modification de l’un de ces fichiers se copie dans toutes les extensions
qui l’ont : le contrôle `shared` signale un oubli. Dans les fichiers PHP, seul
le nom de l’extension change.

### Ordre du menu

L’ordre des extensions dans *Extensions › Bryxfr* est la liste `EXTENSIONS` de
`acp/menu_order.php`. phpBB garde l’ordre du menu en base : une migration de
chaque extension (`v…_menu`, `v1_0_26` pour Automatic Polls) range toute la
catégorie. L’ordre est donc le même quelles que soient les extensions présentes
et leur ordre d’activation.

- **Nouvelle extension** : copier `acp/menu_order.php` et ajouter une migration
  comme `bryxfr/whois/migrations/v106_menu.php`, qui dépend de celle qui ajoute
  la page. Absente de la liste, l’extension se place à la fin, après celles qui
  y sont, par ordre alphabétique des noms de dossier.
- **Changer l’ordre** : modifier la liste dans toutes les extensions, et
  ajouter à chacune une migration qui étend la précédente, comme
  `bryxfr/whois/migrations/v107_menu.php`. Sur un forum où elles sont déjà
  activées, désactiver puis activer une seule d’entre elles suffit.

## Icônes de Site Menu

Le script `tools/fontawesome.php` écrit à nouveau `bryxfr/sitemenu/icons/` à
partir du paquet npm de Font Awesome Free, pour passer à une nouvelle version :

```sh
npm pack @fortawesome/fontawesome-free
tar xzf fortawesome-fontawesome-free-*.tgz
php tools/fontawesome.php package
```

## Feuilles sombres de Night Mode

Le script `tools/nightmode.php` écrit à nouveau les deux feuilles sombres de
`bryxfr/nightmode/` à partir des feuilles de style d’un phpBB décompressé et de
celles des pages d’administration des extensions :

```sh
php tools/nightmode.php chemin/vers/phpBB3
```

À relancer pour une nouvelle version de phpBB, ou après un changement :

- d’une couleur dans une feuille `adm/style/*.css` d’une extension ;
- des couleurs par défaut de `bryxfr/theme/catalogue.php` ;
- de la règle de calcul, `bryxfr/nightmode/palette.php` ;
- des retouches écrites à la main, `tools/nightmode/board.css` (forum) et
  `tools/nightmode/acp.css` (administration).

Sur le forum, une couleur écrite avec `var(--bryxfr-theme-…, couleur)` suit le
mode nuit sans rien faire. Une nouvelle couleur se vérifie de jour et de nuit.

## Déploiement FTP

Le workflow `.github/workflows/deploy-ftp.yml` envoie **uniquement** le
dossier `bryxfr/` sur le serveur, en FTP :

- automatiquement à chaque push sur `master` qui modifie `bryxfr/` ;
- à la demande, depuis l’onglet « Actions » du dépôt (« Deploy bryxfr over
  FTP », bouton « Run workflow »).

L’envoi est incrémental : l’action garde un fichier d’état
(`.ftp-deploy-sync-state.json`) dans le dossier distant et n’envoie que les
fichiers modifiés. Un fichier supprimé du dépôt est aussi supprimé du
serveur. Le premier envoi transfère tout le dossier.

Paramètres dans *Settings → Secrets and variables → Actions* du dépôt :

| Type     | Nom              | Valeur                                                      |
|----------|------------------|-------------------------------------------------------------|
| Secret   | `FTP_SERVER`     | hôte FTP (par exemple `ftp.example.com`)                    |
| Secret   | `FTP_USERNAME`   | compte FTP                                                  |
| Secret   | `FTP_PASSWORD`   | mot de passe FTP                                            |
| Secret   | `FTP_SERVER_DIR` | dossier distant terminé par `/` (ex. `/public_html/forum/ext/bryxfr/`) |
| Variable | `FTP_PROTOCOL`   | `ftp`, `ftps` ou `ftps-legacy` (défaut : `ftps`)            |
| Variable | `FTP_PORT`       | port du serveur (défaut : `21`)                             |
| Variable | `FTP_SECURITY`   | contrôle du certificat `strict` ou `loose` (défaut : `strict`) |

Tant qu’un secret manque, le workflow s’arrête avec un avertissement sans rien
envoyer.

Après chaque envoi, vider le cache de phpBB : jusque-là, le forum garde ses
anciens événements, services et templates. Si le `CHANGELOG.md` d’une extension
annonce une migration, la désactiver puis l’activer, sans supprimer ses données.

## Environnement de test Docker

L’environnement fonctionne de la même façon dans le cloud, dans GitHub
Codespaces et sur un ordinateur avec Docker.

| Service    | Image                    | Adresse                  |
|------------|--------------------------|--------------------------|
| phpBB      | `php:8.1-apache` + phpBB | http://localhost:8080    |
| phpMyAdmin | `phpmyadmin:5`           | http://localhost:8081    |
| Mailpit    | `axllent/mailpit`        | http://localhost:8025    |
| MariaDB    | `mariadb:10.11`          | interne (`mariadb:3306`) |

### Démarrage

```sh
docker compose up -d --build
```

Au premier démarrage, phpBB est téléchargé depuis `download.phpbb.com`
(vérification SHA-256), puis installé automatiquement :

- administrateur : `admin` / `adminadmin`
- base de données : `phpbb` / `phpbb` (root : `root`)
- chaque e-mail envoyé par phpBB arrive dans Mailpit
- environnement phpBB : `development` (erreurs affichées, pas de cache du
  conteneur)

Le projet Docker Compose s’appelle `extension` : ses volumes sont
`extension_mariadb_data` et `extension_phpbb_data`.

### GitHub Codespaces

Ouvrir le dépôt dans un Codespace : la configuration `.devcontainer/` construit
et démarre l’environnement automatiquement. Les ports 8080 (phpBB), 8081
(phpMyAdmin) et 8025 (Mailpit) sont redirigés et accessibles depuis l’onglet
« Ports ».

Le forum utilise l’adresse redirigée du Codespace,
`https://<CODESPACE_NAME>-8080.<GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN>/`,
construite à partir des variables que GitHub définit dans chaque Codespace.

### Adresse du forum

phpBB construit ses adresses absolues (redirections après la connexion,
e-mails, flux) à partir des paramètres du serveur enregistrés dans le forum, et
non à partir de la requête. À chaque démarrage, le conteneur phpBB détermine
l’adresse publique du forum et l’écrit dans ces paramètres (`server_protocol`,
`server_name`, `server_port`, `script_path`, `cookie_domain`,
`cookie_secure`) :

1. `PHPBB_PUBLIC_URL`, si elle est définie (tunnel, proxy inverse…) ;
2. sinon l’adresse redirigée de GitHub Codespaces ;
3. sinon `http://localhost:<PHPBB_PORT>/`.

Le même forum peut donc passer d’un Codespace à un ordinateur : redémarrer le
conteneur (`docker compose up -d`) et l’adresse suit. L’adresse utilisée
apparaît dans les journaux :

```sh
docker compose logs phpbb | grep "Board URL"
```

### Personnalisation

Copier `.env.example` en `.env` pour changer les versions, les ports, l’adresse
du forum ou les identifiants. Exemple pour tester la prochaine version de
phpBB :

```sh
PHPBB_VERSION=3.3.21 docker compose up -d --build
```

Sans accès à `download.phpbb.com`, placer `phpBB-<version>.zip` (et son
fichier `.sha256`) dans `docker/archives/` avant la construction.

### Extensions dans le forum de test

Le dossier `bryxfr/` du dépôt est monté en direct comme `ext/bryxfr/` dans
phpBB : chaque extension du dépôt (y compris une nouvelle) est disponible sans
reconstruire l’image :

```sh
docker compose exec -u www-data phpbb php bin/phpbbcli.php extension:enable bryxfr/seosuite
docker compose exec -u www-data phpbb php bin/phpbbcli.php cache:purge
```

Une modification d’extension est visible tout de suite (lancer `cache:purge`
si besoin). En ligne de commande, phpBB ne vide pas le cache quand une extension
est activée ou désactivée : celles du dépôt le font elles-mêmes. Sur un forum
fréquenté, lancer quand même `cache:purge` ensuite : une page ouverte au même
moment peut remettre l’ancien état en cache. Les règles de travail sont dans
`CLAUDE.md`.

Apache a `mod_rewrite` activé et lit les fichiers `.htaccess`, comme un
hébergement mutualisé : les protections de phpBB (`config.php`, `store/`,
`cache/`…) et les adresses réécrites des extensions s’appliquent.

### Commandes utiles

```sh
docker compose logs -f phpbb                   # suivre l’installation
docker compose exec phpbb bash                 # terminal dans le conteneur phpBB
docker compose exec phpbb php bin/phpbbcli.php extension:show
docker compose down                            # arrêter
docker compose down -v                         # arrêter et repartir de zéro
```

## Versions

Format `majeure.mineure.correctif`. La version de l’environnement de test est
dans `VERSION` et `CHANGELOG.md` à la racine ; chaque extension a la sienne
dans son `composer.json` et son `CHANGELOG.md` :

- majeure et mineure : décidées par Bryx seul ;
- correctif : +1 à chaque changement (création, modification ou suppression) ;
- quand le correctif dépasserait 999, la mineure passe à +1 et le correctif
  revient à 0 (par exemple `1.4.999` devient `1.5.0`).
