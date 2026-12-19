# Changelog

## 1.0.9

- Documentation: `README.md` (requirements, installation, behaviour, permissions, disabling and data deletion, limits). Shared helpers (ACP module trait, ACP header) stay copied in each extension on purpose, so that no bryxfr extension depends on another.

## 1.0.8

- Migration `v101`: the global template (`hs_feature_autopolls_options`) is declared by a migration; it was only created by the ACP. An existing template is kept.

## 1.0.7

- One validation rule for the ACP and posting (`listener::parse_poll()`, phpBB's `parse_poll`): the global template and each forum template are checked with phpBB's own limits (title, number of choices, votes per member) and refused in the ACP with phpBB's messages.

## 1.0.6

- Permission policy made explicit (issue #6): the automatic poll is a forum setting chosen by an administrator and is created for every new topic of these forums, whatever `f_poll`; voting, vote change and moderation stay phpBB's. Editing the first post keeps the stored poll and its votes (automatic poll, or manual poll created before activation); checked on phpBB 3.3.20.
- The `hs_feature_autopolls_*` configuration keys are kept: they are shared with the autopolls module of the bryxfr/phpbb platform.

## 1.0.5

- Correction: the composer.json version check pointing to the discontinued www.phpbbhost.com server is removed (no remote check until a bryx.fr endpoint is validated).

## 1.0.4

- Correction: the ACP refuses a forum template offering fewer choices than the number of votes allowed per member, like the global template.

## 1.0.3

- Correction: a new topic whose automatic poll is refused by phpBB (too many choices, invalid title…) is no longer posted silently without a poll: posting is blocked with an explicit message and phpBB's reasons (`core.posting_modify_submission_errors`).

## 1.0.2

- Correction: composer.json version check now points to this extension's file (bryxfr-autopolls.json on www.phpbbhost.com), like the other bryxfr extensions; phpBB is only listed in soft-require.

## 1.0.1

- Correction: composer.json description and name, and this changelog, translated into English.

## 1.0.0

- Pre-filled poll for new topics in the chosen forums.
- Poll options per forum and a read-only preview while writing.
