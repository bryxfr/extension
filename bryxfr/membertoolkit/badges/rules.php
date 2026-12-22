<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\badges;

use bryxfr\membertoolkit\features;

/**
 * Points, levels and badges of a member, computed from the counters of the member.
 */
class rules
{
	/** @var string Prefix of the settings */
	public const CONFIG_PREFIX = features::BADGES . '_';

	/** @var int Seconds in a day */
	public const DAY = 86400;

	/** @var array Levels by lowest number of points, in increasing order */
	public const LEVELS = array(
		0		=> 'newcomer',
		10		=> 'member',
		50		=> 'regular',
		200		=> 'seasoned',
		1000	=> 'expert',
		5000	=> 'legend',
	);

	/** @var array Badges: counter, threshold and Font Awesome icon */
	public const BADGES = array(
		'posts_1'		=> array('posts', 1, 'pencil'),
		'posts_100'		=> array('posts', 100, 'comments'),
		'posts_500'		=> array('posts', 500, 'commenting'),
		'posts_1000'	=> array('posts', 1000, 'trophy'),
		'posts_5000'	=> array('posts', 5000, 'diamond'),
		'topics_10'		=> array('topics', 10, 'lightbulb-o'),
		'topics_50'		=> array('topics', 50, 'bullhorn'),
		'reactions_10'	=> array('reactions', 10, 'heart'),
		'reactions_100'	=> array('reactions', 100, 'star'),
		'reactions_500'	=> array('reactions', 500, 'fire'),
		'days_365'		=> array('days', 365, 'birthday-cake'),
		'days_730'		=> array('days', 730, 'shield'),
		'days_1825'		=> array('days', 1825, 'hourglass-half'),
	);

	/** @var \phpbb\config\config */
	protected $config;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config $config
	 */
	public function __construct(\phpbb\config\config $config)
	{
		$this->config = $config;
	}

	/**
	 * Counters of a member from a users table row.
	 *
	 * @param array $row Fields user_posts, user_regdate, user_bryxfr_mtk_topics and user_bryxfr_mtk_reactions
	 * @return array posts, topics, reactions and days
	 */
	public function counters(array $row)
	{
		$regdate = (int) $row['user_regdate'];

		return array(
			'posts'		=> max(0, (int) $row['user_posts']),
			'topics'	=> max(0, (int) $row['user_bryxfr_mtk_topics']),
			'reactions'	=> max(0, (int) $row['user_bryxfr_mtk_reactions']),
			'days'		=> ($regdate > 0) ? intdiv(max(0, time() - $regdate), self::DAY) : 0,
		);
	}

	/**
	 * Points earned: one per post, and the set number per topic started and per reaction received.
	 *
	 * @param array $counters
	 * @return int
	 */
	public function points(array $counters)
	{
		return $counters['posts']
			+ $counters['topics'] * (int) $this->config[self::CONFIG_PREFIX . 'topic_points']
			+ $counters['reactions'] * (int) $this->config[self::CONFIG_PREFIX . 'reaction_points'];
	}

	/**
	 * Level reached with some points.
	 *
	 * @param int $points
	 * @return array rank (0 for the first level), key, from (lowest points) and next (points of the next level, 0 at the top)
	 */
	public function level($points)
	{
		$level = array('rank' => 0, 'key' => '', 'from' => 0, 'next' => 0);
		$rank = 0;

		foreach (self::LEVELS as $from => $key)
		{
			if ($points >= $from)
			{
				$level = array('rank' => $rank, 'key' => $key, 'from' => $from, 'next' => 0);
			}
			else if (!$level['next'])
			{
				$level['next'] = $from;
			}
			$rank++;
		}

		return $level;
	}

	/**
	 * Badges with their state for some counters.
	 *
	 * @param array $counters
	 * @return array [key => [source, threshold, icon, value, earned]]
	 */
	public function badges(array $counters)
	{
		$badges = array();
		foreach (self::BADGES as $key => $badge)
		{
			list($source, $threshold, $icon) = $badge;
			$badges[$key] = array(
				'source'	=> $source,
				'threshold'	=> $threshold,
				'icon'		=> $icon,
				'value'		=> $counters[$source],
				'earned'	=> $counters[$source] >= $threshold,
			);
		}

		return $badges;
	}
}
