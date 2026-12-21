<?php
/**
 *
 * Sitemap. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\sitemap\event;

use bryxfr\sitemap\generator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Settings in the ACP and renewal of the sitemap when what guests can read changes.
 */
class listener implements EventSubscriberInterface
{
	/** @var generator */
	protected $generator;

	/** @var \phpbb\language\language */
	protected $language;

	/**
	 * Constructor
	 *
	 * @param generator					$generator
	 * @param \phpbb\language\language	$language
	 */
	public function __construct(generator $generator, \phpbb\language\language $language)
	{
		$this->generator = $generator;
		$this->language = $language;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.acp_board_config_edit_add'			=> 'add_acp_settings',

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
	 * ACP › Board configuration › Board settings: the settings of the extension.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'settings')
		{
			return;
		}

		$this->language->add_lang('acp_sitemap', 'bryxfr/sitemap');

		$prefix = generator::CONFIG_PREFIX;
		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_sitemap'		=> 'ACP_BRYXFR_SITEMAP',
			$prefix . 'urls_per_file'	=> array('lang' => 'ACP_BRYXFR_SITEMAP_URLS_PER_FILE', 'validate' => 'int:' . generator::MIN_URLS . ':' . generator::MAX_URLS, 'type' => 'number:' . generator::MIN_URLS . ':' . generator::MAX_URLS, 'explain' => true),
			$prefix . 'cache_time'		=> array('lang' => 'ACP_BRYXFR_SITEMAP_CACHE_TIME', 'validate' => 'int:' . generator::MIN_CACHE_TIME . ':' . generator::MAX_CACHE_TIME, 'type' => 'number:' . generator::MIN_CACHE_TIME . ':' . generator::MAX_CACHE_TIME, 'explain' => true, 'append' => ' ' . $this->language->lang('MINUTES')),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;

		// New settings apply at once.
		if ($event['submit'])
		{
			$this->generator->invalidate();
		}
	}

	/**
	 * The sitemap is built again at the next request.
	 *
	 * @return void
	 */
	public function invalidate()
	{
		$this->generator->invalidate();
	}
}
