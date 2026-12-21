<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements\acp;

use bryxfr\advertisements\slots;

/**
 * ACP module: account, audience and the advertisement of each place.
 */
class main_module
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_advertisements';

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/**
	 * Main ACP module
	 *
	 * @param int		$id
	 * @param string	$mode
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		$this->config = $phpbb_container->get('config');
		$this->language = $phpbb_container->get('language');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');

		/** @var slots $store */
		$store = $phpbb_container->get('bryxfr.advertisements.slots');

		$this->language->add_lang(array('common', 'acp_advertisements'), 'bryxfr/advertisements');
		$this->tpl_name = 'acp_bryxfr_advertisements';
		$this->page_title = 'ACP_BRYXFR_ADVERTISEMENTS_SETTINGS';
		add_form_key(self::FORM_KEY);

		$prefix = slots::CONFIG_PREFIX;
		$values = array(
			'enabled'		=> (int) $this->config[$prefix . 'enabled'],
			'client'		=> (string) $this->config[$prefix . 'client'],
			'members'		=> (int) $this->config[$prefix . 'members'],
			'hide_groups'	=> array_filter(array_map('intval', explode(',', (string) $this->config[$prefix . 'hide_groups']))),
			'list_every'	=> (int) $this->config[$prefix . 'list_every'],
			'adblock'		=> (int) $this->config[$prefix . 'adblock'],
			'stats'			=> (int) $this->config[$prefix . 'stats'],
		);
		$places = $store->get();
		$errors = array();

		if ($this->request->is_set_post('reset_stats'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			foreach (array_keys(slots::PLACES) as $place)
			{
				$this->config->set($prefix . 'views_' . $place, 0, false);
				$this->config->set($prefix . 'clicks_' . $place, 0, false);
			}

			$user = $phpbb_container->get('user');
			$phpbb_container->get('log')->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_ADVERTISEMENTS_STATS_RESET');
			trigger_error($this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_STATS_RESET_DONE') . adm_back_link($this->u_action));
		}
		else if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$values = array(
				'enabled'		=> $this->request->variable('enabled', 0) ? 1 : 0,
				'client'		=> trim($this->request->variable('client', '')),
				'members'		=> $this->request->variable('members', 0) ? 1 : 0,
				'hide_groups'	=> array_filter(array_map('intval', $this->request->variable('hide_groups', array(0)))),
				'list_every'	=> $this->request->variable('list_every', 5),
				'adblock'		=> $this->request->variable('adblock', 0) ? 1 : 0,
				'stats'			=> $this->request->variable('stats', 0) ? 1 : 0,
			);
			$places = $this->read_places($values['client'], $errors);

			if ($values['list_every'] < 1 || $values['list_every'] > 50)
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY_INVALID');
			}

			if (!$errors)
			{
				foreach ($values as $key => $value)
				{
					$this->config->set($prefix . $key, is_array($value) ? implode(',', $value) : $value);
				}
				$store->set($places);

				$user = $phpbb_container->get('user');
				$phpbb_container->get('log')->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_ADVERTISEMENTS_SETTINGS');
				trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		$this->assign($values, $places, $errors, $phpbb_container->get('dbal.conn'), $phpbb_container->get('group_helper'));
	}

	/**
	 * Reads and checks the posted places.
	 *
	 * @param string	$client	Publisher ID
	 * @param array		$errors
	 * @return array
	 */
	protected function read_places($client, array &$errors)
	{
		$places = array();
		$adsense = false;

		foreach (array_keys(slots::PLACES) as $place)
		{
			$name = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_PLACE_' . strtoupper($place));
			$slot = slots::blank();
			$source = $this->request->variable($place . '_source', 'none');
			$slot['source'] = in_array($source, slots::SOURCES, true) ? $source : 'none';

			foreach (array('unit', 'desktop', 'mobile', 'link') as $field)
			{
				$slot[$field] = trim($this->request->variable($place . '_' . $field, ''));
			}
			$slot['alt'] = utf8_substr(trim($this->request->variable($place . '_alt', '', true)), 0, 150);

			if ($slot['source'] === 'adsense')
			{
				$adsense = true;
				if (!slots::valid_unit($slot['unit']))
				{
					$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_UNIT_INVALID', $name);
				}
			}
			else if ($slot['source'] === 'image')
			{
				if (!slots::valid_url($slot['desktop'], true) || ($slot['mobile'] !== '' && !slots::valid_url($slot['mobile'], true)))
				{
					$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_IMAGE_INVALID', $name);
				}

				if ($slot['link'] !== '' && !slots::valid_url($slot['link'], false))
				{
					$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_LINK_INVALID', $name);
				}
			}

			$places[$place] = $slot;
		}

		if (($adsense || $client !== '') && !slots::valid_client($client))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_CLIENT_INVALID');
		}

		return $places;
	}

	/**
	 * Fills the form.
	 *
	 * @param array								$values
	 * @param array								$places
	 * @param array								$errors
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\group\helper				$group_helper
	 * @return void
	 */
	protected function assign(array $values, array $places, array $errors, \phpbb\db\driver\driver_interface $db, \phpbb\group\helper $group_helper)
	{
		$sql = 'SELECT group_id, group_name
			FROM ' . GROUPS_TABLE . "
			WHERE group_name <> 'BOTS'
			ORDER BY group_type DESC, group_name ASC";
		$result = $db->sql_query($sql);
		while ($row = $db->sql_fetchrow($result))
		{
			$this->template->assign_block_vars('bryxfr_ads_groups', array(
				'ID'		=> (int) $row['group_id'],
				'NAME'		=> $group_helper->get_name($row['group_name']),
				'SELECTED'	=> in_array((int) $row['group_id'], $values['hide_groups'], true),
			));
		}
		$db->sql_freeresult($result);

		foreach ($places as $place => $slot)
		{
			// Counters are dynamic settings, read from the database to show their last value
			$views = (int) $this->config[slots::CONFIG_PREFIX . 'views_' . $place];
			$clicks = (int) $this->config[slots::CONFIG_PREFIX . 'clicks_' . $place];

			$this->template->assign_block_vars('bryxfr_ads_places', array(
				'VIEWS'		=> $views,
				'CLICKS'	=> $clicks,
				'RATE'		=> $views ? $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_RATE', round(100 * $clicks / $views, 2)) : '',
				'PLACE'		=> $place,
				'NAME'		=> $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_PLACE_' . strtoupper($place)),
				'EXPLAIN'	=> $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_PLACE_' . strtoupper($place) . '_EXPLAIN'),
				'SOURCE'	=> $slot['source'],
				'UNIT'		=> $slot['unit'],
				'DESKTOP'	=> $slot['desktop'],
				'MOBILE'	=> $slot['mobile'],
				'LINK'		=> $slot['link'],
				'ALT'		=> $slot['alt'],
			));
		}

		$this->template->assign_vars(array(
			'BRYXFR_ADS_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_ADS_ENABLED'	=> $values['enabled'],
			'BRYXFR_ADS_CLIENT'		=> $values['client'],
			'BRYXFR_ADS_MEMBERS'	=> $values['members'],
			'BRYXFR_ADS_LIST_EVERY'	=> $values['list_every'],
			'BRYXFR_ADS_ADBLOCK'	=> $values['adblock'],
			'BRYXFR_ADS_STATS'		=> $values['stats'],
			'U_ACTION'				=> $this->u_action,
		));
	}
}
