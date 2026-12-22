<?php
/**
 *
 * SEO Meta. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seometa\event;

use bryxfr\seometa\images;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Settings of the extension in ACP › General › Board settings, with the share image sent as a file.
 */
class acp_listener implements EventSubscriberInterface
{
	/** @var string Setting of the share image, also the kind of its check */
	const IMAGE = listener::CONFIG_PREFIX . 'image';

	/** @var string File field of the share image */
	const FILE_FIELD = 'bryxfr_seometa_file';

	/** @var string Box that deletes the share image */
	const DELETE_FIELD = 'bryxfr_seometa_delete';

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
			'core.validate_config_variable'		=> 'receive_image',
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

		$this->language->add_lang('acp_seometa', 'bryxfr/seometa');

		if (!$event['submit'])
		{
			// phpBB saves the settings after the image: the one it replaced is deleted at the next display
			$this->images->clean(array((string) $this->config[self::IMAGE]));
		}

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_seometa'						=> 'ACP_BRYXFR_SEOMETA',
			listener::CONFIG_PREFIX . 'opengraph'		=> array('lang' => 'ACP_BRYXFR_SEOMETA_OPENGRAPH', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			listener::CONFIG_PREFIX . 'jsonld'			=> array('lang' => 'ACP_BRYXFR_SEOMETA_JSONLD', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			self::IMAGE									=> array(
				'lang'			=> 'ACP_BRYXFR_SEOMETA_IMAGE',
				'validate'		=> self::IMAGE,
				'type'			=> 'custom',
				'function'		=> array($this, 'image_field'),
				'explain'		=> true,
				'lang_explain'	=> $this->language->lang('ACP_BRYXFR_SEOMETA_IMAGE_EXPLAIN', get_formatted_filesize(images::MAX_BYTES), images::MAX_SIDE),
			),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Field of the share image: the current image, a box to delete it and the file to send.
	 *
	 * The form of phpBB sends no file by itself: its encoding is changed once a file is chosen.
	 *
	 * @param string $value	Current value
	 * @param string $key	Name of the setting
	 * @return string
	 */
	public function image_field($value, $key)
	{
		$html = '<input type="hidden" name="config[' . $key . ']" value="" />';

		if ((string) $value !== '')
		{
			$url = utf8_htmlspecialchars(htmlspecialchars_decode(images::url($value), ENT_COMPAT));
			$html .= '<img src="' . $url . '" alt="" style="max-width: 100%; max-height: 160px;" /><br />';
			$html .= '<label><input type="checkbox" class="radio" name="' . self::DELETE_FIELD . '" value="1" /> ' . $this->language->lang('ACP_BRYXFR_SEOMETA_IMAGE_DELETE') . '</label><br />';
		}

		return $html . '<input type="file" class="inputbox autowidth" id="' . $key . '" name="' . self::FILE_FIELD . '" accept="' . implode(',', array_unique(images::TYPES)) . '" onchange="this.form.enctype = \'multipart/form-data\';" />';
	}

	/**
	 * Gives the setting its value: the sent file, nothing when the image is deleted, otherwise the saved value. The
	 * value of the form is never used.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function receive_image($event)
	{
		if ($event['config_definition']['validate'] !== self::IMAGE)
		{
			return;
		}

		$cfg_array = $event['cfg_array'];
		$error = $event['error'];
		$value = (string) $this->config[self::IMAGE];

		if ($this->request->is_set_post('submit') && !$error && check_form_key('acp_board'))
		{
			if ($this->images->is_sent(self::FILE_FIELD))
			{
				$name = $this->images->store(self::FILE_FIELD, $error);
				$value = ($name !== '') ? $name : $value;
			}
			else if ($this->request->variable(self::FILE_FIELD, '') !== '')
			{
				// Only the name of the file came: the encoding of the form was not changed
				$error[] = $this->language->lang('ACP_BRYXFR_SEOMETA_IMAGE_SCRIPT');
			}
			else if ($this->request->variable(self::DELETE_FIELD, 0))
			{
				$value = '';
			}
		}
		else if (!$this->request->is_set_post('submit') && $this->request->server('REQUEST_METHOD') === 'POST')
		{
			// PHP empties the form when the file exceeds post_max_size
			$error[] = $this->language->lang('ACP_BRYXFR_SEOMETA_IMAGE_POST_SIZE');
		}

		$cfg_array[self::IMAGE] = $value;
		$event['cfg_array'] = $cfg_array;
		$event['error'] = $error;
	}
}
