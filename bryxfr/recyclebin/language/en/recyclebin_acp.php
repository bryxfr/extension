<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, array(
	'ACP_BRYXFR_RECYCLEBIN_EXPLAIN'		=> 'Everything that is permanently deleted (topics, posts, attachments, private messages, forums and categories) is kept here for %d days, then erased. Deleted members, and the posts deleted with their account, do not go through the recycle bin.',
	'ACP_BRYXFR_RECYCLEBIN_CONTENT'		=> 'Deleted items',
	'ACP_BRYXFR_RECYCLEBIN_ITEM'			=> 'Item',
	'ACP_BRYXFR_RECYCLEBIN_DELETED_BY'		=> 'Deleted by',
	'ACP_BRYXFR_RECYCLEBIN_PRUNED'			=> 'Automatic pruning',
	'ACP_BRYXFR_RECYCLEBIN_EXPIRES'		=> 'Will be erased on',
	'ACP_BRYXFR_RECYCLEBIN_COUNT'			=> array(1 => '%d item', 2 => '%d items'),
	'ACP_BRYXFR_RECYCLEBIN_RESTORE'		=> 'Restore',
	'ACP_BRYXFR_RECYCLEBIN_DELETE'			=> 'Erase',
	'ACP_BRYXFR_RECYCLEBIN_EMPTY'			=> 'The recycle bin is empty.',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_TOPIC'		=> 'Topic',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_POST'		=> 'Post',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_ATTACHMENT'	=> 'Attachment',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_PM'		=> 'Private messages',
	'ACP_BRYXFR_RECYCLEBIN_TYPE_FORUM'		=> 'Forum',
	'ACP_BRYXFR_RECYCLEBIN_PM_LABEL'		=> 'Private messages of %s',
	'ACP_BRYXFR_RECYCLEBIN_ITEM_LABEL'		=> '%1$s “%2$s”',
	'ACP_BRYXFR_RECYCLEBIN_RESTORE_CONFIRM'	=> 'Are you sure you want to restore this item: %s?',
	'ACP_BRYXFR_RECYCLEBIN_RESTORE_MERGED'	=> 'The topic of this post has been merged since: the post will go into the topic “%1$s” (forum “%2$s”).',
	'ACP_BRYXFR_RECYCLEBIN_DELETE_CONFIRM'	=> 'Are you sure you want to permanently erase this item: %s? This cannot be undone.',
	'ACP_BRYXFR_RECYCLEBIN_RESTORED'		=> 'The item has been restored.',
	'ACP_BRYXFR_RECYCLEBIN_LEFT'			=> array(1 => '%d item no longer has its place on the board, as its topic, its post or its forum no longer exists: it stays in the recycle bin.', 2 => '%d items no longer have their place on the board, as their topic, their post or their forum no longer exists: they stay in the recycle bin.'),
	'ACP_BRYXFR_RECYCLEBIN_RESTORE_FAILED'	=> 'The restoration failed: nothing was put back, the item stays in the recycle bin.',
	'ACP_BRYXFR_RECYCLEBIN_DELETED'		=> 'The item has been permanently erased.',
	'ACP_BRYXFR_RECYCLEBIN_NOT_FOUND'		=> 'This item is no longer in the recycle bin.',
	'ACP_BRYXFR_RECYCLEBIN_SETTINGS'		=> 'Retention',
	'ACP_BRYXFR_RECYCLEBIN_DAYS'			=> 'Retention period',
	'ACP_BRYXFR_RECYCLEBIN_DAYS_EXPLAIN'	=> 'From 1 to %d days. After that, items are permanently erased.',
	'BRYXFR_RECYCLEBIN_ERROR_PRESENT'		=> 'This item is already on the board.',
	'BRYXFR_RECYCLEBIN_ERROR_TOPIC'		=> 'The topic of this post no longer exists: restore the topic first.',
	'BRYXFR_RECYCLEBIN_ERROR_FORUM'		=> 'The forum of this item no longer exists: restore the forum first.',
	'BRYXFR_RECYCLEBIN_ERROR_FORUM_TYPE'	=> 'The forum of this item is now a category or a link: turn it back into a forum first.',
	'BRYXFR_RECYCLEBIN_ERROR_PARENT'		=> 'The post of this attachment no longer exists: restore the post first.',
	'BRYXFR_RECYCLEBIN_ERROR_RECIPIENT'	=> 'The member these private messages belong to no longer exists.',
	'ACP_BRYXFR_RECYCLEBIN_BUSY'			=> 'This item is already being restored or erased.',
	'ACP_BRYXFR_RECYCLEBIN_DATA_INVALID'	=> 'The data kept for this item cannot be read: it cannot be restored.',
	'ACP_BRYXFR_RECYCLEBIN_RESTORE_FILES_FAILED'	=> 'The attachments could not be put back: nothing was restored, the item stays in the recycle bin.',
	'ACP_BRYXFR_RECYCLEBIN_RESYNC_FAILED'	=> 'Recounting failed: use “Resynchronise statistics” on the front page of the Administration Control Panel.',
	'ACP_BRYXFR_RECYCLEBIN_EXTENSION_ROWS_SKIPPED'	=> array(1 => '%d row of an extension table was not restored.', 2 => '%d rows of extension tables were not restored.'),
	'ACP_BRYXFR_RECYCLEBIN_DELETED_FILES_LEFT'	=> 'The item was erased, but some of its files could not be deleted from the recycle bin folder.',
));
