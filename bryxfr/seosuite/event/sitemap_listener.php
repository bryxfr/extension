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

use bryxfr\seosuite\sitemap\generator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Renewal of the sitemap when what guests can read changes.
 */
class sitemap_listener implements EventSubscriberInterface
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var generator */
	protected $generator;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config	$config
	 * @param generator				$generator
	 */
	public function __construct(\phpbb\config\config $config, generator $generator)
	{
		$this->config = $config;
		$this->generator = $generator;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			// Permissions (also cleared when a forum is created, copied or deleted).
			'core.acl_clear_prefetch_after'				=> 'invalidate',

			// Forums and topics.
			'core.acp_manage_forums_update_data_after'	=> 'invalidate',
			'core.approve_topics_after'					=> 'invalidate',
			'core.delete_topics_after_query'			=> 'invalidate',
			'core.move_topics_after'					=> 'invalidate',
			'core.set_topic_visibility_after'			=> 'invalidate',
		);
	}

	/**
	 * The sitemap is built again at the next request, when it is served.
	 *
	 * @return void
	 */
	public function invalidate()
	{
		if (!empty($this->config[generator::ENABLED]))
		{
			$this->generator->invalidate();
		}
	}
}
