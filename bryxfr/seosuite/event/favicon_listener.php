<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\event;

use bryxfr\seosuite\images;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Favicon of the pages of the board and of the ACP.
 */
class favicon_listener implements EventSubscriberInterface
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\template\template */
	protected $template;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\template\template	$template
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\template\template $template)
	{
		$this->config = $config;
		$this->template = $template;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.adm_page_header'	=> 'assign_favicon',
			'core.page_header'		=> 'assign_favicon',
		);
	}

	/**
	 * Template variables of the favicon. Apple devices take a PNG file for their home screen.
	 *
	 * @return void
	 */
	public function assign_favicon()
	{
		$name = (string) $this->config[listener::CONFIG_PREFIX . 'favicon'];
		$type = images::type($name);

		$this->template->assign_vars(array(
			'BRYXFR_SEOSUITE_FAVICON_TYPE'		=> $type,
			'S_BRYXFR_SEOSUITE_FAVICON_TOUCH'	=> $type === 'image/png',
			'U_BRYXFR_SEOSUITE_FAVICON'			=> images::url($name),
		));
	}
}
