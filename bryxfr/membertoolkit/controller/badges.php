<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\controller;

use bryxfr\membertoolkit\badges\rules;
use bryxfr\membertoolkit\features;

/**
 * Page that explains points, levels and badges, with the progress of the member who reads it.
 */
class badges
{
	/** @var rules */
	protected $rules;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param rules								$rules
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(rules $rules, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->rules = $rules;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * Levels and badges page.
	 *
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function page()
	{
		$this->language->add_lang('badges', 'bryxfr/membertoolkit');

		if (!$this->config[features::BADGES])
		{
			return $this->helper->message('BRYXFR_MTK_BADGES_OFF', array(), 'INFORMATION', 404);
		}

		// Reactions are explained only while members can react and earn points for it.
		$reactions = (bool) $this->config[features::REACTIONS];
		$topic_points = (int) $this->config[rules::CONFIG_PREFIX . 'topic_points'];
		$reaction_points = (int) $this->config[rules::CONFIG_PREFIX . 'reaction_points'];

		$counters = $this->counters();
		$points = ($counters !== null) ? $this->rules->points($counters) : 0;
		$current = ($counters !== null) ? $this->rules->level($points) : null;

		$this->template->assign_block_vars('bryxfr_mtk_badges_rules', array('TEXT' => $this->language->lang('BRYXFR_MTK_BADGES_RULE_POSTS')));
		if ($topic_points)
		{
			$this->template->assign_block_vars('bryxfr_mtk_badges_rules', array('TEXT' => $this->language->lang('BRYXFR_MTK_BADGES_RULE_TOPICS', $topic_points)));
		}
		if ($reactions && $reaction_points)
		{
			$this->template->assign_block_vars('bryxfr_mtk_badges_rules', array('TEXT' => $this->language->lang('BRYXFR_MTK_BADGES_RULE_REACTIONS', $reaction_points)));
		}

		foreach (rules::LEVELS as $from => $key)
		{
			$this->template->assign_block_vars('bryxfr_mtk_badges_levels', array(
				'KEY'			=> $key,
				'NAME'			=> $this->language->lang('BRYXFR_MTK_BADGES_LEVEL_' . strtoupper($key)),
				'FROM'			=> $this->language->lang('BRYXFR_MTK_BADGES_FROM', $from),
				'S_CURRENT'		=> $current !== null && $current['key'] === $key,
				'S_REACHED'		=> $current !== null && $points >= $from,
			));
		}

		$badges = $this->rules->badges(($counters !== null) ? $counters : array('posts' => 0, 'topics' => 0, 'reactions' => 0, 'days' => 0));
		foreach ($badges as $key => $badge)
		{
			if ($badge['source'] === 'reactions' && !$reactions)
			{
				continue;
			}

			$this->template->assign_block_vars('bryxfr_mtk_badges_badges', array(
				'ICON'		=> $badge['icon'],
				'NAME'		=> $this->language->lang('BRYXFR_MTK_BADGES_BADGE_' . strtoupper($key)),
				'EXPLAIN'	=> $this->language->lang('BRYXFR_MTK_BADGES_BADGE_' . strtoupper($key) . '_EXPLAIN'),
				'PROGRESS'	=> ($counters !== null && !$badge['earned']) ? $this->language->lang(($badge['source'] === 'days') ? 'BRYXFR_MTK_BADGES_PROGRESS_DAYS' : 'BRYXFR_MTK_BADGES_PROGRESS', min($badge['value'], $badge['threshold']), $badge['threshold']) : '',
				'PERCENT'	=> ($counters !== null) ? (int) floor(100 * min($badge['value'], $badge['threshold']) / $badge['threshold']) : 0,
				'S_EARNED'	=> $counters !== null && $badge['earned'],
			));
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_MTK_BADGES'			=> true,
			'S_BRYXFR_MTK_BADGES_MEMBER'	=> $counters !== null,
			'BRYXFR_MTK_BADGES_LEVEL'		=> ($current !== null) ? $this->language->lang('BRYXFR_MTK_BADGES_LEVEL_' . strtoupper($current['key'])) : '',
			'BRYXFR_MTK_BADGES_LEVEL_KEY'	=> ($current !== null) ? $current['key'] : '',
			'BRYXFR_MTK_BADGES_POINTS'		=> $this->language->lang('BRYXFR_MTK_BADGES_POINTS', $points),
			'BRYXFR_MTK_BADGES_NEXT'		=> ($current !== null && $current['next']) ? $this->language->lang('BRYXFR_MTK_BADGES_NEXT', $current['next'] - $points) : '',
			'BRYXFR_MTK_BADGES_PERCENT'		=> ($current !== null && $current['next']) ? (int) floor(100 * ($points - $current['from']) / ($current['next'] - $current['from'])) : 100,
		));

		return $this->helper->render('@bryxfr_membertoolkit/badges_body.html', $this->language->lang('BRYXFR_MTK_BADGES_PAGE'));
	}

	/**
	 * Counters of the member who reads the page, or null for guests and bots.
	 *
	 * @return array|null
	 */
	protected function counters()
	{
		if (empty($this->user->data['is_registered']) || !empty($this->user->data['is_bot']))
		{
			return null;
		}

		// The session already holds the whole users table row.
		return $this->rules->counters($this->user->data);
	}
}
