<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu\acp;

use bryxfr\sitemenu\menu;

/**
 * ACP module: the links of the menu, their order, and the form to add or change one.
 */
class main_module
{
	/** @var string Form key, also used for the hashes of links */
	const FORM_KEY = 'bryxfr_sitemenu';

	/** @var int Longest label */
	const LABEL_MAX = 64;

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var menu */
	protected $menu;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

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

		$this->menu = $phpbb_container->get('bryxfr.sitemenu.menu');
		$this->language = $phpbb_container->get('language');
		$this->log = $phpbb_container->get('log');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');

		$this->language->add_lang('acp_sitemenu', 'bryxfr/sitemenu');
		$this->tpl_name = 'acp_bryxfr_sitemenu';
		$this->page_title = 'ACP_BRYXFR_SITEMENU_MANAGE';
		add_form_key(self::FORM_KEY);

		$action = $this->request->variable('action', '');
		$item_id = $this->request->variable('item_id', 0);
		$items = $this->menu->all();

		if ($item_id && !isset($items[$item_id]))
		{
			trigger_error($this->language->lang('ACP_BRYXFR_SITEMENU_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		switch ($action)
		{
			case 'add':
			case 'edit':
				$this->edit($items, $action === 'edit' ? $item_id : 0);
			break;

			case 'up':
			case 'down':
			case 'show':
			case 'hide':
				$this->quick_action($items, $item_id, $action);
			break;

			case 'delete':
				$this->delete($items, $item_id);
			break;

			default:
				$this->list_items($items);
			break;
		}
	}

	/**
	 * Links of both zones, as trees, with their actions.
	 *
	 * @param array $items
	 * @return void
	 */
	protected function list_items(array $items)
	{
		$hash = generate_link_hash(self::FORM_KEY);

		foreach (array(menu::ZONE_LEFT => 'bryxfr_sitemenu_left', menu::ZONE_RIGHT => 'bryxfr_sitemenu_right') as $zone => $block)
		{
			foreach ($this->flatten($this->menu->tree($items, $zone)) as $item)
			{
				$u_item = $this->u_action . '&amp;item_id=' . $item['id'];

				$this->template->assign_block_vars($block, array(
					'LABEL'			=> $item['label'],
					'URL'			=> $item['url'],
					'ICON'			=> $item['icon'],
					'DEPTH'			=> $item['depth'],
					'AUDIENCE'		=> $this->language->lang('ACP_BRYXFR_SITEMENU_AUDIENCE_' . $item['audience']),
					'STYLE'			=> $this->language->lang('ACP_BRYXFR_SITEMENU_STYLE_' . $item['style']),
					'S_VISIBLE'		=> $item['visible'],
					'S_NEW_WINDOW'	=> $item['new_window'],
					'S_CHILDREN'	=> !empty($item['children']),
					'U_EDIT'		=> $u_item . '&amp;action=edit',
					'U_UP'			=> $u_item . '&amp;action=up&amp;hash=' . $hash,
					'U_DOWN'		=> $u_item . '&amp;action=down&amp;hash=' . $hash,
					'U_SHOW'		=> $u_item . '&amp;action=show&amp;hash=' . $hash,
					'U_HIDE'		=> $u_item . '&amp;action=hide&amp;hash=' . $hash,
					'U_DELETE'		=> $u_item . '&amp;action=delete',
				));
			}
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_SITEMENU_LIST'	=> true,
			'S_BRYXFR_SITEMENU_FULL'	=> count($items) >= menu::MAX_ITEMS,
			'BRYXFR_SITEMENU_MAX'		=> menu::MAX_ITEMS,
			'U_ADD'						=> $this->u_action . '&amp;action=add',
		));
	}

	/**
	 * Form to add or change a link.
	 *
	 * @param array	$items
	 * @param int	$item_id 0 to add
	 * @return void
	 */
	protected function edit(array $items, $item_id)
	{
		if (!$item_id && count($items) >= menu::MAX_ITEMS)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_SITEMENU_LIMIT', menu::MAX_ITEMS) . adm_back_link($this->u_action), E_USER_WARNING);
		}

		$item = $item_id ? $items[$item_id] : array(
			'id'			=> 0,
			'parent_id'		=> 0,
			'label'			=> '',
			'url'			=> '',
			'icon'			=> '',
			'audience'		=> menu::AUDIENCE_ALL,
			'visible'		=> true,
			'new_window'	=> false,
			'zone'			=> menu::ZONE_LEFT,
			'style'			=> menu::STYLE_LINK,
		);
		$errors = array();

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$icon_sent = trim(htmlspecialchars_decode($this->request->variable('item_icon', ''), ENT_COMPAT));
			$item = array_merge($item, array(
				'parent_id'		=> $this->request->variable('parent_id', 0),
				'label'			=> trim(htmlspecialchars_decode($this->request->variable('item_label', '', true), ENT_COMPAT)),
				'url'			=> trim(htmlspecialchars_decode($this->request->variable('item_url', '', true), ENT_COMPAT)),
				'icon'			=> menu::icon($icon_sent),
				'audience'		=> min(menu::AUDIENCE_FOUNDERS, max(menu::AUDIENCE_ALL, $this->request->variable('item_audience', 0))),
				'visible'		=> (bool) $this->request->variable('item_visible', 0),
				'new_window'	=> (bool) $this->request->variable('item_new_window', 0),
				'zone'			=> $this->request->variable('item_zone', 0) === menu::ZONE_RIGHT ? menu::ZONE_RIGHT : menu::ZONE_LEFT,
				'style'			=> min(menu::STYLE_ICON, max(menu::STYLE_LINK, $this->request->variable('item_style', 0))),
			));

			$errors = $this->errors($items, $item, $icon_sent);

			if (!$errors)
			{
				// A sub-link follows the zone of its parent; a link that moves goes last of its new place
				$item['zone'] = $item['parent_id'] ? menu::ZONE_LEFT : $item['zone'];
				$moved = !$item_id || $item['parent_id'] !== $items[$item_id]['parent_id'] || $item['zone'] !== $items[$item_id]['zone'];

				$data = array(
					'parent_id'			=> $item['parent_id'],
					'item_label'		=> $item['label'],
					'item_url'			=> $item['url'],
					'item_icon'			=> $item['icon'],
					'item_audience'		=> $item['audience'],
					'item_visible'		=> (int) $item['visible'],
					'item_new_window'	=> (int) $item['new_window'],
					'item_zone'			=> $item['zone'],
					'item_style'		=> $item['style'],
				);
				if ($moved)
				{
					$data['item_order'] = $this->menu->next_order($item['parent_id'], $item['zone']);
				}

				$this->menu->save($data, $item_id);
				$this->add_log($item_id ? 'LOG_BRYXFR_SITEMENU_EDITED' : 'LOG_BRYXFR_SITEMENU_ADDED', $item['label']);

				trigger_error($this->language->lang($item_id ? 'ACP_BRYXFR_SITEMENU_EDITED' : 'ACP_BRYXFR_SITEMENU_ADDED') . adm_back_link($this->u_action));
			}
		}

		$this->parent_options($items, $item);

		foreach (array('AUDIENCE' => range(menu::AUDIENCE_ALL, menu::AUDIENCE_FOUNDERS), 'STYLE' => range(menu::STYLE_LINK, menu::STYLE_ICON), 'ZONE' => array(menu::ZONE_LEFT, menu::ZONE_RIGHT)) as $name => $values)
		{
			$current = $item[strtolower($name)];
			foreach ($values as $value)
			{
				$this->template->assign_block_vars('bryxfr_sitemenu_' . strtolower($name), array(
					'VALUE'		=> $value,
					'NAME'		=> $this->language->lang('ACP_BRYXFR_SITEMENU_' . $name . '_' . $value),
					'SELECTED'	=> $value === $current,
				));
			}
		}

		$this->page_title = $item_id ? 'ACP_BRYXFR_SITEMENU_EDIT' : 'ACP_BRYXFR_SITEMENU_ADD';
		$this->template->assign_vars(array(
			'S_BRYXFR_SITEMENU_EDIT'		=> true,
			'BRYXFR_SITEMENU_HEADING'		=> $this->language->lang($this->page_title),
			'BRYXFR_SITEMENU_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_SITEMENU_LABEL'			=> $item['label'],
			'BRYXFR_SITEMENU_URL'			=> $item['url'],
			'BRYXFR_SITEMENU_ICON'			=> $item['icon'],
			'BRYXFR_SITEMENU_LABEL_MAX'		=> self::LABEL_MAX,
			'S_BRYXFR_SITEMENU_VISIBLE'		=> $item['visible'],
			'S_BRYXFR_SITEMENU_NEW_WINDOW'	=> $item['new_window'],
			'U_ACTION'						=> $this->u_action . '&amp;action=' . ($item_id ? 'edit&amp;item_id=' . $item_id : 'add'),
			'U_BACK'						=> $this->u_action,
		));
	}

	/**
	 * Problems with a link about to be saved.
	 *
	 * @param array		$items
	 * @param array		$item
	 * @param string	$icon_sent Icon as typed
	 * @return array
	 */
	protected function errors(array $items, array $item, $icon_sent)
	{
		$errors = array();
		$has_children = $item['id'] && menu::height($items, $item['id']) > 0;

		if ($item['label'] === '' || utf8_strlen($item['label']) > self::LABEL_MAX)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_LABEL_INVALID', self::LABEL_MAX);
		}

		if ($item['url'] !== '' && !menu::valid_url($item['url']))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_URL_INVALID');
		}

		// Without address, a link of the left zone is the title of its sub-menu
		if ($item['url'] === '' && !$item['parent_id'] && $item['zone'] === menu::ZONE_RIGHT)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_URL_REQUIRED');
		}

		if ($icon_sent !== '' && $item['icon'] === '')
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_ICON_INVALID');
		}

		if ($item['style'] === menu::STYLE_ICON && $item['icon'] === '')
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_ICON_REQUIRED');
		}

		if ($item['parent_id'])
		{
			$parent = isset($items[$item['parent_id']]) ? $items[$item['parent_id']] : null;
			$descendant = $item['id'] && $this->is_within($items, $item['parent_id'], $item['id']);

			if (!$parent || $parent['zone'] !== menu::ZONE_LEFT || $descendant || menu::depth($items, $item['parent_id']) + 1 + ($item['id'] ? menu::height($items, $item['id']) : 0) > menu::MAX_DEPTH)
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_PARENT_INVALID', menu::MAX_DEPTH);
			}
		}
		else if ($item['zone'] === menu::ZONE_RIGHT && $has_children)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_ZONE_RIGHT');
		}

		return $errors;
	}

	/**
	 * Links that can hold the link being edited: links of the left zone, except itself and its own sub-links.
	 *
	 * @param array $items
	 * @param array $item
	 * @return void
	 */
	protected function parent_options(array $items, array $item)
	{
		foreach ($this->flatten($this->menu->tree($items, menu::ZONE_LEFT)) as $option)
		{
			if ($option['depth'] >= menu::MAX_DEPTH || ($item['id'] && $this->is_within($items, $option['id'], $item['id'])))
			{
				continue;
			}

			$this->template->assign_block_vars('bryxfr_sitemenu_parents', array(
				'VALUE'		=> $option['id'],
				'NAME'		=> str_repeat('&nbsp;&nbsp;&nbsp;', $option['depth'] - 1) . $option['label'],
				'SELECTED'	=> $option['id'] === $item['parent_id'],
			));
		}
	}

	/**
	 * Moves a link, or shows or hides it, from a link of the list.
	 *
	 * @param array		$items
	 * @param int		$item_id
	 * @param string	$action
	 * @return void
	 */
	protected function quick_action(array $items, $item_id, $action)
	{
		if (!$item_id || !check_link_hash($this->request->variable('hash', ''), self::FORM_KEY))
		{
			trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if ($action === 'up' || $action === 'down')
		{
			$this->menu->move($item_id, $action === 'up' ? -1 : 1);
		}
		else
		{
			$this->menu->save(array('item_visible' => (int) ($action === 'show')), $item_id);
			$this->add_log($action === 'show' ? 'LOG_BRYXFR_SITEMENU_SHOWN' : 'LOG_BRYXFR_SITEMENU_HIDDEN', $items[$item_id]['label']);
		}

		redirect($this->u_action);
	}

	/**
	 * Deletes a link without sub-link, after confirmation.
	 *
	 * @param array	$items
	 * @param int	$item_id
	 * @return void
	 */
	protected function delete(array $items, $item_id)
	{
		if (!$item_id)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_SITEMENU_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (menu::height($items, $item_id) > 0)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_SITEMENU_HAS_CHILDREN') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (!confirm_box(true))
		{
			confirm_box(false, $this->language->lang('ACP_BRYXFR_SITEMENU_DELETE_CONFIRM', $items[$item_id]['label']), build_hidden_fields(array(
				'action'	=> 'delete',
				'item_id'	=> $item_id,
			)));

			redirect($this->u_action);
		}

		$this->menu->delete($item_id);
		$this->add_log('LOG_BRYXFR_SITEMENU_DELETED', $items[$item_id]['label']);

		trigger_error($this->language->lang('ACP_BRYXFR_SITEMENU_DELETED') . adm_back_link($this->u_action));
	}

	/**
	 * Whether a link is the given link or one of its sub-links.
	 *
	 * @param array	$items
	 * @param int	$item_id
	 * @param int	$ancestor_id
	 * @return bool
	 */
	protected function is_within(array $items, $item_id, $ancestor_id)
	{
		for ($id = (int) $item_id; $id && isset($items[$id]); $id = $items[$id]['parent_id'])
		{
			if ($id === (int) $ancestor_id)
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Tree as a list, each link followed by its sub-links.
	 *
	 * @param array $tree
	 * @return array
	 */
	protected function flatten(array $tree)
	{
		$list = array();

		foreach ($tree as $item)
		{
			$list[] = $item;
			$list = array_merge($list, $this->flatten($item['children']));
		}

		return $list;
	}

	/**
	 * Adds an entry to the administration log.
	 *
	 * @param string $operation
	 * @param string $label
	 * @return void
	 */
	protected function add_log($operation, $label)
	{
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, $operation, false, array($label));
	}
}
