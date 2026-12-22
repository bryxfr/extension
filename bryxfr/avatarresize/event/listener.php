<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\avatarresize\event;

use bryxfr\avatarresize\resizer;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Uploaded avatars scaled down and cleaned before phpBB checks their dimensions.
 *
 * phpBB checks the dimensions and the final size of an uploaded avatar when it moves the file into the avatar folder,
 * that is after core.avatar_driver_upload_move_file_before. The file is processed in place during this event, so
 * phpBB then reads the new dimensions. Avatars sent from a URL (remote upload) follow the same path.
 */
class listener implements EventSubscriberInterface
{
	/** Prefix of the configuration keys. */
	public const CONFIG_PREFIX = 'bryxfr_avatarresize_';

	/** Bounds of the settings. */
	public const MIN_QUALITY = 50;
	public const MAX_QUALITY = 100;
	public const MIN_MEGAPIXELS = 1;
	public const MAX_MEGAPIXELS = 100;
	public const MAX_UPLOAD_KIB = 102400;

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
			'core.acp_board_config_edit_add'				=> 'add_acp_settings',
			'core.user_setup_after'							=> 'raise_upload_limit',
			'core.avatar_driver_upload_move_file_before'	=> 'process_avatar',
		);
	}

	/**
	 * ACP › Board configuration › Avatar settings: the settings of the extension.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		// The board settings are read after this event: they must hold the saved limit.
		$this->restore_board_filesize();

		if ($event['mode'] !== 'avatar')
		{
			return;
		}

		$this->language->add_lang('acp_avatarresize', 'bryxfr/avatarresize');

		// Settings of version 1.0.2, shown once its migration has added them.
		$has_switches = isset($this->config[self::CONFIG_PREFIX . 'enabled'], $this->config[self::CONFIG_PREFIX . 'thumbnails']);

		$vars = array(
			'legend_bryxfr_avatarresize'			=> 'ACP_BRYXFR_AVATARRESIZE',
		);

		if ($has_switches)
		{
			$vars[self::CONFIG_PREFIX . 'enabled'] = array('lang' => resizer::is_available() ? 'ACP_BRYXFR_AVATARRESIZE_ENABLED' : 'ACP_BRYXFR_AVATARRESIZE_ENABLED_NO_GD', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true);
		}

		$vars += array(
			self::CONFIG_PREFIX . 'strip'			=> array('lang' => 'ACP_BRYXFR_AVATARRESIZE_STRIP', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			self::CONFIG_PREFIX . 'max_upload'		=> array('lang' => 'ACP_BRYXFR_AVATARRESIZE_MAX_UPLOAD', 'validate' => 'int:0:' . self::MAX_UPLOAD_KIB, 'type' => 'number:0:' . self::MAX_UPLOAD_KIB, 'explain' => true, 'append' => ' ' . $this->language->lang('KIB')),
			self::CONFIG_PREFIX . 'quality'			=> array('lang' => 'ACP_BRYXFR_AVATARRESIZE_QUALITY', 'validate' => 'int:' . self::MIN_QUALITY . ':' . self::MAX_QUALITY, 'type' => 'number:' . self::MIN_QUALITY . ':' . self::MAX_QUALITY, 'explain' => true, 'append' => ' &percnt;'),
			self::CONFIG_PREFIX . 'max_megapixels'	=> array('lang' => 'ACP_BRYXFR_AVATARRESIZE_MAX_MEGAPIXELS', 'validate' => 'int:' . self::MIN_MEGAPIXELS . ':' . self::MAX_MEGAPIXELS, 'type' => 'number:' . self::MIN_MEGAPIXELS . ':' . self::MAX_MEGAPIXELS, 'explain' => true),
		);

		if ($has_switches)
		{
			$vars += array(
				'legend_bryxfr_avatarresize_thumbnails'	=> 'ACP_BRYXFR_AVATARRESIZE_LISTS',
				self::CONFIG_PREFIX . 'thumbnails'		=> array('lang' => 'ACP_BRYXFR_AVATARRESIZE_THUMBNAILS', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			);
		}

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], $vars, array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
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

		$limit = 1024 * max(0, min(self::MAX_UPLOAD_KIB, (int) $this->config[self::CONFIG_PREFIX . 'max_upload']));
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
	 * Avatars are processed unless the administrator turned it off or the server lacks GD. The setting is missing until
	 * the migration of version 1.0.2 has run: the feature is then on, as in the versions before.
	 *
	 * @return bool
	 */
	protected function is_enabled()
	{
		$setting = self::CONFIG_PREFIX . 'enabled';

		return (!isset($this->config[$setting]) || $this->config[$setting]) && resizer::is_available();
	}

	/**
	 * Board avatar size limit put back for the rest of the request.
	 *
	 * @return int|null The board limit, or null when it was not raised
	 */
	protected function restore_board_filesize()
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

		$resizer = new resizer(
			$this->setting('quality', self::MIN_QUALITY, self::MAX_QUALITY),
			$this->setting('max_megapixels', self::MIN_MEGAPIXELS, self::MAX_MEGAPIXELS) * 1000000
		);

		$result = $resizer->process($path, (int) $this->config['avatar_max_width'], (int) $this->config['avatar_max_height'], !empty($this->config[self::CONFIG_PREFIX . 'strip']));

		if ($result === resizer::REFUSED)
		{
			$this->restore_board_filesize();
			$this->language->add_lang('avatarresize', 'bryxfr/avatarresize');

			$error = $event['error'];
			$error[] = 'BRYXFR_AVATARRESIZE_REFUSED';
			$event['error'] = $error;

			return;
		}

		$this->check_board_filesize($event, $path);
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

	/**
	 * Integer setting of the extension, within its bounds.
	 *
	 * @param string	$name	Setting name, without prefix
	 * @param int		$min	Smallest value
	 * @param int		$max	Largest value
	 * @return int
	 */
	protected function setting($name, $min, $max)
	{
		return max($min, min($max, (int) $this->config[self::CONFIG_PREFIX . $name]));
	}
}
