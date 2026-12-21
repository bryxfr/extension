# Changelog

All notable changes to the test environment of the `bryxfr/extension`
repository are recorded here.
Version format: `major.minor.patch`.

## [0.0.11] - 2026-12-21

### Added
- Four new extensions, written from scratch (issues #15 and #16):
  `bryxfr/memberavatar`, `bryxfr/seometa`, `bryxfr/sitemap` and
  `bryxfr/avatarresize`, each at 1.0.0, listed in `README.md`.

### Changed
- `CLAUDE.md`: the code and its comments stay in English; the rest of the
  repository may be in French.

## [0.0.10] - 2026-12-20

### Changed
- The repository is renamed from `bryxfr/phpbb_ext` to `bryxfr/extension`
  (issue #14): `CLAUDE.md`, `README.md` and this changelog use the new name.
- The Docker Compose project `phpbb_ext` becomes `extension`, so its volumes
  are now `extension_mariadb_data` and `extension_phpbb_data`. The old
  `phpbb_ext_*` volumes are no longer used: a fresh board is installed, and
  the old volumes can be removed with `docker volume rm
  phpbb_ext_mariadb_data phpbb_ext_phpbb_data`.

## [0.0.9] - 2026-12-20

### Changed
- The phpBB image files move from `docker/phpbb/` to the root of `docker/`
  (`Dockerfile`, `docker-entrypoint.sh`, `conf/`, `archives/`), since the
  folder only holds this image. `docker-compose.yml` builds from `./docker`;
  `.gitignore`, `README.md` and the `Dockerfile` comment point to
  `docker/archives/` (issue #13). An archive already placed in
  `docker/phpbb/archives/` must be moved to `docker/archives/`.

## [0.0.8] - 2026-12-20

### Fixed
- In GitHub Codespaces, the board used `localhost` for its absolute URLs
  (redirections after login or logout, e-mails, feeds): phpBB builds them from
  the `server_name` stored in the board, and the installation always wrote
  `localhost`, `http://` and port 8080. The phpBB container now works out the
  public URL of the board (`PHPBB_PUBLIC_URL`, else the Codespaces forwarded
  URL from `CODESPACE_NAME` and `GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN`,
  else `http://localhost:<PHPBB_PORT>/`), installs phpBB with it and writes it
  into the server and cookie settings of the board on every start, so an
  existing board follows a new Codespace or a return to a local computer
  (issue #12).

### Changed
- `docker-compose.yml` passes `PHPBB_PUBLIC_URL`, `CODESPACE_NAME` and
  `GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN` to the phpBB container;
  `.env.example` documents `PHPBB_PUBLIC_URL`.
- The Codespace rebuilds the phpBB image on start (`docker compose up -d
  --build`), so a change to the image is applied without a manual rebuild.
- `README.md` describes the board URL and points to `CLAUDE.md`, the new
  name of the working rules.

## [0.0.7] - 2026-12-20

### Changed
- `AGENTS.md` translated into English and brought up to date: the obsolete
  Codex Cloud section (`/workspace/...` paths, MariaDB helper scripts) is
  replaced by the Docker test environment of this repository, and the
  missing `Tools` folder is stated as such.

## [0.0.6] - 2026-12-20

### Fixed
- `docker-compose.yml` mounted `./autopolls`, `./recyclebin` and `./seourls`,
  which no longer exist since the extensions moved to `bryxfr/`: Docker would
  have created empty folders. The whole `bryxfr/` folder is now mounted as
  `ext/bryxfr/`, so a new extension is available without editing the file.
- The first installation no longer changes the owner of the mounted
  extension files (`chown -R` on the web root skipped `ext/bryxfr/`), which
  could make the repository files read-only for the user on Linux and in
  GitHub Codespaces.

### Changed
- Leftover "Code Ami" names of the source repository `bryxfr/codeami`
  replaced by neutral names: Docker Compose project `phpbb_ext`, image
  `bryxfr/phpbb-test`, files and log prefix `phpbb-test`, board name
  "phpBB extensions test". Because the Compose project name changed, the old
  `codeami_*` volumes are no longer used: a fresh board is installed, and the
  old volumes can be removed with `docker volume rm codeami_mariadb_data
  codeami_phpbb_data`.
- `README.md`, `CHANGELOG.md`, comments and log messages translated into
  English. The README lists the display names of the extensions and the
  version rules.

## [0.0.5] - 2026-12-20

### Changed
- Docker test environment copied from the `bryxfr/codeami` repository to the
  root of the `bryxfr/phpbb_ext` repository, next to the extensions.
- `docker-compose.yml` mounts `autopolls/`, `recyclebin/` and `seourls/`
  directly in `ext/bryxfr/`: no need to clone `phpbb_ext` next to it any more.

### Removed
- `docker-compose.ext.yml` and the `PHPBB_EXT_PATH` variable, no longer
  needed.

## [0.0.4] - 2026-12-20

### Added
- `docker-compose.ext.yml`: mounts a local copy of the `bryxfr/phpbb_ext`
  repository in `ext/bryxfr/` (location set by `PHPBB_EXT_PATH`), to test the
  extensions live.

### Fixed
- Apache: `mod_rewrite` enabled and `.htaccess` files read (`AllowOverride
  All` on `/var/www/`), like a shared host. The phpBB protections
  (`config.php`, `store/`...) and the rewritten URLs of the extensions now
  apply.

## [0.0.3] - 2026-12-20

### Removed
- References to former projects (README, comments, Docker image) and the
  extensions folder mounted in phpBB.
- Test administrator address replaced by `admin@example.com`.

## [0.0.2] - 2026-12-20

### Fixed
- phpBB error 500 in the `development` environment: the official archive does
  not contain `config/development/`. This folder is taken from the phpBB
  repository (`release-3.3.20`) with `require_dev_dependencies: false`,
  copied into the image and restored on start if missing.

## [0.0.1] - 2026-12-20

### Added
- Docker Compose test environment: phpBB 3.3.20 (PHP 8.1 + Apache),
  MariaDB 10.11, phpMyAdmin 5 and Mailpit.
- Automatic phpBB installation on first start (command line installer),
  e-mails sent to Mailpit over SMTP.
- GitHub Codespaces configuration (`.devcontainer/`) with Docker-in-Docker
  and forwarding of ports 8080, 8081 and 8025.
- Support for the `X-Forwarded-*` headers so that the URLs generated by phpBB
  are correct behind the Codespaces proxy.
- `README.md`, `VERSION`, `.env.example`, `.editorconfig` files.
