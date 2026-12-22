<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit;

/**
 * Settings that turn each feature on or off. The other settings of a feature start with the name of its switch.
 */
class features
{
	/** @var string Uploaded avatars scaled down and cleaned */
	public const RESIZE = 'bryxfr_membertoolkit_resize';

	/** @var string Small avatar before the usernames of the member list and the team page */
	public const THUMBNAILS = 'bryxfr_membertoolkit_thumbnails';

	/** @var string Levels and badges */
	public const BADGES = 'bryxfr_membertoolkit_badges';

	/** @var string Reactions to the posts */
	public const REACTIONS = 'bryxfr_membertoolkit_reactions';
}
