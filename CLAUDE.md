# Working rules for `bryxfr/extension`

These rules apply to every agent or person changing this repository.

## Organisation and tracking

* Treat each discussion independently. Keep Chat discussions for
  explanations, analyses and advice; send code requests to Code.
* Apply the GitHub rules below to every Code intervention. For each plan,
  open an issue, track its progress there and close it once the work is
  done.

## GitHub

* Use the GitHub plugin to work on the `bryxfr/extension` repository.
* Work only on `master`, without creating a branch or a worktree.
* Read the applicable `README.md` and `AGENTS.md` files before any change.
* Run the checks in the cloud with the tools of the repository `Tools`
  folder. This folder does not exist yet: say so in the report, and run the
  available checks described below.
* Do not add tests to existing GitHub Actions workflows, and do not create
  any new action or workflow.

## Project goals

* Create original and exclusive phpBB extensions named `bryxfr/{name}`.
* Keep the custom code compliant with the phpBB standards.
* Assess compatibility with the next phpBB release and identify the
  required changes.
* Avoid changing the phpBB core. Move existing customisations to
  extensions or separate components.
* Propose improvement and correction plans.

## Technical requirements

* Take into account hosting on o2switch, where PHP 8.1 is the default
  version.
* Keep the code compatible with the PHP versions supported by the targeted
  phpBB version.
* Check that features stay compatible with phpBB and with the other
  extensions of the project.
* Follow the phpBB coding standards and style, which are mandatory.
  Organise and space out the code so that it is easy to read.
* Check that the extensions pass [EPV, the phpBB Extension Pre
  Validator](https://github.com/phpbb/epv).
* Factor the code to improve performance, security and maintenance.
* Never edit third-party dependencies directly and never run
  `composer update` automatically.
* Test the changes in the cloud before any push to `master`.
* Write the code, code comments included, in English. Everything else in
  the repository (README, CHANGELOG, CLAUDE.md, issues) may be in French
  (decided by Bryx on 21/12/2026). Each extension ships `en` and `fr`
  language packs.

## Test environment

* The Docker test environment of this repository (phpBB 3.3 on PHP 8.1,
  MariaDB, phpMyAdmin, Mailpit) is described in `README.md`. It mounts the
  `bryxfr/` folder live as `ext/bryxfr/` in phpBB.
* Where Docker is not available (for example in a cloud session), install
  PHP, Composer and phpBB in a scratch folder outside the repository, and
  check other targeted PHP versions separately.
* Check the loaded PHP modules with `php -m`: mysqli, PDO MySQL, mbstring,
  intl, GD, XML, ZIP and cURL.

## Database and security

* Use `utf8mb4`. Use only disposable test databases.
* Never print or commit secrets or local configurations (`.env`,
  `config.php`, passwords).
* Keep existing databases. Test destructive operations and rollbacks on an
  isolated, disposable database.
* Never use production databases for tests and never deploy to production
  automatically.

## Extension checks

* Check the syntax of every changed PHP file with `php -l path/to/file.php`.
* In each concerned component, run `composer validate --no-check-publish`
  and `composer check-platform-reqs --no-dev`. Distinguish pre-existing
  incompatibilities from those introduced by the changes.
* Copy each changed extension into `ext/bryxfr/{name}/` of an isolated phpBB
  test board compatible with the versions declared in its `composer.json`.
  Validate each manifest from the extension folder.
* For each concerned extension, in particular `bryxfr/autopolls`,
  `bryxfr/recyclebin` and `bryxfr/seourls`, test installation, enabling,
  disabling, update, migrations and data deletion on a disposable database.
* Check the extension's own features, its permissions, events and Symfony
  services. Run EPV and report any check that could not be run.
* Check the migrations in their expected order and test their
  reversibility on a copy of the database. For rewritten URLs, check the
  Apache rules and the redirections after disabling.
* Read the PHP and Apache logs and check for regressions on the affected
  paths.

## Versions

* Use the `major.minor.patch` format for every component.
* Only Bryx decides to change the major or the minor version.
* Increase the patch on every change, whether a creation, a modification or
  a deletion.
* When the patch would exceed 999, increase the minor by 1 and reset the
  patch to 0. For example, `1.4.999` becomes `1.5.0`.

## Changelogs and migrations

* Keep a `CHANGELOG.md` file in each `bryxfr` extension and update it on
  every change of the extension.
* The test environment at the root has its own `VERSION` and
  `CHANGELOG.md`.

## Report before any push to master

* List the changed files, the affected features and the regression risks.
* Separate the passed, failed, blocked and skipped checks. Give the
  reasons, incompatibilities and warnings found.
* Only declare a feature working after checking that it works.
