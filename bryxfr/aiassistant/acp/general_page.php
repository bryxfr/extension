<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\acp;

use bryxfr\aiassistant\api\models;
use bryxfr\aiassistant\settings;

/**
 * General settings: on or off, API key, model, spending limit and instructions.
 */
class general_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_AIASSISTANT_GENERAL_EXPLAIN';

	/** Name of the field of the instructions, which phpBB keeps apart from its other settings */
	const INSTRUCTIONS = 'instructions';

	/** Names of the fields of the API key, which never goes back to the page */
	const KEY = 'api_key';
	const DELETE_KEY = 'delete_api_key';

	/** @var settings */
	protected $store;

	/** @var string Instructions, escaped */
	protected $instructions;

	/** @var string New API key, empty to keep the current one */
	protected $new_key = '';

	/** @var bool Whether to delete the saved API key */
	protected $delete_key = false;

	/**
	 * {@inheritdoc}
	 */
	protected function load()
	{
		global $phpbb_container;

		parent::load();

		$this->store = $phpbb_container->get('bryxfr.aiassistant.settings');
		$this->instructions = $this->request->is_set_post('submit')
			? trim($this->request->variable(self::INSTRUCTIONS, '', true))
			: utf8_htmlspecialchars($this->store->instructions());

		if ($this->store->file_key() === '')
		{
			$this->new_key = trim($this->request->variable(self::KEY, '', true));
			$this->delete_key = $this->new_key === '' && $this->request->variable(self::DELETE_KEY, false);
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_general'						=> 'ACP_BRYXFR_AIASSISTANT_GENERAL',
			settings::PREFIX . 'enabled'			=> $this->yes_no('ACP_BRYXFR_AIASSISTANT_ENABLED'),
			settings::PREFIX . 'monthly_limit'		=> $this->number('ACP_BRYXFR_AIASSISTANT_MONTHLY_LIMIT', 1, 10000, ' $'),

			'legend_model'							=> 'ACP_BRYXFR_AIASSISTANT_MODEL',
			settings::PREFIX . 'model'				=> array(
				'lang'		=> 'ACP_BRYXFR_AIASSISTANT_MODEL',
				'validate'	=> 'string',
				'type'		=> 'select',
				'function'	=> array($this, 'model_options'),
			),
			settings::PREFIX . 'custom_model'		=> $this->short_text('ACP_BRYXFR_AIASSISTANT_CUSTOM_MODEL', 40, 100),
			settings::PREFIX . 'custom_input'		=> $this->short_text('ACP_BRYXFR_AIASSISTANT_CUSTOM_INPUT', 8, 10, ' $'),
			settings::PREFIX . 'custom_output'		=> $this->short_text('ACP_BRYXFR_AIASSISTANT_CUSTOM_OUTPUT', 8, 10, ' $'),
		);
	}

	/**
	 * Options of the list of models.
	 *
	 * @param string $selected
	 * @return string HTML
	 */
	public function model_options($selected)
	{
		$options = '';

		foreach (models::LIST as $id => $model)
		{
			$options .= $this->option($id, $this->language->lang('ACP_BRYXFR_AIASSISTANT_MODEL_PRICE', $model['name'], amounts::format($this->language, $model['input']), amounts::format($this->language, $model['output'])), $selected);
		}

		return $options . $this->option(models::CUSTOM, $this->language->lang('ACP_BRYXFR_AIASSISTANT_MODEL_CUSTOM'), $selected);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function receive(array &$values)
	{
		global $phpbb_container;

		$prefix = settings::PREFIX;
		$model = $values[$prefix . 'model'];

		if (!isset(models::LIST[$model]) && $model !== models::CUSTOM)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_MODEL_INVALID');
		}

		foreach (array('custom_input', 'custom_output') as $name)
		{
			// Decimal point or comma
			$values[$prefix . $name] = str_replace(',', '.', trim($values[$prefix . $name]));
		}

		// Needed for the other model, checked anyway: all the fields are saved.
		$custom = $model === models::CUSTOM;
		$custom_model = $values[$prefix . 'custom_model'];

		if (($custom || $custom_model !== '') && !preg_match('/^[a-z0-9][a-z0-9.\-]*$/D', $custom_model))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_CUSTOM_MODEL_INVALID');
		}

		// Without its prices, the spending limit would not work.
		foreach (array('custom_input', 'custom_output') as $name)
		{
			$price = $values[$prefix . $name];

			if (($custom || $price !== '') && (!is_numeric($price) || $price <= 0))
			{
				$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_PRICE_INVALID', $this->language->lang('ACP_BRYXFR_AIASSISTANT_' . strtoupper($name)));
			}
		}

		if (settings::is_too_long($this->instructions, settings::MAX_INSTRUCTIONS))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS_TOO_LONG', settings::MAX_INSTRUCTIONS);
		}

		if ($this->new_key !== '' && !preg_match(settings::KEY_PATTERN, $this->new_key))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY_INVALID');
		}
		else if ($values[$prefix . 'enabled'] && $this->new_key === '' && ($this->delete_key || $this->store->api_key() === ''))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY_NEEDED');
		}

		// An administrator deleted the account of the assistant: a new one is created.
		if (!$this->errors && $values[$prefix . 'enabled'] && !$phpbb_container->get('bryxfr.aiassistant.account')->row() && !$phpbb_container->get('bryxfr.aiassistant.account_factory')->create())
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_NO_ACCOUNT');
		}
	}

	/**
	 * {@inheritdoc}
	 */
	protected function save(array $values)
	{
		global $phpbb_container;

		$this->store->set_instructions(html_entity_decode($this->instructions, ENT_QUOTES, 'UTF-8'));

		if ($this->new_key !== '' || $this->delete_key)
		{
			$this->store->save_key($this->new_key);
		}

		if (!$values[settings::PREFIX . 'enabled'])
		{
			$phpbb_container->get('bryxfr.aiassistant.jobs')->cancel_waiting();
		}

		parent::save($values);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function display(array $settings, array $values)
	{
		global $phpbb_container;

		$template = $phpbb_container->get('template');

		$template->assign_block_vars('bryxfr_sections', array(
			'TITLE'	=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY'),
		));
		$template->assign_block_vars('bryxfr_sections.settings', array(
			'KEY'		=> self::KEY,
			'TITLE'		=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY'),
			'EXPLAIN'	=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY' . ($this->store->file_key() !== '' ? '_FILE' : '') . '_EXPLAIN'),
			'CONTENT'	=> $this->key_field(),
		));

		parent::display($settings, $values);

		$template->assign_block_vars('bryxfr_sections', array(
			'TITLE'	=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS'),
		));
		$template->assign_block_vars('bryxfr_sections.settings', array(
			'KEY'		=> self::INSTRUCTIONS,
			'TITLE'		=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS'),
			'EXPLAIN'	=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS_EXPLAIN'),
			'CONTENT'	=> '<textarea id="' . self::INSTRUCTIONS . '" name="' . self::INSTRUCTIONS . '" rows="6" cols="60" maxlength="' . settings::MAX_INSTRUCTIONS . '">' . $this->instructions . '</textarea>',
		));
	}

	/**
	 * Field of the API key, always empty: the page only says whether there is a key.
	 *
	 * @return string HTML
	 */
	protected function key_field()
	{
		if ($this->store->file_key() !== '')
		{
			return '<strong id="' . self::KEY . '">' . $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY_FILE') . '</strong>';
		}

		$field = '<input id="' . self::KEY . '" type="password" name="' . self::KEY . '" value="" size="40" maxlength="255" autocomplete="off" />';

		if (!$this->store->has_saved_key())
		{
			return $field;
		}

		$state = $this->store->api_key() !== '' ? 'ACP_BRYXFR_AIASSISTANT_KEY_SAVED' : 'ACP_BRYXFR_AIASSISTANT_KEY_UNREADABLE';

		return '<strong>' . $this->language->lang($state) . '</strong><br />' . $field
			. '<br /><label><input type="checkbox" class="radio" name="' . self::DELETE_KEY . '" value="1" /> ' . $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY_DELETE') . '</label>';
	}

	/**
	 * Option of a list.
	 *
	 * @param string $value
	 * @param string $label
	 * @param string $selected
	 * @return string HTML
	 */
	protected function option($value, $label, $selected)
	{
		return '<option value="' . $value . '"' . ($value === $selected ? ' selected="selected"' : '') . '>' . $label . '</option>';
	}

	/**
	 * Short text setting.
	 *
	 * @param string	$lang	Language key of the name; the explanation has the same one followed by _EXPLAIN
	 * @param int		$size	Width of the field
	 * @param int		$max	Longest value
	 * @param string	$append	HTML shown after the field
	 * @return array
	 */
	protected function short_text($lang, $size, $max, $append = '')
	{
		return array('lang' => $lang, 'validate' => 'string:0:' . (int) $max, 'type' => 'text:' . (int) $size . ':' . (int) $max, 'append' => $append);
	}
}
