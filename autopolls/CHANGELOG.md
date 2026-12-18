# Changelog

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
