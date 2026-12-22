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

	/** @var settings */
	protected $store;

	/** @var string Instructions, escaped */
	protected $instructions;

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

		if ($model === models::CUSTOM)
		{
			if (!preg_match('/^[a-z0-9][a-z0-9.\-]*$/D', $values[$prefix . 'custom_model']))
			{
				$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_CUSTOM_MODEL_INVALID');
			}

			// Without its prices, the spending limit would not work.
			foreach (array('custom_input', 'custom_output') as $name)
			{
				if (!is_numeric($values[$prefix . $name]) || $values[$prefix . $name] <= 0)
				{
					$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_PRICE_INVALID', $this->language->lang('ACP_BRYXFR_AIASSISTANT_' . strtoupper($name)));
				}
			}
		}

		if (utf8_strlen($this->instructions) > settings::MAX_INSTRUCTIONS)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_INSTRUCTIONS_TOO_LONG', settings::MAX_INSTRUCTIONS);
		}

		if ($values[$prefix . 'enabled'] && $this->store->api_key() === '')
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY_NEEDED');
		}

		// An administrator deleted the account of the assistant: a new one is created.
		if (!$this->errors && $values[$prefix . 'enabled'] && !$this->store->get('user_id') && !$phpbb_container->get('bryxfr.aiassistant.account_factory')->create())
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
		$is_set = $this->store->api_key() !== '';

		$template->assign_block_vars('bryxfr_sections', array(
			'TITLE'	=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY'),
		));
		$template->assign_block_vars('bryxfr_sections.settings', array(
			'KEY'		=> 'bryxfr_aiassistant_key',
			'TITLE'		=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY'),
			'EXPLAIN'	=> $this->language->lang('ACP_BRYXFR_AIASSISTANT_KEY_EXPLAIN'),
			'CONTENT'	=> '<strong id="bryxfr_aiassistant_key">' . $this->language->lang($is_set ? 'ACP_BRYXFR_AIASSISTANT_KEY_SET' : 'ACP_BRYXFR_AIASSISTANT_KEY_MISSING') . '</strong>'
				. ($is_set ? '' : '<pre>$' . settings::KEY_VARIABLE . ' = \'sk-ant-…\';</pre>'),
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
