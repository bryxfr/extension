<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\reactions;

/**
 * Builds the reactions bar of a post, for the topic page and for the AJAX answers.
 */
class bar
{
	/** @var int Latest members named in the tooltips of a post */
	public const NAMES = 10;

	/** @var int Length of the excerpts of the most appreciated posts, in characters */
	public const EXCERPT_LENGTH = 120;

	/** @var manager */
	protected $manager;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\textformatter\utils_interface */
	protected $utils;

	/**
	 * Constructor
	 *
	 * @param manager					$manager
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\user				$user
	 * @param \phpbb\textformatter\utils_interface	$utils
	 */
	public function __construct(manager $manager, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\user $user, \phpbb\textformatter\utils_interface $utils)
	{
		$this->manager = $manager;
		$this->helper = $helper;
		$this->language = $language;
		$this->user = $user;
		$this->utils = $utils;
	}

	/**
	 * Counters, own reactions and latest members of some posts, read at once for a page.
	 *
	 * @param array $post_ids
	 * @return array [counts, own, latest]
	 */
	public function load(array $post_ids)
	{
		$counts = $this->manager->counts($post_ids);
		$own = $this->manager->own(array_keys($counts), (int) $this->user->data['user_id']);

		// An update sends the file of the manager after this one: the names wait for it, the topics do not
		$latest = method_exists($this->manager, 'latest_by_post') ? $this->manager->latest_by_post(array_keys($counts), self::NAMES) : array();

		return array($counts, $own, $latest);
	}

	/**
	 * Template data of the bar of a post.
	 *
	 * @param int	$post_id
	 * @param bool	$can_react
	 * @param array	$counts	[type => count]
	 * @param string	$own	Reaction type of the current user, empty when none
	 * @param array	$latest	Rows of manager::latest()
	 * @return array
	 */
	public function build($post_id, $can_react, array $counts, $own, array $latest)
	{
		$this->language->add_lang('reactions', 'bryxfr/membertoolkit');

		$items = $choices = array();
		foreach (manager::TYPES as $type => $emoji)
		{
			$label = $this->language->lang('BRYXFR_MTK_REACTIONS_' . strtoupper($type));

			// A click on the reaction already chosen removes it
			$action = ($own === $type) ? 'none' : $type;

			if (!empty($counts[$type]))
			{
				$items[] = array(
					'TYPE'		=> $type,
					'ACTION'	=> $action,
					'EMOJI'		=> $emoji,
					'COUNT'		=> $counts[$type],
					'LABEL'		=> $label,
					'TITLE'		=> $label . $this->language->lang('COLON') . ' ' . $this->names($type, $counts[$type], $latest),
					'S_OWN'		=> $own === $type,
				);
			}

			if ($can_react)
			{
				$choices[] = array(
					'TYPE'		=> $type,
					'ACTION'	=> $action,
					'EMOJI'		=> $emoji,
					'LABEL'		=> $label,
					'S_OWN'		=> $own === $type,
				);
			}
		}

		return array(
			'POST_ID'		=> (int) $post_id,
			'TOTAL'			=> array_sum($counts),
			'S_SHOW'		=> $items || $can_react,
			'S_CAN_REACT'	=> (bool) $can_react,
			'U_ACTION'		=> $can_react ? $this->helper->route('bryxfr_membertoolkit_reactions_react', array('post_id' => (int) $post_id)) : '',
			'HASH'			=> $can_react ? generate_link_hash('bryxfr_mtk_reactions_' . (int) $post_id) : '',
			'U_WHO'			=> $this->helper->route('bryxfr_membertoolkit_reactions_who', array('post_id' => (int) $post_id)),
			'items'			=> $items,
			'choices'		=> $choices,
		);
	}

	/**
	 * Names of the latest members who chose a reaction, then the number of the others.
	 *
	 * @param string	$type
	 * @param int		$count
	 * @param array		$latest
	 * @return string Escaped text
	 */
	protected function names($type, $count, array $latest)
	{
		$names = array();
		foreach ($latest as $row)
		{
			if ($row['reaction_type'] === $type)
			{
				$names[] = ((int) $row['user_id'] === (int) $this->user->data['user_id']) ? $this->language->lang('BRYXFR_MTK_REACTIONS_YOU') : $row['username'];
			}
		}

		$others = $count - count($names);
		$text = implode($this->language->lang('COMMA_SEPARATOR'), $names);

		if ($others > 0)
		{
			$text = ($names) ? $this->language->lang('BRYXFR_MTK_REACTIONS_AND_OTHERS', $others, $text) : $this->language->lang('BRYXFR_MTK_REACTIONS_MEMBERS', $others);
		}

		return $text;
	}

	/**
	 * Plain text excerpt of a post: quotes and hidden content removed, words censored, shortened. Escaped for the page.
	 *
	 * @param string $text	Stored text of the post
	 * @param string $uid	BBCode uid of the post
	 * @return string
	 */
	public function excerpt($text, $uid)
	{
		if (preg_match('#^<[rt][ >]#', $text))
		{
			// Not allowed in XML, although phpBB keeps them: text copied from some documents
			$text = str_replace(array("\xEF\xBF\xBE", "\xEF\xBF\xBF"), '', $text);

			// Quotes, file names and addresses of images, notes of moderators, and content that the BBCodes of other
			// extensions hide: the box is also shown to guests
			foreach (array('quote', 'hidden', 'spoiler', 'attachment', 'img', 'mod') as $bbcode)
			{
				$text = $this->utils->remove_bbcode($text, $bbcode);
			}
			$text = utf8_htmlspecialchars($this->utils->clean_formatting($text));
		}
		else
		{
			// Post of a board older than phpBB 3.2, not converted yet: its text is not XML
			strip_bbcode($text, $uid);
		}
		$text = trim(preg_replace('/\s+/u', ' ', censor_text($text)));

		return truncate_string($text, self::EXCERPT_LENGTH, 255, false, $this->language->lang('ELLIPSIS'));
	}
}
