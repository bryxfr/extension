# Changelog

## 1.0.18

- The ACP page no longer passes an `icon` value to `acp_bryxfr_header.html`: the header never used it. Audit of the extension on phpBB 3.3.20: no other change needed.

## 1.0.17

- Documentation: `README.md` states three behaviours of the design: guests and members without "Can create polls" still get the poll; nobody, moderators included, can change or delete a poll in a selected forum, polls created by hand before the forum was selected included; the poll question keeps its text when the topic title is edited later.

## 1.0.16

- Minimum phpBB lowered to 3.3.0 (`composer.json` and `depends_on()` of `v100`): the events used exist since 3.1/3.2. `ext::is_enableable()` refuses older boards with phpBB's message instead of a migration error.

## 1.0.15

- The listener receives the `language`, `log` and `user` services instead of `global $language`. The two strings of the posting page have their own language file (`posting.php`); the ACP file is no longer loaded there. Code comments in English, phpBB file headers.

## 1.0.14

- Migrations use phpBB's standard `module.add` tool, which core reverts by itself: the `db\modules` trait and the custom steps are removed, as is `revert_data()` of `v100` (it removed `hs_feature_autopolls_options_translations`, a key the extension never created).

## 1.0.13

- Correction: an emoji in "Available choices" ended in an SQL error on MySQL. The shared list and the lists per forum are encoded with `utf8_encode_ucr()`, like phpBB does for posts.

## 1.0.12

- An entry is written to the admin log (`LOG_BRYXFR_AUTOPOLLS_REFUSED`, forum and phpBB's reasons) when phpBB refuses the automatic poll of a new topic, for example after the board's maximum number of poll options was lowered below the saved list.

## 1.0.11

- Correction: the poll question is also bounded in bytes (phpBB refuses a compiled title over 255 bytes): topic titles of 83 Japanese or 100 Thai characters now get their poll (82 characters kept).

## 1.0.10

- Vendor prefix on every name (phpBB.com validation notes): settings `bryxfr_autopolls_*`, ACP module `ACP_BRYXFR_AUTOPOLLS_*`, language keys `BRYXFR_AUTOPOLLS_*`, form key, admin log `LOG_BRYXFR_AUTOPOLLS_SAVED`, ACP template `acp_bryxfr_autopolls.html`. Migration `v1_0_10` takes over the values of the former `hs_*` settings, removes them and renames the ACP module. The settings are no longer shared with the autopolls module of the bryxfr/phpbb platform.
- Correction: the list of forums is stored in `config_text` (`bryxfr_autopolls_forum_ids`): a config value holds 255 characters and saving about 70 forums ended in an SQL error.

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
