<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * What the features share: texts needed on every page, and permission.
 */
class common_listener implements EventSubscriberInterface
{
	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup'	=> 'load_language',
			'core.permissions'	=> 'add_permission',
		);
	}

	/**
	 * Level names and notification texts, needed on every page for the notifications list.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function load_language($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = array(
			'ext_name'	=> 'bryxfr/membertoolkit',
			'lang_set'	=> 'common',
		);
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	 * Permission to react, in the Misc tab of the user permissions.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['u_bryxfr_membertoolkit_react'] = array('lang' => 'ACL_U_BRYXFR_MEMBERTOOLKIT_REACT', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}
}
