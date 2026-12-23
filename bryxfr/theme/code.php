<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme;

/**
 * Style sheets, scripts and templates of a theme: names, code and the options that say who sees
 * a style sheet or a script, and on which pages.
 */
class code
{
	/** @var int Largest file, in bytes */
	const CODE_MAX = 262144;

	/** @var int Most style sheets or scripts in a theme */
	const FILES_MAX = 50;

	/** @var int Longest title of a file */
	const TITLE_MAX = 100;

	/** @var array Kinds of named files: resource key => extension of their names */
	const KINDS = array(
		'stylesheets'	=> 'css',
		'scripts'		=> 'js',
	);

	/** @var array Audiences of a file */
	const ROLES = array('admins', 'moderators', 'members', 'guests');

	/** @var array Pages of a file, and the script of each */
	const PAGES = array(
		'all'		=> '',
		'index'		=> 'index',
		'forums'	=> 'viewforum',
		'topics'	=> 'viewtopic',
		'other'		=> '',
	);

	/**
	 * Whether a name fits a style sheet or a script: lower case letters, digits, dots, dashes
	 * and underscores, with the extension of the kind.
	 *
	 * @param string $kind
	 * @param string $name
	 * @return bool
	 */
	public static function is_name($kind, $name)
	{
		return isset(self::KINDS[$kind]) && (bool) preg_match('#^[a-z0-9][a-z0-9._-]{0,59}\.' . self::KINDS[$kind] . '$#D', $name);
	}

	/**
	 * Code as it is stored: valid UTF-8 without NUL, with Unix line ends.
	 *
	 * @param string $code
	 * @return string
	 * @throws \InvalidArgumentException
	 */
	public static function clean($code)
	{
		if (strpos($code, "\0") !== false || !preg_match('//u', $code))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_CODE_ENCODING');
		}

		if (strlen($code) > self::CODE_MAX)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_CODE_TOO_LONG');
		}

		return str_replace(array("\r\n", "\r"), "\n", $code);
	}

	/**
	 * Template as it is stored: one final line end.
	 *
	 * @param string $code
	 * @return string
	 */
	public static function clean_template($code)
	{
		$code = rtrim(self::clean($code), "\n");

		return $code === '' ? '' : $code . "\n";
	}

	/**
	 * Options of a new file: every audience, every page, on.
	 *
	 * @param string $title
	 * @return array
	 */
	public static function defaults($title)
	{
		return array(
			'title'		=> $title,
			'roles'		=> self::ROLES,
			'pages'		=> array('all'),
			'disabled'	=> false,
		);
	}

	/**
	 * Options kept from a form.
	 *
	 * @param string	$title
	 * @param array		$roles
	 * @param array		$pages
	 * @param bool		$disabled
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	public static function options($title, array $roles, array $pages, $disabled)
	{
		$title = trim($title);
		if ($title === '' || utf8_strlen($title) > self::TITLE_MAX || preg_match('#[\x00-\x1f\x7f]#', $title))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_CODE_TITLE_INVALID');
		}

		$roles = array_values(array_intersect(self::ROLES, $roles));
		$pages = array_values(array_intersect(array_keys(self::PAGES), $pages));
		if (!$roles || !$pages)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_CODE_SCOPE_INVALID');
		}

		return array(
			'title'		=> $title,
			'roles'		=> $roles,
			'pages'		=> in_array('all', $pages, true) ? array('all') : $pages,
			'disabled'	=> (bool) $disabled,
		);
	}

	/**
	 * Options read from storage, completed if needed.
	 *
	 * @param mixed		$options
	 * @param string	$name
	 * @return array
	 */
	public static function stored_options($options, $name)
	{
		$defaults = self::defaults($name);

		return is_array($options) ? array_merge($defaults, array_intersect_key($options, $defaults)) : $defaults;
	}

	/**
	 * Whether a file is shown to this audience on this page.
	 *
	 * @param array		$options
	 * @param string	$role	One of ROLES
	 * @param string	$page	Script of the page, without extension
	 * @return bool
	 */
	public static function visible(array $options, $role, $page)
	{
		if (!empty($options['disabled']) || !in_array($role, (array) $options['roles'], true))
		{
			return false;
		}

		$pages = (array) $options['pages'];
		if (in_array('all', $pages, true))
		{
			return true;
		}

		$key = array_search($page, array('index' => 'index', 'forums' => 'viewforum', 'topics' => 'viewtopic'), true);

		return in_array($key === false ? 'other' : $key, $pages, true);
	}

	/**
	 * Audience of the current user.
	 *
	 * @param \phpbb\user $user
	 * @param \phpbb\auth\auth $auth
	 * @return string
	 */
	public static function role(\phpbb\user $user, \phpbb\auth\auth $auth)
	{
		if (empty($user->data['is_registered']) || !empty($user->data['is_bot']))
		{
			return 'guests';
		}

		if ((int) $user->data['user_type'] === USER_FOUNDER || $auth->acl_get('a_'))
		{
			return 'admins';
		}

		return ($auth->acl_get('m_') || $auth->acl_getf_global('m_')) ? 'moderators' : 'members';
	}
}
