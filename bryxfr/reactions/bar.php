<?php
/**
 *
 * Reactions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\reactions;

/**
 * Builds the reactions bar of a post, for the topic page and for the AJAX answers.
 */
class bar
{
	/** @var int Latest members named in the tooltips of a post */
	const NAMES = 10;

	/** @var manager */
	protected $manager;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param manager					$manager
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\user				$user
	 */
	public function __construct(manager $manager, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\user $user)
	{
		$this->manager = $manager;
		$this->helper = $helper;
		$this->language = $language;
		$this->user = $user;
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

		$latest = array();
		foreach (array_keys($counts) as $post_id)
		{
			$latest[$post_id] = $this->manager->latest($post_id, self::NAMES);
		}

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
		$this->language->add_lang('common', 'bryxfr/reactions');

		$items = $choices = array();
		foreach (manager::TYPES as $type => $emoji)
		{
			$label = $this->language->lang('BRYXFR_REACTIONS_' . strtoupper($type));
			$url = $can_react ? $this->url($post_id, ($own === $type) ? 'none' : $type) : '';

			if (!empty($counts[$type]))
			{
				$items[] = array(
					'TYPE'		=> $type,
					'EMOJI'		=> $emoji,
					'COUNT'		=> $counts[$type],
					'TITLE'		=> $label . $this->language->lang('COLON') . ' ' . $this->names($type, $counts[$type], $latest),
					'S_OWN'		=> $own === $type,
					'U_REACT'	=> $url,
				);
			}

			if ($can_react)
			{
				$choices[] = array(
					'TYPE'		=> $type,
					'EMOJI'		=> $emoji,
					'LABEL'		=> $label,
					'S_OWN'		=> $own === $type,
					'U_REACT'	=> $url,
				);
			}
		}

		return array(
			'POST_ID'	=> (int) $post_id,
			'TOTAL'		=> array_sum($counts),
			'S_SHOW'	=> $items || $can_react,
			'U_WHO'		=> $this->helper->route('bryxfr_reactions_who', array('post_id' => (int) $post_id)),
			'items'		=> $items,
			'choices'	=> $choices,
		);
	}

	/**
	 * Link that adds, changes or removes a reaction.
	 *
	 * @param int		$post_id
	 * @param string	$type
	 * @return string
	 */
	public function url($post_id, $type)
	{
		return $this->helper->route('bryxfr_reactions_react', array(
			'post_id'	=> (int) $post_id,
			'type'		=> $type,
			'hash'		=> generate_link_hash('bryxfr_reactions_' . (int) $post_id),
		));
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
				$names[] = ((int) $row['user_id'] === (int) $this->user->data['user_id']) ? $this->language->lang('BRYXFR_REACTIONS_YOU') : $row['username'];
			}
		}

		$others = $count - count($names);
		$text = implode($this->language->lang('COMMA_SEPARATOR'), $names);

		if ($others > 0)
		{
			$text = ($names) ? $this->language->lang('BRYXFR_REACTIONS_AND_OTHERS', $others, $text) : $this->language->lang('BRYXFR_REACTIONS_MEMBERS', $others);
		}

		return $text;
	}
}
