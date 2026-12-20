# Automatic Polls (bryxfr/autopolls)

Pre-filled poll for every new topic of the chosen forums.

## Requirements

- phpBB 3.3.0 or later (3.3.x), PHP 7.2 or later. Checked on phpBB 3.3.20 with PHP 8.1 (o2switch default).

## Installation

1. Copy the extension to `ext/bryxfr/autopolls/`.
2. ACP › Customise › Manage extensions: enable **Automatic Polls**.
3. ACP › Extensions › Automatic polls: choose the forums, the shared choices (one per line) and, if needed, other choices for a forum.

## Behaviour

- Every new topic of a chosen forum gets the poll; the topic title is the poll question, cut to phpBB's limits (100 characters, 255 bytes).
- The ACP checks the shared template and each forum template with phpBB's own poll rules (`parse_poll`): number of choices (`max_poll_options`), votes per member, length. A template phpBB would refuse cannot be saved.
- If phpBB refuses the poll of a new topic anyway (for example after the board's maximum number of poll options was lowered below the saved list), the topic is not posted: the author sees an explicit message and an entry is written to the admin log.

### Good to know

- **Everybody gets the poll.** The poll is a setting of the forum: a member whose "Can create polls" permission is set to Never in the forum, and a guest, still get it. `f_poll` only applies to manual polls.
- **Nobody can change or delete a poll in a selected forum, moderators included.** The poll fields of the posting form are removed there. This also covers polls created by hand before the forum was selected; they come back under phpBB's rules when the forum is removed from the selection.
- **The question does not follow the topic title.** Editing the topic title later keeps the poll question as it was when the topic was posted, and the votes.

## Permissions

- Settings: administrators with `a_board`.
- Voting (`f_vote`), changing a vote (`f_votechg` and the template option) and moderation of the topic stay phpBB's.

## Disable and delete data

- Disabling stops the polls of new topics; existing polls stay.
- Deleting the data removes the settings (`bryxfr_autopolls_*`) and the ACP module. Polls already posted stay.

## Notes

- Version 1.0.10 renamed the settings from `hs_feature_autopolls_*` to `bryxfr_autopolls_*`; the update keeps the saved values.
- No remote version check.
