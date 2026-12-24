<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit;

/**
 * Settings of the WYSIWYG editor (SCEditor) given to the posting page.
 */
class editor
{
	/** @var array Texts of SCEditor, keyed by their English text, with the suffix of their language key */
	const LOCALE = array(
		'Bold'						=> 'BOLD',
		'Italic'					=> 'ITALIC',
		'Underline'					=> 'UNDERLINE',
		'Strikethrough'				=> 'STRIKE',
		'Subscript'					=> 'SUBSCRIPT',
		'Superscript'				=> 'SUPERSCRIPT',
		'Align left'				=> 'LEFT',
		'Center'					=> 'CENTER',
		'Align right'				=> 'RIGHT',
		'Justify'					=> 'JUSTIFY',
		'Font Name'					=> 'FONT',
		'Font Size'					=> 'SIZE',
		'Font Color'				=> 'COLOR',
		'Remove Formatting'			=> 'REMOVE_FORMAT',
		'Bullet list'				=> 'BULLET_LIST',
		'Numbered list'				=> 'NUMBERED_LIST',
		'Insert a table'			=> 'TABLE',
		'Rows:'						=> 'ROWS',
		'Cols:'						=> 'COLS',
		'Insert a horizontal rule'	=> 'HR',
		'Code'						=> 'CODE',
		'Insert a Quote'			=> 'QUOTE',
		'Insert an image'			=> 'IMAGE',
		'Width (optional):'			=> 'WIDTH',
		'Height (optional):'		=> 'HEIGHT',
		'Insert a link'				=> 'LINK',
		'Unlink'					=> 'UNLINK',
		'URL:'						=> 'URL',
		'Description (optional):'	=> 'TEXT',
		'Insert an email'			=> 'EMAIL',
		'E-mail:'					=> 'EMAIL_ADDRESS',
		'Insert'					=> 'INSERT',
		'View source'				=> 'SOURCE',
		'Maximize'					=> 'MAXIMIZE',
		'More'						=> 'MORE',
	);

	/** @var array Sizes of [size] offered by phpBB, in percent, with their language key */
	const SIZES = array(
		50	=> 'FONT_TINY',
		85	=> 'FONT_SMALL',
		100	=> 'FONT_NORMAL',
		150	=> 'FONT_LARGE',
		200	=> 'FONT_HUGE',
	);

	/** @var array Values of the BBCodes of the box offered as a list by their toolbar button */
	const CHOICES = array(
		'fx'		=> array('glow', 'shadow', 'outline', 'blur', 'fade', 'fliph', 'flipv'),
		'scroll'	=> array('left', 'up'),
		'float'		=> array('left', 'right'),
		'dir'		=> array('ltr', 'rtl'),
		'box'		=> array('info', 'success', 'warning', 'error'),
	);

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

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
	 * Settings of the editor, read by its script.
	 *
	 * @param array $codes	BBCodes of the box offered to the user: name => group, label, open and close texts
	 * @param array $known	Names of the BBCodes of the box that the board renders
	 * @param array $valued	Names of the BBCodes made by the board that take a value
	 * @return array
	 */
	public function settings(array $codes, array $known, array $valued = array())
	{
		$this->language->add_lang('editor', 'bryxfr/posttoolkit');

		$locale = array();
		foreach (self::LOCALE as $text => $key)
		{
			$locale[$text] = $this->language->lang('BRYXFR_POSTTOOLKIT_ED_' . $key);
		}

		$groups = array();
		foreach (definitions::GROUPS as $group)
		{
			$groups[$group] = $this->language->lang('BRYXFR_POSTTOOLKIT_GROUP_' . strtoupper($group));
		}

		$max_size = (int) $this->config['max_post_font_size'];
		$sizes = array();
		foreach (self::SIZES as $size => $key)
		{
			if (!$max_size || $size <= $max_size)
			{
				$sizes[] = array($size, $this->language->lang($key));
			}
		}

		$choices = array();
		foreach (self::CHOICES as $name => $values)
		{
			foreach ($values as $value)
			{
				$choices[$name][] = array($value, $this->language->lang('BRYXFR_POSTTOOLKIT_ED_' . strtoupper($name . '_' . $value)));
			}
		}

		return array(
			'codes'		=> $codes,
			'choices'	=> $choices,
			'known'		=> array_values($known),
			'valued'	=> array_values($valued),
			'groups'	=> $groups,
			'sizes'		=> $sizes,
			'schemes'	=> array_map('trim', explode(',', strtolower($this->config['allowed_schemes_links']))),
			'locale'	=> $locale,
			'labels'	=> array(
				'spoiler'	=> $this->language->lang('BRYXFR_POSTTOOLKIT_SPOILER'),
				'hidden'	=> $this->language->lang('BRYXFR_POSTTOOLKIT_HIDDEN'),
				'offtopic'	=> $this->language->lang('BRYXFR_POSTTOOLKIT_OFFTOPIC'),
				'mod'		=> $this->language->lang('BRYXFR_POSTTOOLKIT_MOD'),
				'code'		=> $this->language->lang('BRYXFR_POSTTOOLKIT_ED_CODE'),
				'quote'		=> $this->language->lang('BRYXFR_POSTTOOLKIT_ED_QUOTE_LABEL'),
				'wrote'		=> $this->language->lang('BRYXFR_POSTTOOLKIT_ED_WROTE'),
				'meaning'	=> $this->language->lang('BRYXFR_POSTTOOLKIT_ED_MEANING'),
			),
		);
	}
}
