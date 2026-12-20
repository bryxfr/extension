<?php
/**
*
* Code Ami - environnement de test
*
* Prise en compte des en-têtes X-Forwarded-* envoyés par un proxy
* (GitHub Codespaces, tunnel HTTPS) afin que phpBB génère des adresses
* correctes. Ce fichier n'est utilisé que dans le conteneur de test.
*
* @copyright (c) Code Ami
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

if (PHP_SAPI !== 'cli')
{
	if (!empty($_SERVER['HTTP_X_FORWARDED_HOST']))
	{
		$codeami_hosts = explode(',', $_SERVER['HTTP_X_FORWARDED_HOST']);
		$_SERVER['HTTP_HOST'] = trim($codeami_hosts[0]);
		unset($codeami_hosts);
	}

	if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https')
	{
		$_SERVER['HTTPS'] = 'on';
		$_SERVER['SERVER_PORT'] = 443;
	}
}
