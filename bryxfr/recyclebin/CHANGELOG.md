# Changelog

## 1.0.1

- The extension can only be enabled on phpBB 3.3.19 or later and PHP 7.2 or later (`ext.php` `is_enableable()`), as declared in `composer.json`; the `v100` migration already depends on phpBB 3.3.19.

## 1.0.0

- Recycle bin for permanently deleted content: topics, posts, attachments removed alone, private messages removed from a folder, and forums or categories deleted in the ACP. Rows of the extension tables listed by phpBB (`table_ary`) are kept too.
- Kept for 30 days by default (1 to 90 days, set in the ACP), then erased by an hourly cron task.
- Attachment files (and thumbnails) are copied to `<upload_path>/recyclebin/<item>/`, protected by a `.htaccess` denying all HTTP access and an empty `index.htm`. Each copy is checked; a file that cannot be copied cancels the deletion before phpBB erases anything, with a critical log entry.
- ACP › Extensions › Recycle Bin: list of the deleted items (newest first, 25 per page), Restore and Erase with phpBB's confirmation box, retention period. Private messages are listed for founders only, without their content.
- Restore puts the rows back with their original ids in a transaction, the files before the commit; any failure cancels everything and the item stays restorable. Authors whose account no longer exists are restored as guests under their username; forum, topic, user and statistics counters and the search index are recounted.
- Only one action at a time on an item (restore, erase, purge); an interrupted action or forum deletion is settled by the purge task after an hour.
- Deleted members are never kept; when an account is deleted, the private messages kept for that member are erased.
- Deleting the extension data removes the tables, the settings, the ACP module and every kept file and folder.
