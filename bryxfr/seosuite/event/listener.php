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
 * Meta description, share previews and structured data of the board index, the forums and the topics.
 *
 * Every value comes from data phpBB has already loaded for the page: no SQL query is added. The page address is
 * phpBB's canonical URL (U_CANONICAL), so an extension that rewrites the links of phpBB also rewrites it.
 */
class listener implements EventSubscriberInterface
{
	/** Prefix of the configuration keys. */
	public const CONFIG_PREFIX = 'bryxfr_seosuite_';

	/** Length of the meta description, in characters. */
	public const DESCRIPTION_LENGTH = 160;

	/** Length of the post text given in the structured data, in characters. */
	public const ARTICLE_LENGTH = 500;

	/** Length of the text of a reply given in the structured data, in characters. */
	public const COMMENT_LENGTH = 300;

	/** BBCodes whose content never goes into a description: quotes, attachments, image addresses, content meant for some users and notes of moderators. */
	public const REMOVED_BBCODES = array('quote', 'attachment', 'img', 'spoiler', 'hidden', 'mod');

	/** Among them, the ones with content that everyone may see: the share image is not looked for in the others. */
	public const OPEN_BBCODES = array('quote', 'attachment', 'img');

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

	/** @var array|null BBCodes whose content stays out of the descriptions; null until they are read */
	protected $removed_bbcodes;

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
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\event\dispatcher_interface $dispatcher, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\textformatter\utils_interface $text_utils)
	{
		$this->config = $config;
		$this->dispatcher = $dispatcher;
		$this->language = $language;
		$this->template = $template;
		$this->text_utils = $text_utils;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.index_modify_page_title'			=> 'describe_index',
			'core.viewforum_modify_page_title'		=> 'describe_forum',
			'core.viewtopic_modify_post_row'		=> 'read_post',
			'core.viewtopic_modify_page_title'		=> 'describe_topic',
			'core.page_footer'						=> 'assign_tags',
		);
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
			$description = $this->shorten($this->post_text((string) $forum_data['forum_desc']), self::DESCRIPTION_LENGTH);
		}

		// A category, a link or a forum without visible topic is a thin page: kept out of the search results, its
		// links still followed.
		$thin = (int) $forum_data['forum_type'] !== FORUM_POST || (int) $forum_data['forum_topics_approved'] === 0;

		$this->page = array(
			'type'			=> 'forum',
			'title'			=> $this->plain_text((string) $forum_data['forum_name'], 0, true),
			'description'	=> ($description !== '') ? $description : $this->plain_text((string) $this->config['site_desc'], self::DESCRIPTION_LENGTH, true),
			'noindex'		=> $thin,
		);
	}

	/**
	 * Topic page: the first post of the topic is read when it is shown, otherwise the first post of the page; the
	 * replies that follow the first post of the topic on the page, and the first image of the posts of the page.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function read_post($event)
	{
		$row = $event['row'];
		$topic_data = $event['topic_data'];
		$is_first_post = (int) $row['post_id'] === (int) $topic_data['topic_first_post_id'];

		if (!empty($row['hide_post']) || (int) $row['post_visibility'] !== ITEM_APPROVED)
		{
			return;
		}

		if (!isset($this->page['type']) || $this->page['type'] !== 'topic')
		{
			$this->page = array('type' => 'topic', 'comments' => array(), 'image' => '');
		}

		if ($this->page['image'] === '')
		{
			$this->page['image'] = $this->post_image((string) $row['post_text']);
		}

		$post = array(
			'first'		=> $is_first_post,
			'text'		=> $this->post_text((string) $row['post_text']),
			'time'		=> (int) $row['post_time'],
			'username'	=> get_username_string('username', (int) $row['user_id'], $row['username'], '', $row['post_username']),
		);

		if (!isset($this->page['post']) || $is_first_post)
		{
			$this->page['post'] = $post;
		}
		else if (!empty($this->page['post']['first']))
		{
			$this->page['comments'][] = $post;
		}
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
		$comments = isset($this->page['comments']) ? $this->page['comments'] : array();
		$image = isset($this->page['image']) ? $this->page['image'] : '';
		$title = $this->plain_text(censor_text((string) $topic_data['topic_title']), 0, true);
		$description = ($post !== null) ? $this->shorten($post['text'], self::DESCRIPTION_LENGTH) : '';

		$this->page = array(
			'type'			=> 'topic',
			'title'			=> $title,
			'description'	=> ($description !== '') ? $description : $title,
			'post'			=> $post,
			'comments'		=> $comments,
			'image'			=> $image,
			'replies'		=> max(0, (int) $topic_data['topic_posts_approved'] - 1),
			'views'			=> (int) $topic_data['topic_views'],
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

		if (!empty($this->page['noindex']))
		{
			// The canonical address, assigned by phpBB after describe_forum(), would contradict it
			$this->template->assign_var('U_CANONICAL', '');
		}

		$url = htmlspecialchars_decode((string) $this->template->retrieve_var('U_CANONICAL'), ENT_COMPAT);
		$url = preg_match('~\Ahttps?://~i', $url) ? $url : '';

		$this->template->assign_var('S_BRYXFR_SEOSUITE_NOINDEX', !empty($this->page['noindex']));
		$tags = array(
			array('name', 'description', $this->page['description']),
		);

		if (!empty($this->config[self::CONFIG_PREFIX . 'opengraph']))
		{
			$image = !empty($this->page['image']) ? $this->page['image'] : images::url((string) $this->config[self::CONFIG_PREFIX . 'image']);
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

			$this->template->assign_block_vars('bryxfr_seosuite', array(
				'ATTRIBUTE'	=> $tag[0],
				'KEY'		=> $tag[1],
				'CONTENT'	=> utf8_htmlspecialchars($tag[2]),
			));
		}

		$data = !empty($this->config[self::CONFIG_PREFIX . 'jsonld']) ? $this->structured_data($url) : null;

		if ($data !== null)
		{
			// Hexadecimal escapes keep "</script>" or HTML out of the script element.
			$this->template->assign_var('BRYXFR_SEOSUITE_JSONLD', json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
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
		$data = array(
			'@context'				=> 'https://schema.org',
			'@type'					=> 'DiscussionForumPosting',
			'mainEntityOfPage'		=> $url,
			'url'					=> $url,
			'headline'				=> $this->page['title'],
			'text'					=> ($post['text'] !== '') ? $this->shorten($post['text'], self::ARTICLE_LENGTH) : $this->page['title'],
			'datePublished'			=> gmdate('c', $post['time']),
			'author'				=> $this->person($post['username']),
			'commentCount'			=> $this->page['replies'],
			'interactionStatistic'	=> array(
				$this->counter('CommentAction', $this->page['replies']),
				$this->counter('ViewAction', $this->page['views']),
			),
		);

		if ($this->page['image'] !== '')
		{
			$data['image'] = $this->page['image'];
		}

		foreach ($this->page['comments'] as $comment)
		{
			// Reply made only of a picture, a smiley or a quote
			if ($comment['text'] === '')
			{
				continue;
			}

			$data['comment'][] = array(
				'@type'			=> 'Comment',
				'text'			=> $this->shorten($comment['text'], self::COMMENT_LENGTH),
				'datePublished'	=> gmdate('c', $comment['time']),
				'author'		=> $this->person($comment['username']),
			);
		}

		return $data;
	}

	/**
	 * Author of a post: the name only, the profiles of the members are not meant for search engines.
	 *
	 * @param string $username
	 * @return array
	 */
	protected function person($username)
	{
		return array(
			'@type'	=> 'Person',
			'name'	=> $this->plain_text((string) $username, 0, true),
		);
	}

	/**
	 * Interaction counter of schema.org.
	 *
	 * @param string	$type	CommentAction or ViewAction
	 * @param int		$count
	 * @return array
	 */
	protected function counter($type, $count)
	{
		return array(
			'@type'					=> 'InteractionCounter',
			'interactionType'		=> 'https://schema.org/' . $type,
			'userInteractionCount'	=> (int) $count,
		);
	}

	/**
	 * Share image of a stored post: its first [img], out of the content meant for some users. Attachments go through
	 * download/file.php, which robots do not read: they are never taken.
	 *
	 * @param string $text Post text as stored by phpBB
	 * @return string Address, empty when there is none
	 */
	protected function post_image($text)
	{
		if (strpos($text, '<IMG ') === false)
		{
			return '';
		}

		$text = $this->remove_bbcodes($text, array_diff($this->removed_bbcodes(), self::OPEN_BBCODES));

		return preg_match('~<IMG\b[^>]*\ssrc="(https?://[^"]+)"~', $text, $match) ? htmlspecialchars_decode($match[1], ENT_QUOTES) : '';
	}

	/**
	 * Plain text of a stored post: quotes, attachments, smilies and restricted content removed, censored.
	 *
	 * @param string $text Post text as stored by phpBB
	 * @return string
	 */
	protected function post_text($text)
	{
		if (preg_match('#^<[rt][ >]#', $text))
		{
			$text = $this->remove_bbcodes($text, $this->removed_bbcodes());

			// Smilies are kept in the stored text as <E> elements.
			$text = preg_replace('#<E>.*?</E>#s', '', $text);
			$text = utf8_htmlspecialchars($this->text_utils->clean_formatting($text));
		}
		else
		{
			// Post of a board older than phpBB 3.2, not converted yet: its text is not XML.
			strip_bbcode($text);
		}

		return $this->plain_text(censor_text($text), 0, true);
	}

	/**
	 * Stored text without some BBCodes and their content.
	 *
	 * @param string	$text		Post text as stored by phpBB, in XML
	 * @param array		$bbcodes	BBCode names
	 * @return string
	 */
	protected function remove_bbcodes($text, array $bbcodes)
	{
		// Not allowed in XML, although phpBB keeps them: text copied from some documents
		$text = str_replace(array("\xEF\xBF\xBE", "\xEF\xBF\xBF"), '', $text);

		foreach ($bbcodes as $bbcode)
		{
			$text = $this->text_utils->remove_bbcode($text, $bbcode);
		}

		return $text;
	}

	/**
	 * BBCodes whose content stays out of the descriptions, read once per page.
	 *
	 * @return array
	 */
	protected function removed_bbcodes()
	{
		if ($this->removed_bbcodes === null)
		{
			$removed_bbcodes = self::REMOVED_BBCODES;

			/**
			 * Change the BBCodes whose content stays out of the descriptions
			 *
			 * @event bryxfr.seosuite.removed_bbcodes
			 * @var array	removed_bbcodes		BBCode names
			 * @since 1.0.0
			 */
			$vars = array('removed_bbcodes');
			extract($this->dispatcher->trigger_event('bryxfr.seosuite.removed_bbcodes', compact($vars)));

			$this->removed_bbcodes = $removed_bbcodes;
		}

		return $this->removed_bbcodes;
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
	 * Open Graph locale of the user language: "en-gb" gives "en_GB", "fr" gives "fr_FR" and "de-x-sie" gives "de_DE".
	 *
	 * @return string
	 */
	protected function locale()
	{
		if (!preg_match('/^([a-z]{2,3})(?:[-_]([a-z]{2})(?![a-z]))?/i', (string) $this->language->lang('USER_LANG'), $match))
		{
			return '';
		}

		return strtolower($match[1]) . '_' . strtoupper($match[2] ?? $match[1]);
	}
}
