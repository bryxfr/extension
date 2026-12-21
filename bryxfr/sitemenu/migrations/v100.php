<?php
/**
 *
 * Site Menu. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemenu\migrations;

/**
 * Site Menu 1.0.0: table of the links, empty, permission and the ACP module.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_sitemenu');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_sitemenu'	=> array(
					'COLUMNS'		=> array(
						'item_id'			=> array('UINT', null, 'auto_increment'),
						'parent_id'			=> array('UINT', 0),
						'item_order'		=> array('USINT', 0),
						'item_label'		=> array('VCHAR_UNI:64', ''),
						'item_url'			=> array('VCHAR:255', ''),
						'item_icon'			=> array('VCHAR:40', ''),
						'item_audience'		=> array('TINT:1', 0),
						'item_visible'		=> array('BOOL', 1),
						'item_new_window'	=> array('BOOL', 0),
						'item_zone'			=> array('TINT:1', 0),
						'item_style'		=> array('TINT:1', 0),
					),
					'PRIMARY_KEY'	=> 'item_id',
					'KEYS'			=> array(
						'parent_id'		=> array('INDEX', 'parent_id'),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_sitemenu',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('permission.add', array('a_bryxfr_sitemenu')),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_FULL')),
				array('permission.permission_set', array('ROLE_ADMIN_FULL', 'a_bryxfr_sitemenu')),
			)),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_STANDARD')),
				array('permission.permission_set', array('ROLE_ADMIN_STANDARD', 'a_bryxfr_sitemenu')),
			)),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_SITEMENU')),
			array('module.add', array('acp', 'ACP_BRYXFR_SITEMENU', array(
				'module_basename'	=> '\bryxfr\sitemenu\acp\main_module',
				'modes'				=> array('manage'),
			))),
		);
	}
}
