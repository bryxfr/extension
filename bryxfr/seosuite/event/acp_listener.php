<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\event;

use bryxfr\seosuite\images;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Settings of the extension in ACP › General › Board settings, with the share image and the favicon sent as files.
 */
class acp_listener implements EventSubscriberInterface
{
	/** @var string Kind of check of the settings that hold a file */
	const VALIDATE = listener::CONFIG_PREFIX . 'file';

	/** @var string End of the name of a file field, after the name of its setting */
	const FILE_FIELD = '_file';

	/** @var string End of the name of the box that deletes a file */
	const DELETE_FIELD = '_delete';

	/** @var images */
	protected $images;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/**
	 * Constructor
	 *
	 * @param images							$images
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 */
	public function __construct(images $images, \phpbb\config\config $config, \phpbb\language\language $language, \phpbb\request\request_interface $request)
	{
		$this->images = $images;
		$this->config = $config;
		$this->language = $language;
		$this->request = $request;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.acp_board_config_edit_add'	=> 'add_settings',
			'core.validate_config_variable'		=> 'receive_file',
		);
	}

	/**
	 * Adds the settings to the page.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_settings($event)
	{
		if ($event['mode'] !== 'settings')
		{
			return;
		}

		$this->language->add_lang('acp_seosuite', 'bryxfr/seosuite');

		if (!$event['submit'])
		{
			// phpBB saves the settings after the files: those they replaced are deleted at the next display
			$this->images->clean();
		}

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_seosuite'				=> 'ACP_BRYXFR_SEOSUITE',
			listener::CONFIG_PREFIX . 'opengraph'	=> array('lang' => 'ACP_BRYXFR_SEOSUITE_OPENGRAPH', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			listener::CONFIG_PREFIX . 'jsonld'		=> array('lang' => 'ACP_BRYXFR_SEOSUITE_JSONLD', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			listener::CONFIG_PREFIX . 'image'		=> $this->file_setting('image'),
			listener::CONFIG_PREFIX . 'favicon'		=> $this->file_setting('favicon'),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Definition of a setting that holds a file.
	 *
	 * @param string $kind Key of images::KINDS
	 * @return array
	 */
	protected function file_setting($kind)
	{
		$limits = images::KINDS[$kind];
		$name = 'ACP_BRYXFR_SEOSUITE_' . strtoupper($kind);

		return array(
			'lang'			=> $name,
			'validate'		=> self::VALIDATE,
			'type'			=> 'custom',
			'function'		=> array($this, 'file_field'),
			'params'		=> array('{CONFIG_VALUE}', '{KEY}', $kind),
			'explain'		=> true,
			'lang_explain'	=> $this->language->lang($name . '_EXPLAIN', get_formatted_filesize($limits['max_bytes']), $limits['max_side']),
		);
	}

	/**
	 * Field of a file: the current image, a box to delete it and the file to send.
	 *
	 * The form of phpBB sends no file by itself: its encoding is changed once a file is chosen.
	 *
	 * @param string $value	Current value
	 * @param string $key	Name of the setting
	 * @param string $kind	Key of images::KINDS
	 * @return string
	 */
	public function file_field($value, $key, $kind)
	{
		$html = '<input type="hidden" name="config[' . $key . ']" value="" />';
		$url = utf8_htmlspecialchars(images::url((string) $value));

		if ($url !== '')
		{
			$html .= '<img src="' . $url . '" alt="" style="max-width: 100%; max-height: ' . ($kind === 'favicon' ? 64 : 160) . 'px;" /><br />';
			$html .= '<label><input type="checkbox" class="radio" name="' . $key . self::DELETE_FIELD . '" value="1" /> ' . $this->language->lang('ACP_BRYXFR_SEOSUITE_FILE_DELETE') . '</label><br />';
		}

		return $html . '<input type="file" class="inputbox autowidth" id="' . $key . '" name="' . $key . self::FILE_FIELD . '" accept=".' . implode(',.', images::KINDS[$kind]['extensions']) . '" onchange="this.form.enctype = \'multipart/form-data\';" />';
	}

	/**
	 * Gives a setting its value: the sent file, nothing when the image is deleted, otherwise the saved value. The value
	 * of the form is never used.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function receive_file($event)
	{
		if ($event['config_definition']['validate'] !== self::VALIDATE)
		{
			return;
		}

		$key = $event['config_name'];
		$kind = substr($key, strlen(listener::CONFIG_PREFIX));
		$cfg_array = $event['cfg_array'];
		$error = $event['error'];
		$value = $this->images->current($kind);

		if ($this->request->is_set_post('submit') && !$error && check_form_key('acp_board'))
		{
			$messages = array();

			if ($this->images->is_sent($key . self::FILE_FIELD))
			{
				$name = $this->images->store($kind, $key . self::FILE_FIELD, $messages);
				$value = ($name !== '') ? $name : $value;
			}
			else if ($this->request->variable($key . self::FILE_FIELD, '') !== '')
			{
				// Only the name of the file came: the encoding of the form was not changed
				$messages[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_FILE_SCRIPT');
			}
			else if ($this->request->variable($key . self::DELETE_FIELD, 0))
			{
				$value = '';
			}

			foreach ($messages as $message)
			{
				$error[] = $this->language->lang($event['config_definition']['lang']) . $this->language->lang('COLON') . ' ' . $message;
			}
		}
		else if (!$this->request->is_set_post('submit') && $this->request->server('REQUEST_METHOD') === 'POST')
		{
			// PHP empties the form when the files exceed post_max_size: one message for all the fields
			$error = array_unique(array_merge($error, array($this->language->lang('ACP_BRYXFR_SEOSUITE_FILE_POST_SIZE'))));
		}

		$cfg_array[$key] = $value;
		$event['cfg_array'] = $cfg_array;
		$event['error'] = $error;
	}
}
