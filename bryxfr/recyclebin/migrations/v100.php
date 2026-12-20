<?php

/**
 * Corbeille (28/11/2026) : éléments supprimés (recyclebin) et lignes gardées de chacun (recyclebin_rows, une ligne de
 * table par ligne, en JSON), durée de conservation en jours, date de la dernière purge et module de l'ACP (Extensions ›
 * Fonctionnalités › Corbeille).
 * Retour arrière : tables, réglages et module retirés.
 */
namespace bryxfr\recyclebin\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

class v100 extends \phpbb\db\migration\container_aware_migration
{
	use \bryxfr\recyclebin\db\modules;

	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'recyclebin');
	}

	public static function depends_on()
	{
		return array('\\phpbb\\db\\migration\\data\\v33x\\v3319');
	}

	public function update_schema()
	{
		return array('add_tables' => array(
			$this->table_prefix . 'recyclebin' => array(
				'COLUMNS' => array(
					'item_id' => array('UINT', null, 'auto_increment'),
					'item_type' => array('VCHAR:16', ''),
					'item_state' => array('TINT:1', 0),
					'item_label' => array('STEXT_UNI', ''),
					'item_forum' => array('UINT', 0),
					'item_count' => array('UINT', 0),
					'item_owner' => array('UINT', 0),
					'item_user' => array('UINT', 0),
					'item_username' => array('VCHAR_UNI', ''),
					'item_time' => array('TIMESTAMP', 0),
				),
				'PRIMARY_KEY' => 'item_id',
				'KEYS' => array(
					'item_time' => array('INDEX', array('item_state', 'item_time')),
				),
			),
			$this->table_prefix . 'recyclebin_rows' => array(
				'COLUMNS' => array(
					'row_id' => array('UINT', null, 'auto_increment'),
					'item_id' => array('UINT', 0),
					'row_table' => array('VCHAR:64', ''),
					'row_data' => array('MTEXT_UNI', ''),
				),
				'PRIMARY_KEY' => 'row_id',
				'KEYS' => array(
					'item_id' => array('INDEX', array('item_id', 'row_id')),
				),
			),
		));
	}

	public function update_data()
	{
		return array(
			array('config.add', array('hs_recyclebin_days', 30)),
			array('config.add', array('hs_recyclebin_purge_last', 0, true)),
			array('custom', array(array($this, 'modules_add'), array('acp', 'ACP_CAT_DOT_MODS', 'ACP_RECYCLEBIN', array('manage')))),
		);
	}

	public function revert_data()
	{
		return array(
			array('config.remove', array('hs_recyclebin_days')),
			array('config.remove', array('hs_recyclebin_purge_last')),
			array('custom', array(array($this, 'modules_remove'), array('acp', 'ACP_RECYCLEBIN'))),
		);
	}

	public function revert_schema()
	{
		return array('drop_tables' => array($this->table_prefix . 'recyclebin', $this->table_prefix . 'recyclebin_rows'));
	}
}
