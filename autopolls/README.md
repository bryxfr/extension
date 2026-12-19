# Automatic Polls (bryxfr/autopolls)

Pre-filled poll for every new topic of the chosen forums.

## Requirements

- phpBB 3.3.19 or later (3.3.x), PHP 7.2 or later. Checked on phpBB 3.3.20 with PHP 8.1 (o2switch default).

## Installation

1. Copy the extension to `ext/bryxfr/autopolls/`.
2. ACP › Customise › Manage extensions: enable **Automatic Polls**.
3. ACP › Extensions › Automatic Polls: choose the forums, the global choices (one per line) and, if needed, other choices for a forum.

## Behaviour

- Every new topic of a chosen forum gets the poll; the topic title is the poll question (cut to phpBB's 100 characters).
- The ACP checks the global template and each forum template with phpBB's own poll rules (`parse_poll`): number of choices (`max_poll_options`), votes per member, length. A template phpBB would refuse cannot be saved; a topic whose poll phpBB refuses is not posted (explicit message).
- Editing the first post keeps the stored poll and its votes, including a manual poll created before the extension was enabled. The poll fields of the posting form are removed in these forums.

## Permissions

- Settings: administrators with `a_board`.
- The automatic poll is a setting of the forum: it is created whatever the author's `f_poll` permission, which only applies to manual polls. Voting (`f_vote`), changing a vote (`f_votechg` and the template option) and moderation stay phpBB's.

## Disable and delete data

- Disabling stops the polls of new topics; existing polls stay.
- Deleting the data removes the settings (`hs_feature_autopolls_*`, `hs_autopolls_forum_options`) and the ACP module. Polls already posted stay.

## Notes

- The configuration keys keep the `hs_` prefix: they are shared with the autopolls module of the bryxfr/phpbb platform.
- No remote version check.
