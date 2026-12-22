<?php
/**
 *
 * Badges and Levels. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\badges;

/**
 * Which features are on: levels with badges, and reactions.
 *
 * The reactions come from the former Reactions extension. Until the migrations took it over, their switch does not
 * exist: the former extension, when it is enabled, still does the work and this one only counts its reactions.
 */
class features
{
	/** @var string Switch of the levels and badges */
	const LEVELS = 'bryxfr_badges_enabled';

	/** @var string Switch of the reactions, there once the former extension was taken over */
	const REACTIONS = 'bryxfr_reactions_enabled';

	/** @var string Former extension */
	const FORMER_EXTENSION = 'bryxfr/reactions';

	/** @var string Event of the former extension, after a reaction was added, changed or removed */
	const FORMER_EVENT = 'bryxfr.reactions.reaction_after';

	/** @var string Notification type of the former extension */
	const FORMER_NOTIFICATION = 'bryxfr.reactions.notification.type.reaction';

	/**
	 * Whether levels and badges are shown and new levels notified.
	 *
	 * @param \phpbb\config\config $config
	 * @return bool
	 */
	public static function levels(\phpbb\config\config $config)
	{
		return !isset($config[self::LEVELS]) || $config[self::LEVELS];
	}

	/**
	 * Whether the reactions belong to this extension.
	 *
	 * @param \phpbb\config\config $config
	 * @return bool
	 */
	public static function merged(\phpbb\config\config $config)
	{
		return isset($config[self::REACTIONS]);
	}

	/**
	 * Whether there are reactions to count, even when members can no longer react.
	 *
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\extension\manager	$extensions
	 * @return bool
	 */
	public static function has_reactions(\phpbb\config\config $config, \phpbb\extension\manager $extensions)
	{
		return self::merged($config) || $extensions->is_enabled(self::FORMER_EXTENSION);
	}

	/**
	 * Whether members can react.
	 *
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\extension\manager	$extensions
	 * @return bool
	 */
	public static function reactions(\phpbb\config\config $config, \phpbb\extension\manager $extensions)
	{
		return self::merged($config) ? (bool) $config[self::REACTIONS] : $extensions->is_enabled(self::FORMER_EXTENSION);
	}

	/**
	 * Notification type of the reactions.
	 *
	 * @param \phpbb\config\config $config
	 * @return string
	 */
	public static function reaction_notification(\phpbb\config\config $config)
	{
		return self::merged($config) ? ext::REACTION_NOTIFICATION : self::FORMER_NOTIFICATION;
	}
}
