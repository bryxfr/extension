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

use bryxfr\seosuite\robots\generator as robots;
use bryxfr\seosuite\sitemap\generator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Settings in the ACP and renewal of the sitemap when what guests can read changes.
 */
class sitemap_listener implements EventSubscriberInterface
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var generator */
	protected $generator;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var robots */
	protected $robots;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config		$config
	 * @param generator					$generator
	 * @param \phpbb\language\language	$language
	 * @param robots					$robots
	 */
	public function __construct(\phpbb\config\config $config, generator $generator, \phpbb\language\language $language, robots $robots)
	{
		$this->config = $config;
		$this->generator = $generator;
		$this->language = $language;
		$this->robots = $robots;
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
	 * ACP › Board configuration › Board settings: the settings of the sitemap, once the migration v103_settings has run.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'settings' || !isset($this->config[generator::ENABLED]))
		{
			return;
		}

		$this->language->add_lang('acp_sitemap', 'bryxfr/seosuite');

		$prefix = generator::CONFIG_PREFIX;
		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_seosuite_sitemap'	=> 'ACP_BRYXFR_SEOSUITE_SITEMAP',
			generator::ENABLED					=> array('lang' => 'ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			$prefix . 'urls_per_file'			=> array('lang' => 'ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE', 'validate' => 'int:' . generator::MIN_URLS . ':' . generator::MAX_URLS, 'type' => 'number:' . generator::MIN_URLS . ':' . generator::MAX_URLS, 'explain' => true),
			$prefix . 'cache_time'				=> array('lang' => 'ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME', 'validate' => 'int:' . generator::MIN_CACHE_TIME . ':' . generator::MAX_CACHE_TIME, 'type' => 'number:' . generator::MIN_CACHE_TIME . ':' . generator::MAX_CACHE_TIME, 'explain' => true, 'append' => ' ' . $this->language->lang('MINUTES')),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;

		// New settings apply at once, in robots.txt too: it lists the sitemap when it is served.
		if ($event['submit'])
		{
			$this->generator->invalidate();
			$this->robots->clear();
		}
	}

	/**
	 * The sitemap is built again at the next request, when it is served.
	 *
	 * @return void
	 */
	public function invalidate()
	{
		if ($this->generator->is_enabled())
		{
			$this->generator->invalidate();
		}
	}
}
