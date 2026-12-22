<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset\fresh;

/**
 * Settings of config.php, with the prefix of the new tables and without any shared cache.
 */
class config_file extends \phpbb\config_php_file
{
	/** @var string */
	protected $prefix;

	/**
	 * @param string $root_path
	 * @param string $php_ext
	 * @param string $prefix
	 */
	public function __construct($root_path, $php_ext, $prefix)
	{
		parent::__construct($root_path, $php_ext);

		$this->prefix = $prefix;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_all()
	{
		return array_merge(parent::get_all(), array(
			'table_prefix'	=> $this->prefix,
			'acm_type'		=> 'phpbb\\cache\\driver\\dummy',
		));
	}

	/**
	 * {@inheritdoc}
	 */
	public function get($variable)
	{
		$values = $this->get_all();

		return isset($values[$variable]) ? $values[$variable] : null;
	}
}
