<?php
/**
*
* phpBB extensions test environment
*
* Support for the X-Forwarded-* headers sent by a proxy (GitHub Codespaces,
* HTTPS tunnel) so that phpBB generates correct URLs. This file is only used
* in the test container.
*
* @copyright (c) Bryx, https://github.com/bryxfr
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

if (PHP_SAPI !== 'cli')
{
	if (!empty($_SERVER['HTTP_X_FORWARDED_HOST']))
	{
		$forwarded_hosts = explode(',', $_SERVER['HTTP_X_FORWARDED_HOST']);
		$_SERVER['HTTP_HOST'] = trim($forwarded_hosts[0]);
		unset($forwarded_hosts);
	}

	if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https')
	{
		$_SERVER['HTTPS'] = 'on';
		$_SERVER['SERVER_PORT'] = 443;
	}
}
