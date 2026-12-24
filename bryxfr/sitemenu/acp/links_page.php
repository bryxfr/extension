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

use bryxfr\sitemenu\full_menu;
use bryxfr\sitemenu\icons;
use bryxfr\sitemenu\menu;
use bryxfr\sitemenu\pages;

/**
 * ACP page: the links of the menu, their order, and the form to add or change one.
 */
class links_page
{
	/** @var string Form key, also used for the hash of the list */
	const FORM_KEY = 'bryxfr_sitemenu';

	/** @var int Longest label */
	const LABEL_MAX = 64;

	/** Buttons of the list, by name of the field that holds the ID of the link, and what each one logs */
	const LIST_ACTIONS = array(
		'up'		=> 'LOG_BRYXFR_SITEMENU_MOVED',
		'down'		=> 'LOG_BRYXFR_SITEMENU_MOVED',
		'show'		=> 'LOG_BRYXFR_SITEMENU_SHOWN',
		'hide'		=> 'LOG_BRYXFR_SITEMENU_HIDDEN',
		'delete'	=> 'LOG_BRYXFR_SITEMENU_DELETED',
	);

	/** Types of links of the form: address typed, page of the board, title of a sub-menu, separator of a sub-menu */
	const TYPES = array('address', 'page', 'title', 'separator');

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

	/** @var pages */
	protected $pages;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Shows the page and handles its forms.
	 *
	 * @return void
	 */
	public function main()
	{
		global $phpbb_container;

		$this->menu = $phpbb_container->get('bryxfr.sitemenu.menu');
		$this->language = $phpbb_container->get('language');
		$this->log = $phpbb_container->get('log');
		$this->pages = $phpbb_container->get('bryxfr.sitemenu.pages');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');

		$items = $this->menu->all();

		if ($this->request->is_set_post('full'))
		{
			$this->add_full_menu($items);
		}

		foreach (self::LIST_ACTIONS as $action => $log)
		{
			if ($this->request->is_set_post($action))
			{
				$this->change($items, $this->request->variable($action, 0), $action);
			}
		}

		switch ($this->request->variable('action', ''))
		{
			case 'add':
				$this->edit($items, 0);
			break;

			case 'edit':
				$item_id = $this->request->variable('item_id', 0);
				$this->check_exists($items, $item_id);
				$this->edit($items, $item_id);
			break;

			case 'icon':
				$json_response = new \phpbb\json_response();
				$json_response->send(array('svg' => icons::svg($this->typed_icon('icon')['name'])));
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
		$this->tpl_name = 'acp_bryxfr_sitemenu_list';

		foreach (array(menu::ZONE_LEFT, menu::ZONE_RIGHT) as $zone)
		{
			$tree = $this->menu->tree($items, $zone);

			if (!$tree)
			{
				continue;
			}

			$this->template->assign_block_vars('bryxfr_sitemenu_zones', array(
				'NAME'	=> $this->language->lang('ACP_BRYXFR_SITEMENU_ZONE_' . $zone),
			));
			$this->list_branch($tree);
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_SITEMENU_LIMIT'	=> count($items) >= menu::MAX_ITEMS,
			'S_BRYXFR_SITEMENU_MISSING'	=> (bool) full_menu::missing($items),
			'S_BRYXFR_SITEMENU_SAVED'	=> $this->request->variable('saved', false),
			'BRYXFR_SITEMENU_MAX'		=> menu::MAX_ITEMS,
			// Not a form token: phpBB refuses those sent back within a second, as when a link moves several places
			'BRYXFR_SITEMENU_HASH'		=> generate_link_hash(self::FORM_KEY),
			'U_ACTION'					=> $this->u_action,
			'U_ADD'						=> $this->u_action . '&amp;action=add',
		));
	}

	/**
	 * Rows of the links of a level, each one followed by its sub-links.
	 *
	 * @param array $branch
	 * @return void
	 */
	protected function list_branch(array $branch)
	{
		$last = count($branch) - 1;

		foreach ($branch as $position => $item)
		{
			$type = self::type($item);
			$style = $item['depth'] === 1 || $type === 'separator' ? $item['style'] : menu::STYLE_LINK;
			// phpBB decides who may open its pages
			$audience = $type === 'page' && $item['audience'] === menu::AUDIENCE_ALL ? 'PAGE' : $item['audience'];

			$this->template->assign_block_vars('bryxfr_sitemenu_zones.links', array(
				'ID'			=> $item['id'],
				'LABEL'			=> $this->label($item),
				'URL'			=> $type === 'address' ? $item['url'] : '',
				'TYPE'			=> $this->language->lang('ACP_BRYXFR_SITEMENU_TYPE_' . strtoupper($type)),
				'PAGE'			=> $type === 'page' && $item['label'] !== '' ? $this->pages->label(pages::name($item['url'])) : '',
				'SVG'			=> $item['svg'],
				'DEPTH'			=> $item['depth'],
				'AUDIENCE'		=> $this->language->lang('ACP_BRYXFR_SITEMENU_AUDIENCE_' . $audience),
				'STYLE'			=> $this->language->lang('ACP_BRYXFR_SITEMENU_STYLE_' . $style),
				'S_FIRST'		=> $position === 0,
				'S_LAST'		=> $position === $last,
				'S_VISIBLE'		=> $item['visible'],
				'S_NEW_WINDOW'	=> $item['new_window'],
				'S_SEPARATOR'	=> $type === 'separator',
				'U_EDIT'		=> $this->u_action . '&amp;action=edit&amp;item_id=' . $item['id'],
				'U_ADD'			=> $type !== 'separator' && $item['depth'] < menu::MAX_DEPTH ? $this->u_action . '&amp;action=add&amp;parent_id=' . $item['id'] : '',
			));

			$this->list_branch($item['children']);
		}
	}

	/**
	 * Type of a link: one of TYPES.
	 *
	 * @param array $item
	 * @return string
	 */
	protected static function type(array $item)
	{
		if ($item['style'] === menu::STYLE_SEPARATOR)
		{
			return 'separator';
		}

		if ($item['url'] === '')
		{
			return 'title';
		}

		return pages::name($item['url']) !== '' ? 'page' : 'address';
	}

	/**
	 * Label of a link in the ACP: its own, that of the page it leads to, or what it is.
	 *
	 * @param array $item
	 * @return string
	 */
	protected function label(array $item)
	{
		$label = $item['label'] !== '' ? $item['label'] : $this->pages->label(pages::name($item['url']));

		return $label !== '' ? $label : $this->language->lang('ACP_BRYXFR_SITEMENU_TYPE_SEPARATOR');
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
			'parent_id'		=> $this->request->variable('parent_id', 0),
			'label'			=> '',
			'url'			=> '',
			'icon'			=> '',
			'svg'			=> '',
			'audience'		=> menu::AUDIENCE_ALL,
			'visible'		=> true,
			'new_window'	=> false,
			'zone'			=> menu::ZONE_LEFT,
			'style'			=> menu::STYLE_LINK,
		);
		$type = $item_id ? self::type($item) : self::TYPES[0];
		$errors = array();

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$sent_type = $this->request->variable('item_type', '');
			$type = in_array($sent_type, self::TYPES, true) ? $sent_type : self::TYPES[0];
			$icon = $type === 'separator' ? array('typed' => '', 'name' => '') : $this->typed_icon('item_icon');

			$item = array_merge($item, array(
				'parent_id'		=> $this->request->variable('parent_id', 0),
				'label'			=> trim(htmlspecialchars_decode($this->request->variable('item_label', '', true), ENT_COMPAT)),
				'url'			=> $this->typed_url($type),
				'icon'			=> $icon['name'],
				'svg'			=> icons::svg($icon['name']),
				'audience'		=> min(menu::AUDIENCE_GUESTS, max(menu::AUDIENCE_ALL, $this->request->variable('item_audience', 0))),
				'visible'		=> (bool) $this->request->variable('item_visible', 0),
				'new_window'	=> in_array($type, array('address', 'page'), true) && $this->request->variable('item_new_window', 0),
				'zone'			=> $this->request->variable('item_zone', 0) === menu::ZONE_RIGHT ? menu::ZONE_RIGHT : menu::ZONE_LEFT,
				'style'			=> $type === 'separator' ? menu::STYLE_SEPARATOR : min(menu::STYLE_ICON, max(menu::STYLE_LINK, $this->request->variable('item_style', 0))),
			));

			$errors = $this->errors($items, $item, $type, $icon['typed']);

			if (!$errors)
			{
				// A sub-link follows the zone of its parent; a link that moves goes last of its new place
				$item['zone'] = $item['parent_id'] ? $items[$item['parent_id']]['zone'] : $item['zone'];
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
				$this->saved($item_id ? 'LOG_BRYXFR_SITEMENU_EDITED' : 'LOG_BRYXFR_SITEMENU_ADDED', $this->label($item));
			}

			// What was typed stays in the field, to be corrected
			$item['icon'] = $icon['typed'];
		}

		$this->type_options($type, pages::name($item['url']));
		$this->parent_options($items, $item);
		$this->options('zone', $item, menu::ZONE_RIGHT);
		$this->options('style', $item, menu::STYLE_ICON);
		$this->options('audience', $item, menu::AUDIENCE_GUESTS);

		add_form_key(self::FORM_KEY);
		$this->tpl_name = 'acp_bryxfr_sitemenu_edit';
		$this->template->assign_vars(array(
			'BRYXFR_SITEMENU_HEADING'		=> $this->language->lang($item_id ? 'ACP_BRYXFR_SITEMENU_EDIT' : 'ACP_BRYXFR_SITEMENU_ADD'),
			'BRYXFR_SITEMENU_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_SITEMENU_LABEL'			=> $item['label'],
			'BRYXFR_SITEMENU_URL'			=> $type === 'address' ? $item['url'] : '',
			'BRYXFR_SITEMENU_ICON'			=> $item['icon'],
			'BRYXFR_SITEMENU_SVG'			=> $item['svg'],
			'BRYXFR_SITEMENU_ICONS'			=> icons::names(),
			'BRYXFR_SITEMENU_LABEL_MAX'		=> self::LABEL_MAX,
			'S_BRYXFR_SITEMENU_VISIBLE'		=> $item['visible'],
			'S_BRYXFR_SITEMENU_NEW_WINDOW'	=> $item['new_window'],
			'U_ACTION'						=> $this->u_action . '&amp;action=' . ($item_id ? 'edit&amp;item_id=' . $item_id : 'add'),
			'U_BACK'						=> $this->u_action,
			'U_ICON'						=> $this->u_action . '&amp;action=icon',
		));
	}

	/**
	 * Problems with a link about to be saved.
	 *
	 * @param array		$items
	 * @param array		$item
	 * @param string	$type
	 * @param string	$typed_icon
	 * @return array
	 */
	protected function errors(array $items, array $item, $type, $typed_icon)
	{
		$errors = array();
		$height = $item['id'] ? menu::height($items, $item['id']) : 0;

		// phpBB names its own pages, and a separator may be a simple line. An emoji takes the place of several characters.
		if (($item['label'] === '' && in_array($type, array('address', 'title'), true)) || utf8_strlen(utf8_encode_ucr($item['label'])) > self::LABEL_MAX)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_LABEL_INVALID', self::LABEL_MAX);
		}

		if ($type === 'address' && !menu::valid_url($item['url']))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_URL_INVALID');
		}

		if ($type === 'page' && !pages::find(pages::name($item['url'])))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_PAGE_INVALID');
		}

		if ($type === 'separator' && (!$item['parent_id'] || $height))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_SEPARATOR_INVALID');
		}

		if ($typed_icon !== '' && $item['icon'] === '')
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

			if (!$parent || $parent['style'] === menu::STYLE_SEPARATOR || $descendant || menu::depth($items, $item['parent_id']) + 1 + $height > menu::MAX_DEPTH)
			{
				$errors[] = $this->language->lang('ACP_BRYXFR_SITEMENU_PARENT_INVALID', menu::MAX_DEPTH);
			}
		}

		return $errors;
	}

	/**
	 * Types of links, and pages of the board by group.
	 *
	 * @param string $type
	 * @param string $selected Name of the page of the link
	 * @return void
	 */
	protected function type_options($type, $selected)
	{
		foreach (self::TYPES as $value)
		{
			$this->template->assign_block_vars('bryxfr_sitemenu_type', array(
				'VALUE'		=> $value,
				'NAME'		=> $this->language->lang('ACP_BRYXFR_SITEMENU_TYPE_' . strtoupper($value)),
				'SELECTED'	=> $value === $type,
			));
		}

		foreach (pages::PAGES as $group => $pages)
		{
			$this->template->assign_block_vars('bryxfr_sitemenu_pages', array(
				'NAME'	=> $this->language->lang('ACP_BRYXFR_SITEMENU_PAGES_' . $group),
			));

			foreach ($pages as $name => $page)
			{
				$this->template->assign_block_vars('bryxfr_sitemenu_pages.options', array(
					'VALUE'		=> $name,
					'NAME'		=> $this->pages->label($name),
					'ICON'		=> $page['icon'],
					'SELECTED'	=> $name === $selected,
				));
			}
		}
	}

	/**
	 * Places for the link being edited: the bar, or a link of either zone, except itself and its own sub-links.
	 *
	 * @param array $items
	 * @param array $item
	 * @return void
	 */
	protected function parent_options(array $items, array $item)
	{
		$this->template->assign_block_vars('bryxfr_sitemenu_parent', array(
			'VALUE'		=> 0,
			'NAME'		=> $this->language->lang('ACP_BRYXFR_SITEMENU_PARENT_NONE'),
			'SELECTED'	=> !$item['parent_id'],
		));

		$options = array_merge($this->menu->tree($items, menu::ZONE_LEFT), $this->menu->tree($items, menu::ZONE_RIGHT));

		foreach (menu::flatten($options) as $option)
		{
			if ($option['depth'] >= menu::MAX_DEPTH || $option['style'] === menu::STYLE_SEPARATOR || ($item['id'] && $this->is_within($items, $option['id'], $item['id'])))
			{
				continue;
			}

			$this->template->assign_block_vars('bryxfr_sitemenu_parent', array(
				'VALUE'		=> $option['id'],
				'NAME'		=> str_repeat('&nbsp;&nbsp;&nbsp;', $option['depth'] - 1) . utf8_htmlspecialchars($this->label($option)),
				'SELECTED'	=> $option['id'] === $item['parent_id'],
			));
		}
	}

	/**
	 * Choices of a list of the form, numbered from 0.
	 *
	 * @param string	$name
	 * @param array		$item
	 * @param int		$last
	 * @return void
	 */
	protected function options($name, array $item, $last)
	{
		foreach (range(0, $last) as $value)
		{
			$this->template->assign_block_vars('bryxfr_sitemenu_' . $name, array(
				'VALUE'		=> $value,
				'NAME'		=> $this->language->lang('ACP_BRYXFR_SITEMENU_' . strtoupper($name) . '_' . $value),
				'SELECTED'	=> $value === $item[$name],
			));
		}
	}

	/**
	 * Moves, shows, hides or deletes a link, from a button of the list. A deletion is confirmed first.
	 *
	 * @param array		$items
	 * @param int		$item_id
	 * @param string	$action
	 * @return void
	 */
	protected function change(array $items, $item_id, $action)
	{
		$this->check_exists($items, $item_id);

		if ($action === 'delete')
		{
			$this->delete($items, $item_id);
		}
		else if (!check_link_hash($this->request->variable('hash', ''), self::FORM_KEY))
		{
			trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
		}
		else if ($action === 'up' || $action === 'down')
		{
			$this->menu->move($item_id, $action === 'up' ? -1 : 1);
		}
		else
		{
			$this->menu->save(array('item_visible' => (int) ($action === 'show')), $item_id);
		}

		$this->saved(self::LIST_ACTIONS[$action], $this->label($items[$item_id]), $action !== 'delete' ? $item_id : 0);
	}

	/**
	 * Adds the pages of the board that the menu does not have yet, after confirmation.
	 *
	 * @param array $items
	 * @return void
	 */
	protected function add_full_menu(array $items)
	{
		$links = full_menu::missing($items);

		if (count($items) + full_menu::count($links) > menu::MAX_ITEMS)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_SITEMENU_LIMIT', menu::MAX_ITEMS) . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (!confirm_box(true))
		{
			confirm_box(false, $this->language->lang('ACP_BRYXFR_SITEMENU_FULL_CONFIRM'), build_hidden_fields(array(
				'full'	=> 1,
			)));

			redirect($this->u_action);
		}

		$full_menu = new full_menu($this->language, $this->menu);
		$full_menu->add($links);

		$this->saved('LOG_BRYXFR_SITEMENU_FULL');
	}

	/**
	 * Deletes a link and its sub-links, after confirmation.
	 *
	 * @param array	$items
	 * @param int	$item_id
	 * @return void
	 */
	protected function delete(array $items, $item_id)
	{
		$item_ids = array_filter(array_keys($items), function ($id) use ($items, $item_id) {
			return $this->is_within($items, $id, $item_id);
		});
		$sub_links = count($item_ids) - 1;
		$label = utf8_htmlspecialchars($this->label($items[$item_id]));

		if (!confirm_box(true))
		{
			confirm_box(false, $sub_links ? $this->language->lang('ACP_BRYXFR_SITEMENU_DELETE_ALL', $sub_links, $label) : $this->language->lang('ACP_BRYXFR_SITEMENU_DELETE_CONFIRM', $label), build_hidden_fields(array(
				'delete'	=> $item_id,
			)));

			redirect($this->u_action);
		}

		$this->menu->delete($item_ids);
	}

	/**
	 * Stops when a link does not exist.
	 *
	 * @param array	$items
	 * @param int	$item_id
	 * @return void
	 */
	protected function check_exists(array $items, $item_id)
	{
		if (!isset($items[$item_id]))
		{
			trigger_error($this->language->lang('ACP_BRYXFR_SITEMENU_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}
	}

	/**
	 * Address to save for the type of link sent.
	 *
	 * @param string $type
	 * @return string
	 */
	protected function typed_url($type)
	{
		switch ($type)
		{
			case 'address':
				$url = trim(htmlspecialchars_decode($this->request->variable('item_url', '', true), ENT_COMPAT));

				// Emojis, which the tables of phpBB do not take, are written as browsers send them
				return preg_replace_callback('/[\xF0-\xF4].../', function ($match) {
					return rawurlencode($match[0]);
				}, $url);

			case 'page':
				return pages::PREFIX . $this->request->variable('item_page', '');

			default:
				return '';
		}
	}

	/**
	 * Icon sent by a field: what was typed, and the name of the icon it stands for.
	 *
	 * @param string $field
	 * @return array
	 */
	protected function typed_icon($field)
	{
		$typed = trim(htmlspecialchars_decode($this->request->variable($field, '', true), ENT_COMPAT));

		return array('typed' => $typed, 'name' => icons::name($typed));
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
	 * Adds an entry to the administration log, and goes back to the list with a confirmation.
	 *
	 * @param string	$operation
	 * @param string	$label		Empty when the entry names no link
	 * @param int		$item_id	Link of the list to go back to, 0 for the top of the page
	 * @return void
	 */
	protected function saved($operation, $label = '', $item_id = 0)
	{
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, $operation, false, $label !== '' ? array(utf8_encode_ucr(utf8_htmlspecialchars($label))) : array());

		redirect($this->u_action . '&amp;saved=1' . ($item_id ? '#bryxfr-sitemenu-' . $item_id : ''));
	}
}
