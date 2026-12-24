<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\migrations;

/**
 * AI Assistant 1.0.0: tables, settings and permissions. The assistant is off until an administrator turns it on.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_aiassistant_enabled']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	/**
	 * phpBB drops the name of a long table from the names of its indexes on SQLite, where they are shared by the whole
	 * database: each of them has a name of its own.
	 */
	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_aiassistant_jobs'		=> array(
					'COLUMNS'		=> array(
						'job_id'		=> array('UINT', null, 'auto_increment'),
						'job_type'		=> array('VCHAR:20', ''),
						'job_status'	=> array('TINT:1', 0),
						'job_key'		=> array('VCHAR:100', ''),
						'forum_id'		=> array('UINT', 0),
						'topic_id'		=> array('UINT', 0),
						'post_id'		=> array('UINT', 0),
						'user_id'		=> array('UINT', 0),
						'job_attempts'	=> array('TINT:3', 0),
						'job_created'	=> array('TIMESTAMP', 0),
						'job_next'		=> array('TIMESTAMP', 0),
						'job_started'	=> array('TIMESTAMP', 0),
						'job_finished'	=> array('TIMESTAMP', 0),
						'job_error'		=> array('VCHAR:20', ''),
						'job_data'		=> array('MTEXT_UNI', ''),
						'job_result'	=> array('MTEXT_UNI', ''),
					),
					'PRIMARY_KEY'	=> 'job_id',
					'KEYS'			=> array(
						'state'			=> array('INDEX', array('job_status', 'job_next')),
						'job_topic'		=> array('INDEX', 'topic_id'),
						'job_user'		=> array('INDEX', array('user_id', 'job_created')),
					),
				),
				$this->table_prefix . 'bryxfr_aiassistant_calls'	=> array(
					'COLUMNS'		=> array(
						'call_id'		=> array('UINT', null, 'auto_increment'),
						'call_time'		=> array('TIMESTAMP', 0),
						'call_type'		=> array('VCHAR:20', ''),
						'user_id'		=> array('UINT', 0),
						'call_model'	=> array('VCHAR:100', ''),
						'call_outcome'	=> array('VCHAR:20', ''),
						'call_input'	=> array('UINT', 0),
						'call_output'	=> array('UINT', 0),
						'call_searches'	=> array('UINT', 0),
						'call_cost'		=> array('UINT:10', 0),
					),
					'PRIMARY_KEY'	=> 'call_id',
					'KEYS'			=> array(
						'call_time'		=> array('INDEX', 'call_time'),
						'call_user'		=> array('INDEX', 'user_id'),
					),
				),
				$this->table_prefix . 'bryxfr_aiassistant_members'	=> array(
					'COLUMNS'		=> array(
						'user_id'		=> array('UINT', 0),
						'accepted_time'	=> array('TIMESTAMP', 0),
					),
					'PRIMARY_KEY'	=> 'user_id',
				),
				$this->table_prefix . 'bryxfr_aiassistant_publications'	=> array(
					'COLUMNS'		=> array(
						'publication_id'			=> array('UINT', null, 'auto_increment'),
						'forum_id'					=> array('UINT', 0),
						'publication_enabled'		=> array('BOOL', 1),
						'publication_themes'		=> array('MTEXT_UNI', ''),
						'publication_instructions'	=> array('MTEXT_UNI', ''),
						'publication_days'			=> array('USINT', 7),
						'publication_mode'			=> array('TINT:1', 0),
						'publication_search'		=> array('BOOL', 0),
						'publication_next'			=> array('TIMESTAMP', 0),
						'publication_count'			=> array('UINT', 0),
					),
					'PRIMARY_KEY'	=> 'publication_id',
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_aiassistant_jobs',
				$this->table_prefix . 'bryxfr_aiassistant_calls',
				$this->table_prefix . 'bryxfr_aiassistant_members',
				$this->table_prefix . 'bryxfr_aiassistant_publications',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_aiassistant_enabled', 0)),
			array('config.add', array('bryxfr_aiassistant_model', 'claude-sonnet-5-6')),
			array('config.add', array('bryxfr_aiassistant_custom_model', '')),
			array('config.add', array('bryxfr_aiassistant_custom_input', '')),
			array('config.add', array('bryxfr_aiassistant_custom_output', '')),
			array('config.add', array('bryxfr_aiassistant_monthly_limit', 10)),
			array('config.add', array('bryxfr_aiassistant_daily_limit', 20)),
			array('config.add', array('bryxfr_aiassistant_talk_forum', 0)),
			array('config.add', array('bryxfr_aiassistant_answer_forums', '')),
			array('config.add', array('bryxfr_aiassistant_answer_delay', 24)),
			array('config_text.add', array('bryxfr_aiassistant_instructions', '')),

			array('config.add', array('bryxfr_aiassistant_user_id', 0)),
			array('config.add', array('bryxfr_aiassistant_rank_id', 0)),
			array('config.add', array('bryxfr_aiassistant_wake', 0, true)),
			array('config.add', array('bryxfr_aiassistant_prune_last', 0, true)),
			array('config.add', array('bryxfr_aiassistant_failures', 0, true)),
			array('config.add', array('bryxfr_aiassistant_pause_until', 0, true)),
			array('config.add', array('bryxfr_aiassistant_last_error', '', true)),
			array('config.add', array('bryxfr_aiassistant_last_error_time', 0, true)),

			array('permission.add', array('a_bryxfr_aiassistant')),
			array('permission.add', array('u_bryxfr_aiassistant')),
			array('if', array(
				array('permission.role_exists', array('ROLE_ADMIN_FULL')),
				array('permission.permission_set', array('ROLE_ADMIN_FULL', 'a_bryxfr_aiassistant')),
			)),
			array('permission.permission_set', array('ADMINISTRATORS', 'u_bryxfr_aiassistant', 'group')),
			array('permission.permission_set', array('GLOBAL_MODERATORS', 'u_bryxfr_aiassistant', 'group')),
		);
	}
}
