<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\event;

/**
 * For the listeners that add their settings to General › Posting › Post settings.
 */
trait post_settings
{
	/**
	 * Adds a group of settings at the end of the page.
	 *
	 * @param \phpbb\event\data	$event		core.acp_board_config_edit_add
	 * @param string			$lang_set	Language file of the settings
	 * @param array				$vars		Legend, then the settings
	 * @return void
	 */
	protected function insert_post_settings($event, $lang_set, array $vars)
	{
		if ($event['mode'] !== 'post')
		{
			return;
		}

		$this->language->add_lang($lang_set, 'bryxfr/posttoolkit');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], $vars, array('before' => 'legend3'));
		$event['display_vars'] = $display_vars;
	}
}
