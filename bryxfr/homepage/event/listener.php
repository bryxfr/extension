<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\event;

use bryxfr\homepage\panel;
use bryxfr\homepage\settings;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shows the panel above the board index.
 */
class listener implements EventSubscriberInterface
{
	/** @var panel */
	protected $panel;

	/** @var \phpbb\config\config */
	protected $config;

	/**
	 * Constructor
	 *
	 * @param panel					$panel
	 * @param \phpbb\config\config	$config
	 */
	public function __construct(panel $panel, \phpbb\config\config $config)
	{
		$this->panel = $panel;
		$this->config = $config;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.index_modify_page_title'	=> 'show_panel',
		);
	}

	/**
	 * Board index: the panel, when it is enabled.
	 *
	 * @return void
	 */
	public function show_panel()
	{
		if (!empty($this->config[settings::ENABLED]))
		{
			$this->panel->assign();
		}
	}
}
