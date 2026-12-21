<?php
/**
 *
 * SEO Meta. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seometa\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Meta description, share previews and structured data of the board index, the forums and the topics.
 *
 * Every value comes from data phpBB has already loaded for the page: no SQL query is added. The page address is
 * phpBB's canonical URL (U_CANONICAL), so an extension that rewrites the links of phpBB also rewrites it.
 */
class listener implements EventSubscriberInterface
{
	/** Prefix of the configuration keys. */
	public const CONFIG_PREFIX = 'bryxfr_seometa_';

	/** Length of the meta description, in characters. */
	public const DESCRIPTION_LENGTH = 160;

	/** Length of the post text given in the structured data, in characters. */
	public const ARTICLE_LENGTH = 500;

	/** BBCodes whose content never goes into a description: quotes, attachments and content meant for some users. */
	public const REMOVED_BBCODES = array('quote', 'attachment', 'spoiler', 'hidden');

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\event\dispatcher_interface */
	protected $dispatcher;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\textformatter\utils_interface */
	protected $text_utils;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var array|null Page being described: type, title, description and more; null on other pages */
	protected $page;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config					$config
	 * @param \phpbb\event\dispatcher_interface		$dispatcher
	 * @param \phpbb\language\language				$language
	 * @param \phpbb\template\template				$template
	 * @param \phpbb\textformatter\utils_interface	$text_utils
	 * @param string								$root_path
	 * @param string								$php_ext
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\event\dispatcher_interface $dispatcher, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\textformatter\utils_interface $text_utils, $root_path, $php_ext)
	{
		$this->config = $config;
		$this->dispatcher = $dispatcher;
		$this->language = $language;
		$this->template = $template;
		$this->text_utils = $text_utils;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.acp_board_config_edit_add'		=> 'add_acp_settings',
			'core.index_modify_page_title'			=> 'describe_index',
			'core.viewforum_modify_page_title'		=> 'describe_forum',
			'core.viewtopic_modify_post_row'		=> 'read_post',
			'core.viewtopic_modify_page_title'		=> 'describe_topic',
			'core.page_footer'						=> 'assign_tags',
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

		$this->language->add_lang('acp_seometa', 'bryxfr/seometa');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_seometa'				=> 'ACP_BRYXFR_SEOMETA',
			self::CONFIG_PREFIX . 'opengraph'	=> array('lang' => 'ACP_BRYXFR_SEOMETA_OPENGRAPH', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			self::CONFIG_PREFIX . 'jsonld'		=> array('lang' => 'ACP_BRYXFR_SEOMETA_JSONLD', 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true),
			self::CONFIG_PREFIX . 'image'		=> array('lang' => 'ACP_BRYXFR_SEOMETA_IMAGE', 'validate' => 'url', 'type' => 'url:40:255', 'explain' => true),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Board index.
	 *
	 * @return void
	 */
	public function describe_index()
	{
		$this->page = array(
			'type'			=> 'index',
			'title'			=> $this->plain_text((string) $this->config['sitename'], 0, true),
			'description'	=> $this->plain_text((string) $this->config['site_desc'], self::DESCRIPTION_LENGTH, true),
		);
	}

	/**
	 * Forum page; a link or a category keeps its description too.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function describe_forum($event)
	{
		$forum_data = $event['forum_data'];
		$description = '';

		if (!empty($forum_data['forum_desc']))
		{
			$description = generate_text_for_display($forum_data['forum_desc'], $forum_data['forum_desc_uid'], $forum_data['forum_desc_bitfield'], $forum_data['forum_desc_options']);
			$description = $this->plain_text(strip_tags($description), self::DESCRIPTION_LENGTH, true);
		}

		$this->page = array(
			'type'			=> 'forum',
			'title'			=> $this->plain_text((string) $forum_data['forum_name'], 0, true),
			'description'	=> ($description !== '') ? $description : $this->plain_text((string) $this->config['site_desc'], self::DESCRIPTION_LENGTH, true),
		);
	}

	/**
	 * Topic page: the first post of the topic is read when it is shown, otherwise the first post of the page.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function read_post($event)
	{
		$row = $event['row'];
		$topic_data = $event['topic_data'];
		$is_first_post = (int) $row['post_id'] === (int) $topic_data['topic_first_post_id'];

		if ((isset($this->page['post']) && !$is_first_post) || !empty($row['hide_post']) || (int) $row['post_visibility'] !== ITEM_APPROVED)
		{
			return;
		}

		$this->page = array(
			'type'	=> 'topic',
			'post'	=> array(
				'first'		=> $is_first_post,
				'text'		=> $this->post_text((string) $row['post_text']),
				'time'		=> (int) $row['post_time'],
				'user_id'	=> (int) $row['user_id'],
				'username'	=> ((int) $row['user_id'] === ANONYMOUS && $row['post_username'] !== '') ? $row['post_username'] : $row['username'],
			),
		);
	}

	/**
	 * Topic page: title and counters, once the posts are read.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function describe_topic($event)
	{
		$topic_data = $event['topic_data'];
		$post = isset($this->page['post']) ? $this->page['post'] : null;
		$title = $this->plain_text(censor_text((string) $topic_data['topic_title']), 0, true);
		$description = ($post !== null) ? $this->shorten($post['text'], self::DESCRIPTION_LENGTH) : '';

		$this->page = array(
			'type'			=> 'topic',
			'title'			=> $title,
			'description'	=> ($description !== '') ? $description : $title,
			'post'			=> $post,
			'replies'		=> max(0, (int) $topic_data['topic_posts_approved'] - 1),
			'topic_time'	=> (int) $topic_data['topic_time'],
		);
	}

	/**
	 * Template variables of the described page, assigned before the page is rendered.
	 *
	 * @return void
	 */
	public function assign_tags()
	{
		if (empty($this->page['title']))
		{
			return;
		}

		$url = htmlspecialchars_decode((string) $this->template->retrieve_var('U_CANONICAL'), ENT_COMPAT);
		$tags = array(
			array('name', 'description', $this->page['description']),
		);

		if (!empty($this->config[self::CONFIG_PREFIX . 'opengraph']))
		{
			$image = (string) $this->config[self::CONFIG_PREFIX . 'image'];
			$tags = array_merge($tags, array(
				array('property', 'og:site_name', $this->plain_text((string) $this->config['sitename'], 0, true)),
				array('property', 'og:type', ($this->page['type'] === 'topic') ? 'article' : 'website'),
				array('property', 'og:title', $this->page['title']),
				array('property', 'og:description', $this->page['description']),
				array('property', 'og:url', $url),
				array('property', 'og:locale', $this->locale()),
				array('property', 'og:image', $image),
				array('name', 'twitter:card', ($image !== '') ? 'summary_large_image' : 'summary'),
				array('name', 'twitter:title', $this->page['title']),
				array('name', 'twitter:description', $this->page['description']),
			));
		}

		foreach ($tags as $tag)
		{
			if ($tag[2] === '')
			{
				continue;
			}

			$this->template->assign_block_vars('bryxfr_seometa', array(
				'ATTRIBUTE'	=> $tag[0],
				'KEY'		=> $tag[1],
				'CONTENT'	=> utf8_htmlspecialchars($tag[2]),
			));
		}

		$data = !empty($this->config[self::CONFIG_PREFIX . 'jsonld']) ? $this->structured_data($url) : null;

		if ($data !== null)
		{
			// Hexadecimal escapes keep "</script>" or HTML out of the script element.
			$this->template->assign_var('BRYXFR_SEOMETA_JSONLD', json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
		}
	}

	/**
	 * schema.org data: WebSite on the board index, DiscussionForumPosting on the page that shows the first post.
	 *
	 * @param string $url Canonical URL of the page
	 * @return array|null
	 */
	protected function structured_data($url)
	{
		if ($url === '')
		{
			return null;
		}

		if ($this->page['type'] === 'index')
		{
			$data = array(
				'@context'	=> 'https://schema.org',
				'@type'		=> 'WebSite',
				'name'		=> $this->page['title'],
				'url'		=> $url,
			);

			if ($this->page['description'] !== '')
			{
				$data['description'] = $this->page['description'];
			}

			return $data;
		}

		if ($this->page['type'] !== 'topic' || empty($this->page['post']['first']))
		{
			return null;
		}

		$post = $this->page['post'];
		$author = array(
			'@type'	=> 'Person',
			'name'	=> $this->plain_text((string) $post['username'], 0, true),
		);

		if ($post['user_id'] !== ANONYMOUS)
		{
			$author['url'] = generate_board_url() . '/' . htmlspecialchars_decode(append_sid('memberlist.' . $this->php_ext, 'mode=viewprofile&amp;u=' . $post['user_id'], true, ''), ENT_COMPAT);
		}

		return array(
			'@context'				=> 'https://schema.org',
			'@type'					=> 'DiscussionForumPosting',
			'headline'				=> $this->page['title'],
			'text'					=> $this->shorten($post['text'], self::ARTICLE_LENGTH),
			'url'					=> $url,
			'datePublished'			=> gmdate('c', $post['time']),
			'author'				=> $author,
			'commentCount'			=> $this->page['replies'],
			'interactionStatistic'	=> array(
				'@type'					=> 'InteractionCounter',
				'interactionType'		=> 'https://schema.org/CommentAction',
				'userInteractionCount'	=> $this->page['replies'],
			),
		);
	}

	/**
	 * Plain text of a stored post: quotes, attachments, smilies and restricted content removed, censored.
	 *
	 * @param string $text Post text as stored by phpBB
	 * @return string
	 */
	protected function post_text($text)
	{
		$removed_bbcodes = self::REMOVED_BBCODES;

		/**
		 * Change the BBCodes whose content stays out of the descriptions
		 *
		 * @event bryxfr.seometa.removed_bbcodes
		 * @var array	removed_bbcodes		BBCode names
		 * @since 1.0.0
		 */
		$vars = array('removed_bbcodes');
		extract($this->dispatcher->trigger_event('bryxfr.seometa.removed_bbcodes', compact($vars)));

		foreach ($removed_bbcodes as $bbcode)
		{
			$text = $this->text_utils->remove_bbcode($text, $bbcode);
		}

		// Smilies are kept in the stored text as <E> elements.
		$text = preg_replace('#<E>.*?</E>#s', '', $text);
		$text = $this->text_utils->clean_formatting($text);

		return $this->plain_text(censor_text($text), 0, true);
	}

	/**
	 * Text on one line, without HTML entities.
	 *
	 * @param string	$text		Text
	 * @param int		$length		Largest length in characters, 0 for no limit
	 * @param bool		$encoded	Whether the text holds HTML entities
	 * @return string
	 */
	protected function plain_text($text, $length = 0, $encoded = false)
	{
		if ($encoded)
		{
			$text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
		}

		$text = trim(preg_replace('/\s+/u', ' ', $text));

		return $length ? $this->shorten($text, $length) : $text;
	}

	/**
	 * Text cut on a word, with an ellipsis when it is cut.
	 *
	 * @param string	$text	Plain text on one line
	 * @param int		$length	Largest length in characters, ellipsis included
	 * @return string
	 */
	protected function shorten($text, $length)
	{
		if (utf8_strlen($text) <= $length)
		{
			return $text;
		}

		$cut = utf8_substr($text, 0, $length - 1);
		$space = utf8_strrpos($cut, ' ');

		if ($space !== false && $space > $length / 2)
		{
			$cut = utf8_substr($cut, 0, $space);
		}

		return rtrim($cut, " ,.;:!?-") . '…';
	}

	/**
	 * Open Graph locale of the user language: "en-gb" gives "en_GB".
	 *
	 * @return string
	 */
	protected function locale()
	{
		$parts = explode('-', str_replace('_', '-', (string) $this->language->lang('USER_LANG')));

		return strtolower($parts[0]) . (isset($parts[1]) ? '_' . strtoupper($parts[1]) : '');
	}
}
