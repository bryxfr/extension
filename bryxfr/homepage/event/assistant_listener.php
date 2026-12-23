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

use bryxfr\homepage\settings;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Texts of the panel offered to AI Assistant (bryxfr/aiassistant), which helps to write them. Nothing happens without it.
 */
class assistant_listener implements EventSubscriberInterface
{
	/** Start of the keys of the texts */
	const KEY = 'homepage_';

	/** Longest text asked to the assistant, in characters */
	const LIMIT = 10000;

	/** @var settings */
	protected $settings;

	/** @var \phpbb\language\language */
	protected $language;

	/**
	 * Constructor
	 *
	 * @param settings					$settings
	 * @param \phpbb\language\language	$language
	 */
	public function __construct(settings $settings, \phpbb\language\language $language)
	{
		$this->settings = $settings;
		$this->language = $language;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'bryxfr.aiassistant.board_texts'		=> 'add_texts',
			'bryxfr.aiassistant.save_board_text'	=> 'save_text',
		);
	}

	/**
	 * Adds the texts of the panel to those the assistant can help to write.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_texts($event)
	{
		$this->language->add_lang(array('common', 'info_acp_homepage'), 'bryxfr/homepage');

		$settings = $this->settings->get();
		$texts = $event['texts'];

		foreach (settings::TEXT_BLOCKS as $name)
		{
			$block = $settings[$name];

			$texts[self::KEY . $name] = array(
				'group'	=> $this->language->lang('ACP_BRYXFR_HOMEPAGE'),
				'label'	=> $this->language->lang('BRYXFR_HOMEPAGE_' . strtoupper($name)),
				'text'	=> html_entity_decode(generate_text_for_edit($block['text'], $block['uid'], $block['flags'])['text'], ENT_QUOTES, 'UTF-8'),
				'limit'	=> self::LIMIT,
				'auth'	=> 'a_board',
			);
		}

		$event['texts'] = $texts;
	}

	/**
	 * Saves a text of the panel that the administrator accepted.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function save_text($event)
	{
		foreach (settings::TEXT_BLOCKS as $name)
		{
			if ($event['key'] === self::KEY . $name)
			{
				$settings = $this->settings->get();
				$settings[$name] = settings::with_text($settings[$name], utf8_htmlspecialchars($event['text']));
				$this->settings->set($settings);

				$event['saved'] = true;
			}
		}
	}
}
