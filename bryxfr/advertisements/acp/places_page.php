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

use bryxfr\advertisements\images;
use bryxfr\advertisements\slots;

/**
 * ACP page: account, audience and the advertisement of each place.
 */
class places_page
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_advertisements';

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var array Images of a place */
	const IMAGES = array('desktop', 'mobile');

	/** @var \phpbb\config\config */
	protected $config;

	/** @var images */
	protected $images;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/**
	 * Shows the page and handles its forms
	 *
	 * @return void
	 */
	public function main()
	{
		global $phpbb_container;

		$this->config = $phpbb_container->get('config');
		$this->images = $phpbb_container->get('bryxfr.advertisements.images');
		$this->language = $phpbb_container->get('language');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');

		/** @var slots $store */
		$store = $phpbb_container->get('bryxfr.advertisements.slots');

		$this->language->add_lang(array('common', 'acp_advertisements'), 'bryxfr/advertisements');
		$this->tpl_name = 'acp_bryxfr_advertisements';
		add_form_key(self::FORM_KEY);

		if ($this->request->is_set_post('submit'))
		{
			$lock = $this->images->lock($phpbb_container->get('cache.driver'));
		}

		$prefix = slots::CONFIG_PREFIX;
		$values = array(
			'enabled'		=> (int) $this->config[$prefix . 'enabled'],
			'client'		=> (string) $this->config[$prefix . 'client'],
			'members'		=> (int) $this->config[$prefix . 'members'],
			'hide_groups'	=> array_filter(array_map('intval', explode(',', (string) $this->config[$prefix . 'hide_groups']))),
			'list_every'	=> (int) $this->config[$prefix . 'list_every'],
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
				'client'		=> trim($this->request->variable('client', '', true)),
				'members'		=> $this->request->variable('members', 0) ? 1 : 0,
				'hide_groups'	=> array_filter(array_map('intval', $this->request->variable('hide_groups', array(0)))),
				'list_every'	=> $this->request->variable('list_every', 5),
				'stats'			=> $this->request->variable('stats', 0) ? 1 : 0,
			);
			$places = $this->read_places($values['client'], $places, $errors);

			if ($values['list_every'] < 1 || $values['list_every'] > 50)
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_LIST_EVERY_INVALID');
			}

			// Files are saved last, once the rest of the form is right
			if (!$errors)
			{
				$places = $this->store_images($places, $errors);
			}

			if ($errors)
			{
				// Nothing is saved: the form shows the saved images again, and the files just received go away
				foreach ($store->get() as $place => $slot)
				{
					$places[$place] = array_merge($places[$place], array_intersect_key($slot, array_flip(self::IMAGES)));
				}
				$this->images->clean($this->used_images($places));
			}

			if (!$errors)
			{
				foreach ($values as $key => $value)
				{
					$this->config->set($prefix . $key, is_array($value) ? implode(',', $value) : $value);
				}
				$store->set($places);
				$this->images->clean($this->used_images($places));

				$user = $phpbb_container->get('user');
				$phpbb_container->get('log')->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_ADVERTISEMENTS_SETTINGS');
				trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		else if ($this->request->server('REQUEST_METHOD') === 'POST')
		{
			// PHP empties the form when all the files together exceed post_max_size
			$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_IMAGE_POST_SIZE');
		}

		$this->assign($values, $places, $errors, $phpbb_container->get('dbal.conn'), $phpbb_container->get('group_helper'));
	}

	/**
	 * Reads and checks the posted places. Their images stay those already saved, unless they are deleted.
	 *
	 * @param string	$client		Publisher ID
	 * @param array		$current	Saved places
	 * @param array		$errors
	 * @return array
	 */
	protected function read_places($client, array $current, array &$errors)
	{
		$places = array();
		$adsense = false;

		foreach (array_keys(slots::PLACES) as $place)
		{
			$name = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_PLACE_' . strtoupper($place));
			$slot = slots::blank();
			$source = $this->request->variable($place . '_source', 'none');
			$slot['source'] = in_array($source, slots::SOURCES, true) ? $source : 'none';

			foreach (array('unit', 'link') as $field)
			{
				$slot[$field] = trim($this->request->variable($place . '_' . $field, '', true));
			}
			foreach (self::IMAGES as $image)
			{
				$slot[$image] = $this->request->variable($place . '_' . $image . '_delete', 0) ? '' : $current[$place][$image];
			}

			// The limit is the one of the field: characters as they are typed, not as they are escaped
			$alt = htmlspecialchars_decode(trim($this->request->variable($place . '_alt', '', true)), ENT_COMPAT);
			$slot['alt'] = utf8_htmlspecialchars(utf8_substr($alt, 0, 150));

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
				if ($slot['desktop'] === '' && !$this->images->is_sent($place . '_desktop'))
				{
					$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_IMAGE_MISSING', $name);
				}

				if ($slot['link'] !== '' && !slots::valid_url($slot['link']))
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
	 * Saves the files of the sent images, and measures the images of the places.
	 *
	 * @param array $places
	 * @param array $errors
	 * @return array The places with their new images
	 */
	protected function store_images(array $places, array &$errors)
	{
		foreach ($places as $place => $slot)
		{
			$name = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_PLACE_' . strtoupper($place));

			foreach (self::IMAGES as $image)
			{
				if ($this->images->is_sent($place . '_' . $image))
				{
					$refused = array();
					$file = $this->images->store($place . '_' . $image, $refused);

					if ($file !== '')
					{
						$places[$place][$image] = $file;
					}

					foreach ($refused as $message)
					{
						$errors[] = $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_IMAGE_REFUSED', $name, $message);
					}
				}

				$places[$place][$image . '_size'] = $this->images->shown_size($places[$place][$image]);
			}
		}

		return $places;
	}

	/**
	 * Images of all the places.
	 *
	 * @param array $places
	 * @return array
	 */
	protected function used_images(array $places)
	{
		$used = array();

		foreach ($places as $slot)
		{
			foreach (self::IMAGES as $image)
			{
				$used[] = $slot[$image];
			}
		}

		return array_filter($used);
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
				'DESKTOP'	=> images::url($slot['desktop']),
				'MOBILE'	=> images::url($slot['mobile']),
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
			'BRYXFR_ADS_STATS'		=> $values['stats'],
			'BRYXFR_ADS_IMAGE_LIMITS'	=> $this->language->lang('ACP_BRYXFR_ADVERTISEMENTS_IMAGE_EXPLAIN', get_formatted_filesize(images::MAX_BYTES), images::MAX_SIDE),
			'BRYXFR_ADS_IMAGE_TYPES'	=> implode(',', array_unique(images::TYPES)),
			'U_ACTION'				=> $this->u_action,
		));
	}
}
