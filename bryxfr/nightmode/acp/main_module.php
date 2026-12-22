<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\nightmode\acp;

use bryxfr\nightmode\preference;

/**
 * ACP module: appearance of the board for those who have not chosen one
 */
class main_module extends settings_page
{
	const INTRO = 'ACP_BRYXFR_NIGHTMODE_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function load()
	{
		parent::load();

		// Names of the appearances, the same as in the UCP
		$this->language->add_lang('common', 'bryxfr/nightmode');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_appearance'				=> 'ACP_BRYXFR_NIGHTMODE_APPEARANCE',
			preference::CONFIG_DEFAULT	=> array(
				'lang'		=> 'ACP_BRYXFR_NIGHTMODE_DEFAULT',
				'validate'	=> 'int:' . preference::LIGHT . ':' . preference::AUTO,
				'type'		=> 'select',
				'function'	=> array($this, 'options'),
			),
		);
	}

	/**
	 * Choices of the default appearance.
	 *
	 * @param int $selected
	 * @return string
	 */
	public function options($selected)
	{
		return preference::options($this->language, (int) $selected);
	}
}
