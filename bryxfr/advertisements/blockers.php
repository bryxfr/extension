<?php
/**
 *
 * Advertisements. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\advertisements;

/**
 * Message shown to the visitors who block the advertisements, and what the privacy policy says about advertising.
 *
 * The page only holds the message: a script of the browser tells whether to show it, and nothing comes back here.
 */
class blockers
{
	/** @var int Longest message, in characters */
	const MESSAGE_MAX = 500;

	/** @var string Address parameter that shows the message to an administrator */
	const PREVIEW = 'bryxfr_support';

	/** @var slots */
	protected $slots;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/**
	 * Constructor
	 *
	 * @param slots						$slots
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\language\language	$language
	 */
	public function __construct(slots $slots, \phpbb\config\config $config, \phpbb\language\language $language)
	{
		$this->slots = $slots;
		$this->config = $config;
		$this->language = $language;
	}

	/**
	 * Whether the message is on.
	 *
	 * @return bool
	 */
	public function is_enabled()
	{
		return !empty($this->config[slots::CONFIG_PREFIX . 'adblock']);
	}

	/**
	 * Whether the members see the message, and not only the guests. Before the migration that adds this setting, the
	 * message was for everyone who sees the advertisements.
	 *
	 * @return bool
	 */
	public function is_for_members()
	{
		return $this->setting('adblock_members', $this->is_enabled());
	}

	/**
	 * Whether the privacy policy of the board gets a part about advertising.
	 *
	 * @return bool
	 */
	public function is_explained()
	{
		return $this->setting('privacy', true);
	}

	/**
	 * Whether the board shows at least one advertisement, on any page.
	 *
	 * @return bool
	 */
	public function has_advertisements()
	{
		return !empty($this->config[slots::CONFIG_PREFIX . 'enabled']) && $this->slots->sources($this->client());
	}

	/**
	 * Template variables of the message.
	 *
	 * @param bool $preview Shown at once, whatever the browser does
	 * @return array
	 */
	public function message($preview)
	{
		$this->language->add_lang('common', 'bryxfr/advertisements');

		$message = $this->slots->message();

		return array(
			'TEXT'		=> $message !== '' ? $message : $this->language->lang('BRYXFR_ADS_ADBLOCK'),
			'ANCHOR'	=> $this->is_explained() ? '#bryxfr-support-why' : '',
			'ADSENSE'	=> in_array('adsense', $this->slots->sources($this->client()), true),
			'PREVIEW'	=> $preview,
		);
	}

	/**
	 * Parts of the privacy policy about advertising: only what the board does.
	 *
	 * @return array Texts by title
	 */
	public function explanations()
	{
		$this->language->add_lang('privacy', 'bryxfr/advertisements');

		$sources = $this->slots->sources($this->client());
		$images = array_intersect(array('image', 'remote'), $sources);
		$parts = array_keys(array_filter(array(
			'WHY'		=> true,
			'ADSENSE'	=> in_array('adsense', $sources, true),
			'IMAGES'	=> $images && !in_array('remote', $sources, true),
			'REMOTE'	=> in_array('remote', $sources, true),
			'STATS'		=> $images && !empty($this->config[slots::CONFIG_PREFIX . 'stats']),
			'BLOCKERS'	=> $this->is_enabled(),
		)));
		$explanations = array();

		foreach ($parts as $part)
		{
			$title = $this->language->lang('BRYXFR_ADS_PRIVACY_' . $part);
			$explanations[$title] = $this->language->lang('BRYXFR_ADS_PRIVACY_' . $part . '_EXPLAIN', $this->config['sitename']);
		}

		return $explanations;
	}

	/**
	 * Yes or no setting, which works before the migration that adds it has run.
	 *
	 * @param string	$name
	 * @param bool		$default
	 * @return bool
	 */
	protected function setting($name, $default)
	{
		$name = slots::CONFIG_PREFIX . $name;

		return isset($this->config[$name]) ? (bool) $this->config[$name] : $default;
	}

	/**
	 * AdSense publisher ID.
	 *
	 * @return string
	 */
	protected function client()
	{
		return (string) $this->config[slots::CONFIG_PREFIX . 'client'];
	}
}
