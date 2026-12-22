<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\event;

use bryxfr\homepage\activity\counter;
use bryxfr\homepage\panel;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Activity block: visits, permission, and the block under the statistics of the board index.
 */
class activity_listener implements EventSubscriberInterface
{
	/** @var counter */
	protected $counter;

	/** @var panel */
	protected $panel;

	/**
	 * Constructor
	 *
	 * @param counter	$counter
	 * @param panel		$panel
	 */
	public function __construct(counter $counter, panel $panel)
	{
		$this->counter = $counter;
		$this->panel = $panel;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'				=> 'add_permission',
			'core.index_modify_page_title'	=> 'show_activity',
			'core.page_header'				=> 'record_visit',
		);
	}

	/**
	 * Permission to see the block, in the "Misc" category of the user permissions.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['u_bryxfr_activity24hours_view'] = array('lang' => 'ACL_U_BRYXFR_ACTIVITY24HOURS_VIEW', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * Board index: the block under the statistics, even when the panel is hidden.
	 *
	 * @return void
	 */
	public function show_activity()
	{
		$this->panel->assign_statistics();
	}

	/**
	 * Every page of the board: the visit of the user, kept for the whole period.
	 *
	 * @return void
	 */
	public function record_visit()
	{
		$this->counter->record_visit();
	}
}
