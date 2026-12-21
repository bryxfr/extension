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
 * Contact Admin 1.0.1: follow-up of the requests, checks of the guests, attempts of the visual confirmation and
 * attachments.
 */
class v101 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_column_exists($this->table_prefix . 'bryxfr_contactadmin_requests', 'request_status');
	}

	public static function depends_on()
	{
		return array('\bryxfr\contactadmin\migrations\v100');
	}

	public function update_schema()
	{
		return array(
			'add_columns'	=> array(
				$this->table_prefix . 'bryxfr_contactadmin_requests'	=> array(
					'topic_id'			=> array('ULINT', 0),
					'request_status'	=> array('TINT:1', 0),
					'request_note'		=> array('TEXT_UNI', ''),
					'response_url'		=> array('VCHAR_UNI', ''),
					'handled_by'		=> array('ULINT', 0),
					'handled_time'		=> array('TIMESTAMP', 0),
				),
			),
			'add_index'		=> array(
				$this->table_prefix . 'bryxfr_contactadmin_requests'	=> array(
					'request_status'	=> array('request_status', 'request_time'),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_keys'		=> array(
				$this->table_prefix . 'bryxfr_contactadmin_requests'	=> array(
					'request_status',
				),
			),
			'drop_columns'	=> array(
				$this->table_prefix . 'bryxfr_contactadmin_requests'	=> array(
					'topic_id',
					'request_status',
					'request_note',
					'response_url',
					'handled_by',
					'handled_time',
				),
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_contactadmin_check_name', 0)),
			array('config.add', array('bryxfr_contactadmin_check_email', 0)),
			array('config.add', array('bryxfr_contactadmin_max_attempts', 0)),
			array('config.add', array('bryxfr_contactadmin_attachments', 0)),
		);
	}
}
