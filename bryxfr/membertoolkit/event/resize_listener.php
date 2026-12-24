<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use bryxfr\membertoolkit\avatars\resizer;
use bryxfr\membertoolkit\features;

/**
 * Uploaded avatars scaled down and cleaned before phpBB checks their dimensions.
 *
 * phpBB checks the dimensions and the final size of an uploaded avatar when it moves the file into the avatar folder,
 * that is after core.avatar_driver_upload_move_file_before. The file is processed in place during this event, so
 * phpBB then reads the new dimensions. Avatars sent from a URL (remote upload) follow the same path.
 */
class resize_listener implements EventSubscriberInterface
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var int|null Avatar file size limit of the board while it is raised for an upload, in bytes */
	protected $board_filesize;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\language\language	$language
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\language\language $language)
	{
		$this->config = $config;
		$this->language = $language;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup_after'							=> 'raise_upload_limit',
			'core.acp_board_config_edit_add'				=> 'restore_board_filesize',
			'core.avatar_driver_upload_move_file_before'	=> 'process_avatar',
		);
	}

	/**
	 * A photo sent as avatar is often heavier than the avatar size limit of the board, which phpBB and the browser
	 * (MAX_FILE_SIZE of the upload forms) check before anything else. The limit is raised in memory only, never saved,
	 * to the extension setting; process_avatar() then applies the board limit to the processed file, and the board
	 * settings page of the ACP gets the board value back.
	 *
	 * @return void
	 */
	public function raise_upload_limit()
	{
		if (!$this->is_enabled())
		{
			return;
		}

		$limit = 1024 * max(0, min(resizer::MAX_UPLOAD_KIB, (int) $this->config[features::RESIZE . '_max_upload']));
		$board_limit = (int) $this->config['avatar_filesize'];

		// A board limit of 0 means no limit.
		if ($board_limit === 0 || $limit <= $board_limit)
		{
			return;
		}

		$this->board_filesize = $board_limit;
		$this->config['avatar_filesize'] = $limit;
	}

	/**
	 * Avatars are processed unless the administrator turned it off or the server lacks GD.
	 *
	 * @return bool
	 */
	protected function is_enabled()
	{
		return $this->config[features::RESIZE] && resizer::is_available();
	}

	/**
	 * Board avatar size limit put back for the rest of the request. The ACP reads the board settings after the event that
	 * calls this method: they must hold the saved limit.
	 *
	 * @return int|null The board limit, or null when it was not raised
	 */
	public function restore_board_filesize()
	{
		$limit = $this->board_filesize;

		if ($limit !== null)
		{
			$this->config['avatar_filesize'] = $limit;
			$this->board_filesize = null;
		}

		return $limit;
	}

	/**
	 * Uploaded avatar scaled down to the board maximum and cleaned of its metadata.
	 *
	 * An image that cannot be processed (too large for the server, animated) is left as received, and phpBB applies
	 * its own checks to it. An image whose metadata cannot be removed, or with a crafted header, is refused.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function process_avatar($event)
	{
		if (!$this->is_enabled())
		{
			return;
		}

		$file = $event['file'];
		$path = ($file instanceof \phpbb\files\filespec) ? (string) $file->get('filename') : '';

		if (!empty($event['error']) || $path === '' || !empty($file->error) || !is_file($path))
		{
			return;
		}

		$info = @getimagesize($path);

		// phpBB has no WebP avatar, but only says so once the file has taken the place of the current avatar
		if ($info && $info[2] === IMAGETYPE_WEBP)
		{
			$this->refuse($event, $this->language->lang('IMAGE_FILETYPE_MISMATCH', 'webp', $file->get('extension')));

			return;
		}

		$result = resizer::from_config($this->config)->process(
			$path,
			(int) $this->config['avatar_max_width'],
			(int) $this->config['avatar_max_height'],
			(bool) $this->config[features::RESIZE . '_strip']
		);

		if ($result === resizer::REFUSED)
		{
			$this->language->add_lang('avatars', 'bryxfr/membertoolkit');
			$this->refuse($event, 'BRYXFR_MTK_RESIZE_REFUSED');

			return;
		}

		$this->check_board_filesize($event, $path);
	}

	/**
	 * Stops the upload: the current avatar stays.
	 *
	 * @param \phpbb\event\data	$event
	 * @param string			$message	Text or language key
	 * @return void
	 */
	protected function refuse($event, $message)
	{
		$this->restore_board_filesize();

		$error = $event['error'];
		$error[] = $message;
		$event['error'] = $error;
	}

	/**
	 * When the limit was raised for this upload, the board limit applies to the processed file.
	 *
	 * @param \phpbb\event\data	$event
	 * @param string			$path	Processed file
	 * @return void
	 */
	protected function check_board_filesize($event, $path)
	{
		$limit = $this->restore_board_filesize();

		if (!$limit)
		{
			return;
		}

		clearstatcache(true, $path);

		if ((int) @filesize($path) > $limit)
		{
			$size = get_formatted_filesize($limit, false);
			$error = $event['error'];
			$error[] = $this->language->lang('AVATAR_WRONG_FILESIZE', $size['value'], $size['unit']);
			$event['error'] = $error;
		}
	}
}
