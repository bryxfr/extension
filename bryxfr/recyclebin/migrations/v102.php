<?php

/**
 * Corbeille 1.0.13 (19/12/2026) : dossier <upload_path>/recyclebin protégé par un .htaccess qui refuse tout accès HTTP et
 * un index.htm vide (store::make_dir() les crée aussi pour une première sauvegarde).
 * Retour arrière : ces deux fichiers retirés, pour que v101 puisse effacer le dossier.
 */
namespace bryxfr\recyclebin\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

class v102 extends \phpbb\db\migration\migration
{
	/** Fichiers de protection du dossier. */
	private const FILES = array('.htaccess', 'index.htm');

	public static function depends_on()
	{
		return array('\\bryxfr\\recyclebin\\migrations\\v101');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'protect'))),
		);
	}

	public function revert_data()
	{
		return array(
			array('custom', array(array($this, 'unprotect'))),
		);
	}

	/** Dossier existant : fichiers de protection ajoutés. */
	public function protect()
	{
		$root = $this->root();

		if ($root === '' || !is_dir($root) || is_link($root))
		{
			return;
		}

		if (!is_file($root . '/.htaccess'))
		{
			@file_put_contents($root . '/.htaccess', "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder Allow,Deny\n\tDeny from All\n</IfModule>\n");
		}

		if (!is_file($root . '/index.htm'))
		{
			@file_put_contents($root . '/index.htm', '');
		}
	}

	public function unprotect()
	{
		$root = $this->root();

		if ($root === '' || !is_dir($root) || is_link($root))
		{
			return;
		}

		foreach (self::FILES as $name)
		{
			if (is_file($root . '/' . $name))
			{
				@unlink($root . '/' . $name);
			}
		}
	}

	/** Dossier <upload_path>/recyclebin, vide si upload_path n'est pas sûr. */
	private function root(): string
	{
		$path = trim((string) ($this->config['upload_path'] ?? ''));

		if ($path === '' || strpos($path, '..') !== false)
		{
			return '';
		}

		return rtrim((strpos($path, '/') === 0) ? $path : $this->phpbb_root_path . $path, '/') . '/recyclebin';
	}
}
