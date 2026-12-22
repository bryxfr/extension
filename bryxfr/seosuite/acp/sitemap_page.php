<?php
/**
 *
 * SEO Suite. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seosuite\acp;

use bryxfr\seosuite\sitemap\generator;

/**
 * Settings of the sitemap
 */
class sitemap_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_SEOSUITE_SITEMAP_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_sitemap'								=> 'ACP_BRYXFR_SEOSUITE_SETTINGS',
			generator::ENABLED								=> $this->yes_no('ACP_BRYXFR_SEOSUITE_SITEMAP_ENABLED'),
			generator::CONFIG_PREFIX . 'urls_per_file'		=> $this->number('ACP_BRYXFR_SEOSUITE_SITEMAP_URLS_PER_FILE', generator::MIN_URLS, generator::MAX_URLS),
			generator::CONFIG_PREFIX . 'cache_time'			=> $this->number('ACP_BRYXFR_SEOSUITE_SITEMAP_CACHE_TIME', generator::MIN_CACHE_TIME, generator::MAX_CACHE_TIME, ' ' . $this->language->lang('MINUTES')),
		);
	}

	/**
	 * New settings apply at once, in robots.txt too: it lists the sitemap when it is served.
	 *
	 * {@inheritdoc}
	 */
	protected function save(array $values)
	{
		global $phpbb_container;

		parent::save($values);

		$phpbb_container->get('bryxfr.seosuite.sitemap.generator')->invalidate();
		$phpbb_container->get('bryxfr.seosuite.robots.generator')->clear();
	}
}
