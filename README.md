# phpBB extensions by Bryx

phpBB extensions `bryxfr/*` and their phpBB 3.3 test environment running PHP 8.1.

## Extensions

The extensions live in `bryxfr/`:

| Folder                 | Extension             | Display name    |
|------------------------|-----------------------|-----------------|
| `bryxfr/autopolls/`    | `bryxfr/autopolls`    | Automatic Polls |
| `bryxfr/avatarresize/` | `bryxfr/avatarresize` | Avatar Resize   |
| `bryxfr/memberavatar/` | `bryxfr/memberavatar` | Member Avatar   |
| `bryxfr/recyclebin/`   | `bryxfr/recyclebin`   | Recycle Bin     |
| `bryxfr/seometa/`      | `bryxfr/seometa`      | SEO Meta        |
| `bryxfr/seourls/`      | `bryxfr/seourls`      | SEO Urls        |
| `bryxfr/sitemap/`      | `bryxfr/sitemap`      | Sitemap         |

Each extension has its own `README.md` and `CHANGELOG.md`, and its version in
its `composer.json`.

## Docker test environment

The environment works the same way in the cloud, in GitHub Codespaces and on a
local computer with Docker.

| Service    | Image                    | Address                  |
|------------|--------------------------|--------------------------|
| phpBB      | `php:8.1-apache` + phpBB | http://localhost:8080    |
| phpMyAdmin | `phpmyadmin:5`           | http://localhost:8081    |
| Mailpit    | `axllent/mailpit`        | http://localhost:8025    |
| MariaDB    | `mariadb:10.11`          | internal (`mariadb:3306`) |

### Start

```sh
docker compose up -d --build
```

On first start, phpBB is downloaded from `download.phpbb.com` (SHA-256
verification), then installed automatically:

- administrator: `admin` / `adminadmin`
- database: `phpbb` / `phpbb` (root: `root`)
- every e-mail sent by phpBB arrives in Mailpit
- phpBB environment: `development` (errors displayed, no container cache)

The Docker Compose project is named `extension`, so its volumes are
`extension_mariadb_data` and `extension_phpbb_data`.

### GitHub Codespaces

Open the repository in a Codespace: the `.devcontainer/` configuration builds
and starts the environment automatically. Ports 8080 (phpBB), 8081
(phpMyAdmin) and 8025 (Mailpit) are forwarded and reachable from the "Ports"
tab.

The board uses the forwarded address of the Codespace,
`https://<CODESPACE_NAME>-8080.<GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN>/`,
built from the variables GitHub sets in every Codespace.

### Board URL

phpBB builds its absolute URLs (redirections after login, e-mails, feeds)
from the server settings stored in the board, not from the request. On every
start, the phpBB container works out the public URL of the board and writes it
into these settings (`server_protocol`, `server_name`, `server_port`,
`script_path`, `cookie_domain`, `cookie_secure`):

1. `PHPBB_PUBLIC_URL`, when set (tunnel, reverse proxy...);
2. otherwise the GitHub Codespaces forwarded URL;
3. otherwise `http://localhost:<PHPBB_PORT>/`.

The same board can therefore move between a Codespace and a local computer:
restart the container (`docker compose up -d`) and the address follows. The
URL in use is shown in the logs:

```sh
docker compose logs phpbb | grep "Board URL"
```

### Customisation

Copy `.env.example` to `.env` to change the versions, the ports, the board URL
or the credentials. Example to test the next phpBB release:

```sh
PHPBB_VERSION=3.3.21 docker compose up -d --build
```

Without access to `download.phpbb.com`, put `phpBB-<version>.zip` (and its
`.sha256` file) in `docker/archives/` before building.

### Extensions in the test board

The `bryxfr/` folder of this repository is mounted live as `ext/bryxfr/` in
phpBB, so every extension of the repository (including a new one) is
available without rebuilding the image:

```sh
docker compose exec -u www-data phpbb php bin/phpbbcli.php extension:enable bryxfr/seourls
docker compose exec -u www-data phpbb php bin/phpbbcli.php cache:purge
```

A change to an extension is visible immediately (run `cache:purge` if
needed). The working rules are in `CLAUDE.md`.

Apache has `mod_rewrite` enabled and reads `.htaccess` files, like a shared
host: the phpBB protections (`config.php`, `store/`, `cache/`...) and the
rewritten URLs of the extensions apply.

### Useful commands

```sh
docker compose logs -f phpbb                   # follow the installation
docker compose exec phpbb bash                 # shell in the phpBB container
docker compose exec phpbb php bin/phpbbcli.php extension:show
docker compose down                            # stop
docker compose down -v                         # stop and start again from scratch
```

## Versions

Format `major.minor.patch`. The version of the test environment is in
`VERSION` and `CHANGELOG.md` at the root; each extension has its own in its
`composer.json` and its `CHANGELOG.md`:

- major and minor: decided by Bryx only;
- patch: +1 on every change (creation, modification or deletion);
- when the patch would exceed 999, the minor goes +1 and the patch resets to
  0 (for example `1.4.999` becomes `1.5.0`).
