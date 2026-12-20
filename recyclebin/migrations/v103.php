<?php

/**
 * Corbeille 1.0.17 (20/12/2026) : noms préfixés par le vendor bryxfr. Tables recyclebin et recyclebin_rows renommées
 * bryxfr_recyclebin et bryxfr_recyclebin_rows (contenu gardé), réglages hs_recyclebin_* repris sous bryxfr_recyclebin_*
 * avec leurs valeurs, module de l'ACP ACP_RECYCLEBIN renommé ACP_BRYXFR_RECYCLEBIN.
 * Retour arrière : anciens noms remis (réglages à vide), pour que v100 retire tables, réglages et module comme avant.
 */
namespace bryxfr\recyclebin\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

class v103 extends \phpbb\db\migration\container_aware_migration
{
	/** Tables : ancien nom court => nouveau nom court. */
	private const TABLES = array(
		'recyclebin'		=> 'bryxfr_recyclebin',
		'recyclebin_rows'	=> 'bryxfr_recyclebin_rows',
	);

	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_recyclebin')
			&& isset($this->config['bryxfr_recyclebin_days']);
	}

	public static function depends_on()
	{
		return array('\\bryxfr\\recyclebin\\migrations\\v102');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'tables_rename'), array(false))),

			array('config.add', array('bryxfr_recyclebin_days', (int) ($this->config['hs_recyclebin_days'] ?? 30))),
			array('config.add', array('bryxfr_recyclebin_purge_last', (int) ($this->config['hs_recyclebin_purge_last'] ?? 0), true)),
			array('config.remove', array('hs_recyclebin_days')),
			array('config.remove', array('hs_recyclebin_purge_last')),

			array('custom', array(array($this, 'module_rename'), array('ACP_RECYCLEBIN', 'ACP_BRYXFR_RECYCLEBIN'))),
		);
	}

	public function revert_data()
	{
		// Réglages : phpBB défait lui-même les config.add et config.remove de update_data(), avant ces étapes.
		return array(
			array('custom', array(array($this, 'module_rename'), array('ACP_BRYXFR_RECYCLEBIN', 'ACP_RECYCLEBIN'))),
			array('custom', array(array($this, 'tables_rename'), array(true))),
		);
	}

	/**
	 * Renomme les tables de la corbeille (sens normal, ou retour arrière avec $revert). Une table absente sous l'ancien
	 * nom, ou déjà présente sous le nouveau, est laissée telle quelle : l'étape peut être rejouée.
	 */
	public function tables_rename($revert)
	{
		foreach (self::TABLES as $old => $new)
		{
			$from = $this->table_prefix . ($revert ? $new : $old);
			$to = $this->table_prefix . ($revert ? $old : $new);

			if (!$this->db_tools->sql_table_exists($from) || $this->db_tools->sql_table_exists($to))
			{
				continue;
			}

			foreach ($this->rename_statements($from, $to) as $sql)
			{
				$this->db->sql_query($sql);
			}
		}
	}

	/** Renomme la catégorie et le mode du module de l'ACP de l'extension, puis vide le cache des modules. */
	public function module_rename($from, $to)
	{
		$sql = 'UPDATE ' . $this->table_prefix . "modules
			SET module_langname = '" . $this->db->sql_escape($to) . "'
			WHERE module_class = 'acp'
				AND module_langname = '" . $this->db->sql_escape($from) . "'
				AND " . $this->db->sql_in_set('module_basename', array('', '\\bryxfr\\recyclebin\\acp\\main_module', 'bryxfr\\recyclebin\\acp\\main_module'));
		$this->db->sql_query($sql);

		$this->container->get('module.manager')->remove_cache_file('acp');
	}

	/**
	 * Requêtes de renommage d'une table selon la base. PostgreSQL : la séquence de la clé (<table>_seq) suit, pour
	 * que phpBB la retrouve et l'efface avec la table. Oracle : la séquence reste liée au déclencheur de la table.
	 */
	protected function rename_statements($from, $to)
	{
		switch ($this->db->get_sql_layer())
		{
			case 'mssql_odbc':
			case 'mssqlnative':
				return array("EXEC sp_rename '" . $from . "', '" . $to . "'");

			case 'postgres':
				return array(
					'ALTER TABLE ' . $from . ' RENAME TO ' . $to,
					'ALTER SEQUENCE IF EXISTS ' . $from . '_seq RENAME TO ' . $to . '_seq',
				);

			default:
				// MySQL, MariaDB, SQLite 3, Oracle.
				return array('ALTER TABLE ' . $from . ' RENAME TO ' . $to);
		}
	}
}
