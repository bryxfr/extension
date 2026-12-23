<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\migrations;

/**
 * Theme Editor 1.0.25: tables of the published versions of the themes, which also hold the publications that wait
 * for their date. What each theme shows today is its first version.
 */
class v1025 extends \phpbb\db\migration\migration
{
	/** @var int Versions kept for each theme */
	const VERSIONS = 20;

	public function effectively_installed()
	{
		return isset($this->config['bryxfr_theme_versions']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\theme\migrations\v1021');
	}

	public function update_schema()
	{
		return array(
			'add_tables'	=> array(
				$this->table_prefix . 'bryxfr_theme_version'		=> array(
					'COLUMNS'		=> array(
						'version_id'		=> array('UINT', null, 'auto_increment'),
						'theme_id'			=> array('UINT', 0),
						'user_id'			=> array('ULINT', 0),
						'version_time'		=> array('TIMESTAMP', 0),
						'version_planned'	=> array('BOOL', 0),
						'version_changes'	=> array('MTEXT_UNI', ''),
					),
					'PRIMARY_KEY'	=> 'version_id',
					'KEYS'			=> array(
						'theme_id'			=> array('INDEX', 'theme_id'),
						'version_planned'	=> array('INDEX', 'version_planned'),
					),
				),
				$this->table_prefix . 'bryxfr_theme_version_data'	=> array(
					'COLUMNS'		=> array(
						'version_id'	=> array('UINT', 0),
						'data_key'		=> array('VCHAR:255', ''),
						'data_value'	=> array('MTEXT_UNI', ''),
					),
					'PRIMARY_KEY'	=> array('version_id', 'data_key'),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_tables'	=> array(
				$this->table_prefix . 'bryxfr_theme_version_data',
				$this->table_prefix . 'bryxfr_theme_version',
			),
		);
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'first_versions'))),
			array('config.add', array('bryxfr_theme_versions', self::VERSIONS)),
		);
	}

	/**
	 * Keeps what each theme shows today, without what waits in its drafts.
	 *
	 * @return void
	 */
	public function first_versions()
	{
		$themes = $versions = array();

		$sql = 'SELECT theme_id, theme_time
			FROM ' . $this->table_prefix . 'bryxfr_theme';
		$result = $this->db->sql_query($sql);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$themes[(int) $row['theme_id']] = (int) $row['theme_time'];
		}
		$this->db->sql_freeresult($result);

		foreach ($themes as $theme_id => $time)
		{
			$sql = 'INSERT INTO ' . $this->table_prefix . 'bryxfr_theme_version ' . $this->db->sql_build_array('INSERT', array(
				'theme_id'			=> $theme_id,
				'version_time'		=> $time,
				'version_changes'	=> '[]',
			));
			$this->db->sql_query($sql);
			$versions[$theme_id] = (int) $this->db->sql_nextid();
		}

		foreach ($versions as $theme_id => $version_id)
		{
			$this->copy_published($theme_id, $version_id);
		}
	}

	/**
	 * Copies the published part of the resources of a theme to its version.
	 *
	 * @param int $theme_id
	 * @param int $version_id
	 * @return void
	 */
	protected function copy_published($theme_id, $version_id)
	{
		$sql = 'SELECT data_key, data_value
			FROM ' . $this->table_prefix . 'bryxfr_theme_data
			WHERE theme_id = ' . (int) $theme_id;
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		foreach ($rows as $row)
		{
			$data = json_decode($row['data_value'], true);
			if (!isset($data['active']))
			{
				continue;
			}

			$sql = 'INSERT INTO ' . $this->table_prefix . 'bryxfr_theme_version_data ' . $this->db->sql_build_array('INSERT', array(
				'version_id'	=> (int) $version_id,
				'data_key'		=> $row['data_key'],
				'data_value'	=> json_encode(array(
					'active'			=> $data['active'],
					'active_options'	=> isset($data['active_options']) ? $data['active_options'] : array(),
				)),
			));
			$this->db->sql_query($sql);
		}
	}
}
