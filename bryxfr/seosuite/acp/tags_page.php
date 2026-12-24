<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\acp;

use bryxfr\seosuite\event\listener;
use bryxfr\seosuite\images;

/**
 * Settings of the tags, with the share image and the favicon sent as files
 */
class tags_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_SEOSUITE_TAGS_EXPLAIN';
	const SENDS_FILES = true;

	/** @var string End of the name of a file field, after the name of its setting */
	const FILE_FIELD = '_file';

	/** @var string End of the name of the box that deletes a file */
	const DELETE_FIELD = '_delete';

	/** @var images */
	protected $images;

	/** @var \phpbb\lock\flock Held until the end of the page while files are saved */
	protected $lock;

	/**
	 * {@inheritdoc}
	 */
	protected function load()
	{
		global $phpbb_container;

		parent::load();
		$this->images = $phpbb_container->get('bryxfr.seosuite.images');

		if ($this->request->server('REQUEST_METHOD') === 'POST' && !$this->request->is_set_post('submit'))
		{
			// PHP empties the form when the files exceed post_max_size
			$this->errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_FILE_POST_SIZE');
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_tags'							=> 'ACP_BRYXFR_SEOSUITE_SETTINGS',
			listener::CONFIG_PREFIX . 'opengraph'	=> $this->yes_no('ACP_BRYXFR_SEOSUITE_OPENGRAPH'),
			listener::CONFIG_PREFIX . 'jsonld'		=> $this->yes_no('ACP_BRYXFR_SEOSUITE_JSONLD'),

			'legend_images'							=> 'ACP_BRYXFR_SEOSUITE_IMAGES',
			listener::CONFIG_PREFIX . 'image'		=> $this->file('image'),
			listener::CONFIG_PREFIX . 'favicon'		=> $this->file('favicon'),
		);
	}

	/**
	 * Setting that holds a file.
	 *
	 * @param string $kind Key of images::KINDS
	 * @return array
	 */
	protected function file($kind)
	{
		$limits = images::KINDS[$kind];
		$lang = 'ACP_BRYXFR_SEOSUITE_' . strtoupper($kind);

		return array(
			'lang'		=> $lang,
			'type'		=> 'custom',
			'function'	=> array($this, 'file_field'),
			'params'	=> array('{KEY}', $kind),
			'explain'	=> $this->language->lang($lang . '_EXPLAIN', get_formatted_filesize($limits['max_bytes']), $limits['max_side']),
		);
	}

	/**
	 * Field of a file: the image in use, a box to delete it and the file to send.
	 *
	 * @param string $name	Name of the setting
	 * @param string $kind	Key of images::KINDS
	 * @return string
	 */
	public function file_field($name, $kind)
	{
		$html = '';
		$url = utf8_htmlspecialchars(images::url($this->images->current($kind)));

		if ($url !== '')
		{
			$html .= '<img src="' . $url . '" alt="" style="max-width: 100%; max-height: ' . ($kind === 'favicon' ? 64 : 160) . 'px;" /><br />';
			$html .= '<label><input type="checkbox" class="radio" name="' . $name . self::DELETE_FIELD . '" value="1" /> ' . $this->language->lang('ACP_BRYXFR_SEOSUITE_FILE_DELETE') . '</label><br />';
		}

		return $html . '<input type="file" id="' . $name . '" name="' . $name . self::FILE_FIELD . '" accept=".' . implode(',.', images::KINDS[$kind]['extensions']) . '" />';
	}

	/**
	 * Gives the settings that hold a file their value, which never comes from the form.
	 *
	 * {@inheritdoc}
	 */
	protected function receive(array &$values)
	{
		global $phpbb_container;

		$this->lock = $this->images->lock($phpbb_container->get('cache.driver'), $phpbb_container->get('dbal.conn'));

		foreach (array_keys(images::KINDS) as $kind)
		{
			$name = listener::CONFIG_PREFIX . $kind;

			if (isset($values[$name]))
			{
				$values[$name] = $this->received_file($name, $kind);
			}
		}

		if ($this->errors)
		{
			// Nothing is saved: a file received with a refused one is not kept
			$this->images->clean();
		}
	}

	/**
	 * New value of a setting that holds a file: the file sent, nothing when it is deleted, otherwise the one in use.
	 *
	 * @param string $name	Name of the setting
	 * @param string $kind	Key of images::KINDS
	 * @return string
	 */
	protected function received_file($name, $kind)
	{
		if ($this->images->is_sent($name . self::FILE_FIELD))
		{
			$messages = array();
			$file = $this->images->store($kind, $name . self::FILE_FIELD, $messages);

			foreach ($messages as $message)
			{
				$this->errors[] = $this->language->lang('ACP_BRYXFR_SEOSUITE_' . strtoupper($kind)) . $this->language->lang('COLON') . ' ' . $message;
			}

			return $file;
		}

		return $this->request->variable($name . self::DELETE_FIELD, 0) ? '' : $this->images->current($kind);
	}

	/**
	 * The files replaced or deleted go once the settings no longer name them.
	 *
	 * {@inheritdoc}
	 */
	protected function save(array $values)
	{
		parent::save($values);
		$this->images->clean();
	}
}
