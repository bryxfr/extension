<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant;

use bryxfr\aiassistant\content\public_forums;
use bryxfr\aiassistant\content\reader;

/**
 * When the assistant answers in each forum: a choice for all the forums, and the forums that have their own.
 *
 * The choice for all the forums only holds for those everybody can read. It also covers the forums created later.
 */
class answers
{
	/** Choices, from the least to the most */
	const NEVER = 0;
	const CALLED = 1;
	const UNANSWERED = 2;
	const QUESTIONS = 3;
	const TOPICS = 4;
	const MESSAGES = 5;

	/** @var settings */
	protected $settings;

	/** @var reader */
	protected $reader;

	/**
	 * Constructor
	 *
	 * @param settings	$settings
	 * @param reader	$reader
	 */
	public function __construct(settings $settings, reader $reader)
	{
		$this->settings = $settings;
		$this->reader = $reader;
	}

	/**
	 * When the assistant answers in a forum.
	 *
	 * @param int $forum_id
	 * @return int One of the choices above
	 */
	public function mode($forum_id)
	{
		$choices = $this->settings->answers();

		if (isset($choices['forums'][$forum_id]))
		{
			return $choices['forums'][$forum_id];
		}

		return $choices['all'] !== self::NEVER && in_array((int) $forum_id, $this->reader->public_forums(), true) ? $choices['all'] : self::NEVER;
	}

	/**
	 * Forums where a choice holds.
	 *
	 * @param int $mode One of the choices above
	 * @return int[]
	 */
	public function forums($mode)
	{
		$choices = $this->settings->answers();
		$forum_ids = array_keys($choices['forums'], $mode, true);

		if ($choices['all'] === $mode)
		{
			$forum_ids = array_merge($forum_ids, array_diff($this->reader->public_forums(), array_keys($choices['forums'])));
		}

		return $forum_ids;
	}

	/**
	 * Choices as one short setting, which phpBB keeps in its cache: the choice for all the forums, then the forums of
	 * each other choice, such as "1|0:4,7|5:3".
	 *
	 * @param int	$all	Choice for all the forums
	 * @param int[]	$forums	Choice of the forums that have their own, by forum id
	 * @return string
	 */
	public static function pack($all, array $forums)
	{
		$groups = array();

		foreach ($forums as $forum_id => $mode)
		{
			$groups[$mode][] = $forum_id;
		}

		$packed = (string) $all;

		foreach ($groups as $mode => $forum_ids)
		{
			$packed .= '|' . $mode . ':' . implode(',', $forum_ids);
		}

		return $packed;
	}

	/**
	 * Choices of the setting.
	 *
	 * @param string $packed
	 * @return array all (int) and forums (int[] by forum id)
	 */
	public static function unpack($packed)
	{
		$groups = explode('|', $packed);
		$choices = array('all' => (int) array_shift($groups), 'forums' => array());

		foreach ($groups as $group)
		{
			list($mode, $forum_ids) = explode(':', $group);

			foreach (explode(',', $forum_ids) as $forum_id)
			{
				$choices['forums'][(int) $forum_id] = (int) $mode;
			}
		}

		return $choices;
	}

	/**
	 * Choices of version 1.0.1 and earlier: one forum of conversations, and forums of questions that everybody can read.
	 *
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @return string
	 */
	public static function pack_former(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db)
	{
		$forums = array();
		$question_forums = array_filter(array_map('intval', explode(',', $config[settings::PREFIX . 'answer_forums'])));

		if ($question_forums)
		{
			$public_forums = new public_forums($db);
			$mode = $config[settings::PREFIX . 'answer_delay'] ? self::UNANSWERED : self::CALLED;
			$forums = array_fill_keys(array_intersect($question_forums, $public_forums->ids()), $mode);
		}

		if ($config[settings::PREFIX . 'talk_forum'])
		{
			$forums[(int) $config[settings::PREFIX . 'talk_forum']] = self::MESSAGES;
		}

		return self::pack(self::NEVER, $forums);
	}
}
