<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\contactadmin\migrations;

/**
 * Contact Admin 1.0.0: requests table, settings, reasons and ACP module.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_contactadmin_requests');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_contactadmin_requests'	=> array(
					'COLUMNS'		=> array(
						'request_id'		=> array('UINT', null, 'auto_increment'),
						'request_time'		=> array('TIMESTAMP', 0),
						'user_id'			=> array('ULINT', 0),
						'sender_name'		=> array('VCHAR_UNI', ''),
						'sender_email'		=> array('VCHAR_UNI:100', ''),
						'sender_ip'			=> array('VCHAR:40', ''),
						'reason'			=> array('VCHAR_UNI', ''),
						'subject'			=> array('VCHAR_UNI', ''),
						'message'			=> array('MTEXT_UNI', ''),
						'delivery'			=> array('VCHAR:10', ''),
						'delivered'			=> array('BOOL', 0),
					),
					'PRIMARY_KEY'	=> 'request_id',
					'KEYS'			=> array(
						'request_time'	=> array('INDEX', 'request_time'),
						'sender_ip'		=> array('INDEX', array('sender_ip', 'request_time')),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_contactadmin_requests',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_contactadmin_enabled', 1)),
			array('config.add', array('bryxfr_contactadmin_method', 'email')),
			array('config.add', array('bryxfr_contactadmin_recipients', 'admins')),
			array('config.add', array('bryxfr_contactadmin_bot_id', 0)),
			array('config.add', array('bryxfr_contactadmin_forum_id', 0)),
			array('config.add', array('bryxfr_contactadmin_captcha', 1)),
			array('config.add', array('bryxfr_contactadmin_consent', 1)),
			array('config.add', array('bryxfr_contactadmin_hourly_limit', 3)),
			array('config.add', array('bryxfr_contactadmin_retention', 30)),
			array('config.add', array('bryxfr_contactadmin_purge_last', 0, true)),
			array('config.add', array('bryxfr_contactadmin_alert_last', 0, true)),
			array('config_text.add', array('bryxfr_contactadmin_reasons', '')),

			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_BRYXFR_CONTACTADMIN')),
			array('module.add', array('acp', 'ACP_BRYXFR_CONTACTADMIN', array(
				'module_basename'	=> '\bryxfr\contactadmin\acp\main_module',
				'modes'				=> array('settings', 'requests'),
			))),
		);
	}
}
