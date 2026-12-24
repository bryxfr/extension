<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant;

use bryxfr\aiassistant\api\cipher;
use bryxfr\aiassistant\api\models;

/**
 * Settings of the extension, and the API key: the one of the config.php file of the board, or else the one saved from the
 * administration, encrypted with the password of the database, which only config.php holds.
 */
class settings
{
	/** Prefix of the configuration keys */
	const PREFIX = 'bryxfr_aiassistant_';

	/** Name of the variable of config.php that may hold the API key */
	const KEY_VARIABLE = 'bryxfr_aiassistant_key';

	/** Form of an API key. Once encrypted, the longest one still fits in a phpBB setting. */
	const KEY_PATTERN = '/^sk-ant-[A-Za-z0-9_\-]{10,140}$/D';

	/** Longest choice of forums, limited by the size of a phpBB setting */
	const MAX_LIST = 255;

	/** Longest instructions of the administrator, in characters */
	const MAX_INSTRUCTIONS = 4000;

	/** Longest description of the kinds of topics, in characters */
	const MAX_TOPICS = 500;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var \phpbb\config_php_file */
	protected $config_file;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\config\db_text				$config_text
	 * @param \phpbb\config_php_file			$config_file
	 * @param \phpbb\db\driver\driver_interface	$db
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\config\db_text $config_text, \phpbb\config_php_file $config_file, \phpbb\db\driver\driver_interface $db)
	{
		$this->config = $config;
		$this->config_text = $config_text;
		$this->config_file = $config_file;
		$this->db = $db;
	}

	/**
	 * Whether a text typed in a form is too long. The request gives it escaped: a quote takes the place of six characters.
	 *
	 * @param string	$text
	 * @param int		$max	In characters
	 * @return bool
	 */
	public static function is_too_long($text, $max)
	{
		return utf8_strlen(html_entity_decode($text, ENT_QUOTES, 'UTF-8')) > $max;
	}

	/**
	 * Value of a setting.
	 *
	 * @param string $name Name without its prefix
	 * @return string
	 */
	public function get($name)
	{
		return (string) $this->config[self::PREFIX . $name];
	}

	/**
	 * Changes a value the extension keeps for itself: phpBB does not cache it.
	 *
	 * @param string	$name	Name without its prefix
	 * @param mixed		$value
	 * @return void
	 */
	public function set($name, $value)
	{
		$this->config->set(self::PREFIX . $name, $value, false);
	}

	/**
	 * API key of the board.
	 *
	 * @return string Empty when there is none
	 */
	public function api_key()
	{
		$key = $this->file_key();

		return $key !== '' ? $key : cipher::decrypt($this->get('key'), $this->secret());
	}

	/**
	 * API key of config.php, used before the saved one.
	 *
	 * @return string Empty when config.php has none
	 */
	public function file_key()
	{
		$key = $this->config_file->get(self::KEY_VARIABLE);

		return is_string($key) ? trim($key) : '';
	}

	/**
	 * Whether the administration saved a key, even one that can no longer be read.
	 *
	 * @return bool
	 */
	public function has_saved_key()
	{
		return $this->get('key') !== '';
	}

	/**
	 * Saves the API key, encrypted.
	 *
	 * @param string $key Empty to delete the saved one
	 * @return void
	 */
	public function save_key($key)
	{
		$this->config->set(self::PREFIX . 'key', $key === '' ? '' : cipher::encrypt($key, $this->secret()));
		$this->end_pause();
	}

	/**
	 * Secret that encrypts the saved key.
	 *
	 * @return string
	 */
	protected function secret()
	{
		return (string) $this->config_file->get('dbpasswd');
	}

	/**
	 * Whether the assistant is turned on and has a key.
	 *
	 * @return bool
	 */
	public function ready()
	{
		return $this->get('enabled') && $this->api_key() !== '';
	}

	/**
	 * Whether the assistant is still turned on, read from the database: an administrator may have stopped it while an
	 * answer was being written.
	 *
	 * @return bool
	 */
	public function still_enabled()
	{
		$sql = 'SELECT config_value
			FROM ' . CONFIG_TABLE . "
			WHERE config_name = '" . $this->db->sql_escape(self::PREFIX . 'enabled') . "'";
		$result = $this->db->sql_query($sql);
		$enabled = (bool) $this->db->sql_fetchfield('config_value');
		$this->db->sql_freeresult($result);

		return $enabled;
	}

	/**
	 * When the assistant answers: a choice for all the forums, and the forums that have their own.
	 *
	 * @return array all (int) and forums (int[] by forum id), with the choices of the answers class
	 */
	public function answers()
	{
		$packed = $this->get('answers');

		// Empty while the migration that adds the setting has not run
		return answers::unpack($packed !== '' ? $packed : answers::pack_former($this->config, $this->db));
	}

	/**
	 * Model used for every request.
	 *
	 * @return array id, name, input and output: prices in dollars per million tokens
	 */
	public function model()
	{
		$id = $this->get('model');

		if (isset(models::LIST[$id]))
		{
			return array_merge(models::LIST[$id], array('id' => $id));
		}

		return array(
			'id'		=> $this->get('custom_model'),
			'name'		=> $this->get('custom_model'),
			'input'		=> (float) $this->get('custom_input'),
			'output'	=> (float) $this->get('custom_output'),
		);
	}

	/**
	 * Instructions of the administrator, added to every request.
	 *
	 * @return string
	 */
	public function instructions()
	{
		return $this->text('instructions');
	}

	/**
	 * Saves the instructions of the administrator.
	 *
	 * @param string $text
	 * @return void
	 */
	public function set_instructions($text)
	{
		$this->set_text('instructions', $text);
	}

	/**
	 * Kinds of topics the assistant answers when nobody calls it, as the administrator describes them.
	 *
	 * @return string Empty for every topic
	 */
	public function topics()
	{
		return $this->text('topics');
	}

	/**
	 * Saves the kinds of topics.
	 *
	 * @param string $text
	 * @return void
	 */
	public function set_topics($text)
	{
		$this->set_text('topics', $text);
	}

	/**
	 * Text of the administrator, with its emojis.
	 *
	 * @param string $name
	 * @return string
	 */
	protected function text($name)
	{
		return utf8_decode_ncr((string) $this->config_text->get(self::PREFIX . $name));
	}

	/**
	 * Saves a text of the administrator. The tables of phpBB do not take emojis as they are: they are saved as entities.
	 *
	 * @param string $name
	 * @param string $text
	 * @return void
	 */
	protected function set_text($name, $text)
	{
		$this->config_text->set(self::PREFIX . $name, utf8_encode_ucr($text));
	}

	/**
	 * Turns the assistant off and forgets its account, once an administrator has deleted it.
	 *
	 * @return void
	 */
	public function remove_account()
	{
		$this->config->set(self::PREFIX . 'enabled', 0);
		$this->config->set(self::PREFIX . 'user_id', 0);
	}

	/**
	 * Asks for a run of the background task.
	 *
	 * @param int $time When the task has something to do
	 * @return void
	 */
	public function wake($time)
	{
		if ($time < (int) $this->get('wake'))
		{
			$this->set('wake', $time);
		}
	}

	/**
	 * End of the pause that follows repeated failures, 0 when the assistant is not paused.
	 *
	 * @return int
	 */
	public function paused_until()
	{
		$until = (int) $this->get('pause_until');

		return $until > time() ? $until : 0;
	}

	/**
	 * Ends the pause: the reason of the failures is gone.
	 *
	 * @return void
	 */
	public function end_pause()
	{
		$this->set('failures', 0);
		$this->set('pause_until', 0);
		$this->wake(time());
	}
}
