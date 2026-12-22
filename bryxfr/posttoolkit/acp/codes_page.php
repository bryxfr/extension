<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\acp;

use bryxfr\posttoolkit\definitions;
use bryxfr\posttoolkit\settings;

/**
 * The live preview, and for each BBCode whether it is offered and to which groups.
 */
class codes_page
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_posttoolkit';

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/**
	 * Shows the page and handles its forms
	 *
	 * @return void
	 */
	public function main()
	{
		global $phpbb_container;

		/** @var settings $store */
		$store = $phpbb_container->get('bryxfr.posttoolkit.settings');
		$config = $phpbb_container->get('config');
		$db = $phpbb_container->get('dbal.conn');
		$language = $phpbb_container->get('language');
		$request = $phpbb_container->get('request');
		$template = $phpbb_container->get('template');

		$language->add_lang(array('common', 'acp_posttoolkit'), 'bryxfr/posttoolkit');
		$this->tpl_name = 'acp_bryxfr_posttoolkit';
		$this->page_title = 'ACP_BRYXFR_POSTTOOLKIT_MANAGE';
		add_form_key(self::FORM_KEY);

		$groups = $this->groups($db, $phpbb_container->get('group_helper'));

		if ($request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$offered = $request->variable('offered', array('' => 0));
			$settings = array('disabled' => array(), 'groups' => array());

			foreach (array_keys(definitions::main()) as $name)
			{
				if (empty($offered[$name]))
				{
					$settings['disabled'][] = $name;
				}

				$group_ids = array_intersect(array_map('intval', $request->variable('groups_' . $name, array(0))), array_keys($groups));
				if ($group_ids)
				{
					$settings['groups'][$name] = array_values($group_ids);
				}
			}

			$store->set($settings);
			$config->set('bryxfr_posttoolkit_editor', $request->variable('editor', 0) ? 1 : 0);
			$config->set('bryxfr_posttoolkit_preview', $request->variable('preview', 0) ? 1 : 0);

			$user = $phpbb_container->get('user');
			$phpbb_container->get('log')->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_POSTTOOLKIT_SETTINGS');
			trigger_error($language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
		}

		$settings = $store->get();
		$taken = $this->board_bbcodes($db);
		$last_group = '';

		foreach (definitions::main() as $name => $definition)
		{
			$template->assign_block_vars('bryxfr_posttoolkit_codes', array(
				'NAME'		=> $name,
				'GROUP'		=> $language->lang('BRYXFR_POSTTOOLKIT_GROUP_' . strtoupper($definition[0])),
				'USAGE'		=> $definition[1],
				'EXPLAIN'	=> $language->lang('BRYXFR_POSTTOOLKIT_EXPLAIN_' . strtoupper($name)),

				'S_FIRST_OF_GROUP'	=> $definition[0] !== $last_group,
				'S_OFFERED'			=> !in_array($name, $settings['disabled'], true),
				'S_TAKEN'			=> in_array($name, $taken, true),
			));
			$last_group = $definition[0];

			$selected = isset($settings['groups'][$name]) ? $settings['groups'][$name] : array();
			foreach ($groups as $group_id => $group_name)
			{
				$template->assign_block_vars('bryxfr_posttoolkit_codes.groups', array(
					'ID'		=> $group_id,
					'NAME'		=> $group_name,
					'SELECTED'	=> in_array($group_id, $selected, true),
				));
			}
		}

		$template->assign_vars(array(
			'BRYXFR_POSTTOOLKIT_EDITOR'		=> (int) $config['bryxfr_posttoolkit_editor'],
			'BRYXFR_POSTTOOLKIT_PREVIEW'	=> (int) $config['bryxfr_posttoolkit_preview'],
			'U_ACTION'						=> $this->u_action,
		));
	}

	/**
	 * Groups of the board, keyed by ID.
	 *
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param \phpbb\group\helper				$group_helper
	 * @return array
	 */
	protected function groups(\phpbb\db\driver\driver_interface $db, \phpbb\group\helper $group_helper)
	{
		$groups = array();

		$sql = 'SELECT group_id, group_name
			FROM ' . GROUPS_TABLE . "
			WHERE group_name <> 'BOTS'
			ORDER BY group_type DESC, group_name ASC";
		$result = $db->sql_query($sql);
		while ($row = $db->sql_fetchrow($result))
		{
			$groups[(int) $row['group_id']] = $group_helper->get_name($row['group_name']);
		}
		$db->sql_freeresult($result);

		return $groups;
	}

	/**
	 * Names of the custom BBCodes of the board, which take precedence over those of the box.
	 *
	 * @param \phpbb\db\driver\driver_interface $db
	 * @return array
	 */
	protected function board_bbcodes(\phpbb\db\driver\driver_interface $db)
	{
		$names = array();

		$result = $db->sql_query('SELECT bbcode_tag FROM ' . BBCODES_TABLE);
		while ($row = $db->sql_fetchrow($result))
		{
			$names[] = strtolower(rtrim($row['bbcode_tag'], '='));
		}
		$db->sql_freeresult($result);

		return $names;
	}
}
