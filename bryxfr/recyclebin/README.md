# Recycle Bin (bryxfr/recyclebin)

Keeps permanently deleted topics, posts, attachments, private messages and forums for a while, so an administrator can restore them.

## Requirements

- phpBB 3.3.19 or later (3.3.x), PHP 7.2 or later.
- The attachments folder (`upload_path`) must be writable: kept files go to `<upload_path>/recyclebin/<item>/`.

## Installation

1. Copy the extension to `ext/bryxfr/recyclebin/`.
2. ACP › Customise › Manage extensions: enable **Recycle Bin**.
3. ACP › Extensions › Recycle Bin: retention time (1 to 90 days, 30 by default).

## Behaviour

- Before phpBB deletes, the rows (and the rows of extension tables listed by phpBB) and the attachment files are copied. A file that cannot be copied stops the deletion: nothing is deleted, a critical log entry is written.
- Forums and categories deleted in the ACP (with their content when it is deleted too) are kept as one item.
- Restore puts the files back before the database changes are committed; any failure cancels everything and the item stays restorable. Counters and the search index are recounted afterwards.
- Only one action at a time on an item (restore, erase, automatic purge). An interrupted action is taken up again by the purge task.
- An interrupted forum deletion keeps only what was really deleted.
- The purge cron task erases items older than the retention time.

## Permissions and privacy

- Recycle Bin screen: administrators with `a_board`. Private messages: founders only, without their content.
- Deleted members are never kept. When a member account is deleted, the private messages kept for them are erased.
- The kept files are never served over HTTP: phpBB's `files/.htaccess`, plus a `.htaccess` denying all access and an empty `index.htm` in `<upload_path>/recyclebin`.

## Names

- Tables `phpbb_bryxfr_recyclebin` and `phpbb_bryxfr_recyclebin_rows`, settings `bryxfr_recyclebin_days` and `bryxfr_recyclebin_purge_last`, ACP module `ACP_BRYXFR_RECYCLEBIN`.

## Disable and delete data

- Disabling stops the copies; kept items stay until the data is deleted.
- Deleting the data removes the tables, the settings, the ACP module and every kept file and folder.

## Limits

- Very large deletions are copied and restored by batches of 500 rows; on shared hosting, a deletion of tens of thousands of posts may still reach the PHP time limit, as phpBB's own deletion would.
- No remote version check.
