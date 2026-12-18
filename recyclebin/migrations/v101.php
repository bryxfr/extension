<?php

/**
 * Corbeille 1.0.4 (18/12/2026) : date de prise en charge d'un élément (item_lock), pour la restauration et l'effacement
 * exclusifs et la reprise d'une action interrompue ; table des lignes gardées créée si une installation partielle de
 * la 1.0.0 l'a laissée absente.
 * Retour arrière (suppression des données) : fichiers gardés effacés du dossier <upload_path>/recyclebin, puis colonne
 * retirée ; les tables sont retirées par v100.
 */
namespace bryxfr\recyclebin\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

class v101 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_column_exists($this->table_prefix . 'recyclebin', 'item_lock')
			&& $this->db_tools->sql_table_exists($this->table_prefix . 'recyclebin_rows');
	}

	public static function depends_on()
	{
		return array('\\bryxfr\\recyclebin\\migrations\\v100');
	}

	public function update_schema()
	{
		return array('add_columns' => array(
			$this->table_prefix . 'recyclebin' => array(
				'item_lock' => array('TIMESTAMP', 0),
			),
		));
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'rows_table'))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'files_remove'))),
		);
	}

	public function revert_schema()
	{
		return array('drop_columns' => array(
			$this->table_prefix . 'recyclebin' => array('item_lock'),
		));
	}

	/** Dossiers des éléments (<upload_path>/recyclebin/<numéro>) et leurs fichiers, sans jamais sortir de ce dossier. */
	public function files_remove()
	{
		$path = trim((string) ($this->config['upload_path'] ?? ''));

		if ($path === '' || strpos($path, '..') !== false)
		{
			return;
		}
		$root = rtrim((strpos($path, '/') === 0) ? $path : $this->phpbb_root_path . $path, '/') . '/recyclebin';

		if (!is_dir($root) || is_link($root))
		{
			return;
		}

		foreach ((array) @scandir($root) as $item)
		{
			$directory = $root . '/' . $item;

			if (!is_string($item) || !preg_match('/\A[0-9]+\z/', $item) || !is_dir($directory) || is_link($directory))
			{
				continue;
			}

			foreach ((array) @scandir($directory) as $name)
			{
				if (is_string($name) && preg_match('/\A[A-Za-z0-9_][A-Za-z0-9_.-]{0,254}\z/D', $name) && is_file($directory . '/' . $name))
				{
					@unlink($directory . '/' . $name);
				}
			}
			@rmdir($directory);
		}
		@rmdir($root);
	}

	/** Table recyclebin_rows absente (installation 1.0.0 interrompue) : créée comme dans v100. */
	public function rows_table()
	{
		if ($this->db_tools->sql_table_exists($this->table_prefix . 'recyclebin_rows'))
		{
			return;
		}

		$this->db_tools->sql_create_table($this->table_prefix . 'recyclebin_rows', array(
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
		));
	}
}
