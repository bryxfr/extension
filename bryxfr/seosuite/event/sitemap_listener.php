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
			'core.set_post_visibility_after'			=> 'change_posts',
			'core.set_topic_visibility_after'			=> 'invalidate',
			'core.submit_post_end'						=> 'edit_topic',
		);
	}

	/**
	 * A topic is approved, hidden or restored with its first post, whatever the page of the moderator.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function change_posts($event)
	{
		if ($event['is_starter'])
		{
			$this->invalidate();
		}
	}

	/**
	 * A topic may get another title, which its readable address carries.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function edit_topic($event)
	{
		$post = $event['data'];

		if ($event['mode'] === 'edit' && (int) $post['post_id'] === (int) $post['topic_first_post_id'])
		{
			$this->invalidate();
		}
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
