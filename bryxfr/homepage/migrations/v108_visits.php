<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\migrations;

/**
 * Home Panel 1.0.8: visits and history of the totals of the activity block, unless the former Activity Overview
 * extension left them.
 */
class v108_visits extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_a24h_history');
	}

	public static function depends_on()
	{
		return array('\bryxfr\homepage\migrations\v108_activity');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_a24h_visits'	=> array(
					'COLUMNS'		=> array(
						'visit_key'		=> array('VCHAR:20', ''),
						'user_id'		=> array('UINT', 0),
						'visit_hidden'	=> array('BOOL', 0),
						'visit_time'	=> array('TIMESTAMP', 0),
					),
					'PRIMARY_KEY'	=> 'visit_key',
					'KEYS'			=> array(
						'visit_time'	=> array('INDEX', array('visit_time')),
					),
				),
				$this->table_prefix . 'bryxfr_a24h_history'	=> array(
					'COLUMNS'		=> array(
						'history_span'	=> array('UINT', 0),
						'history_slot'	=> array('TIMESTAMP', 0),
						'history_total'	=> array('UINT', 0),
						'history_time'	=> array('TIMESTAMP', 0),
					),
					'PRIMARY_KEY'	=> array('history_span', 'history_slot'),
					'KEYS'			=> array(
						'history_slot'	=> array('INDEX', array('history_slot')),
					),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_a24h_visits',
				$this->table_prefix . 'bryxfr_a24h_history',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'carry_record'))),
		);
	}

	/**
	 * Carries the record kept by Activity Overview before 1.0.3 into the history, when it is less than six weeks old.
	 *
	 * @return void
	 */
	public function carry_record()
	{
		$count = (int) $this->config['bryxfr_activity24hours_record'];
		$time = (int) $this->config['bryxfr_activity24hours_record_time'];
		$period = (int) $this->config['bryxfr_activity24hours_record_period'];

		if ($count && $period && $time >= time() - 3628800)
		{
			$sql = 'INSERT INTO ' . $this->table_prefix . 'bryxfr_a24h_history ' . $this->db->sql_build_array('INSERT', array(
				'history_span'	=> $period,
				'history_slot'	=> $time - $time % 3600,
				'history_total'	=> $count,
				'history_time'	=> $time,
			));
			$this->db->sql_query($sql);
		}
	}
}
