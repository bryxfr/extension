<?php
/**
 *
 * Activity Overview. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\activity24hours\event;

use bryxfr\activity24hours\activity;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Activity block of the board index, its settings and its permission.
 */
class listener implements EventSubscriberInterface
{
	/** Most member names listed in the block; the others are counted. */
	public const MAX_NAMES = 200;

	/** @var activity */
	protected $activity;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param activity					$activity
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 */
	public function __construct(activity $activity, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->activity = $activity;
		$this->auth = $auth;
		$this->config = $config;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'					=> 'add_permission',
			'core.acp_board_config_edit_add'	=> 'add_acp_settings',
			'core.index_modify_page_title'		=> 'show_activity',
			'core.page_header'					=> 'record_visit',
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
	 * ACP › Board configuration › Board settings: the period of the block.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'settings')
		{
			return;
		}

		$this->language->add_lang('acp_activity24hours', 'bryxfr/activity24hours');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_activity24hours'			=> 'ACP_BRYXFR_ACTIVITY24HOURS',
			activity::CONFIG_PREFIX . 'period'		=> array('lang' => 'ACP_BRYXFR_ACTIVITY24HOURS_PERIOD', 'validate' => 'int:1:744', 'type' => 'number:1:744', 'explain' => true),
			activity::CONFIG_PREFIX . 'unit'		=> array('lang' => 'ACP_BRYXFR_ACTIVITY24HOURS_UNIT', 'validate' => 'string', 'type' => 'select', 'function' => array($this, 'unit_options'), 'explain' => false),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Options of the unit of the period.
	 *
	 * @param string $value Current unit
	 * @return string
	 */
	public function unit_options($value)
	{
		$options = '';

		foreach (array_keys(activity::UNITS) as $unit)
		{
			$selected = ($unit === $value) ? ' selected="selected"' : '';
			$options .= '<option value="' . $unit . '"' . $selected . '>' . $this->language->lang('ACP_BRYXFR_ACTIVITY24HOURS_' . strtoupper($unit)) . '</option>';
		}

		return $options;
	}

	/**
	 * Every page of the board: the visit of the user, kept for the whole period.
	 *
	 * @return void
	 */
	public function record_visit()
	{
		$this->activity->record_visit();
	}

	/**
	 * Board index: the activity block, for users allowed to see it.
	 *
	 * @return void
	 */
	public function show_activity()
	{
		if (!$this->auth->acl_get('u_bryxfr_activity24hours_view'))
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/activity24hours');

		$period = $this->activity->period();
		$data = $this->activity->get();
		$during = $this->language->lang('BRYXFR_ACTIVITY24HOURS_DURING_' . strtoupper($period['unit']), $period['value']);

		$see_hidden = (bool) $this->auth->acl_get('u_viewonline');
		$counts = array('registered' => 0, 'hidden' => 0, 'bots' => 0);
		$names = array();
		$listed = 0;

		foreach ($data['users'] as $user)
		{
			$counts[$user['bot'] ? 'bots' : ($user['hidden'] ? 'hidden' : 'registered')]++;

			if ($user['hidden'] && !$see_hidden && $user['id'] !== (int) $this->user->data['user_id'])
			{
				continue;
			}

			$listed++;

			if (count($names) < self::MAX_NAMES)
			{
				$name = get_username_string($user['bot'] ? 'no_profile' : 'full', $user['id'], $user['name'], $user['colour']);
				$names[] = $user['hidden'] ? '<em>' . $name . '</em>' : $name;
			}
		}

		$more = $listed - count($names);

		$this->template->assign_vars(array(
			'S_BRYXFR_ACTIVITY24HOURS'			=> true,
			'BRYXFR_ACTIVITY24HOURS_TITLE'		=> $this->language->lang('BRYXFR_ACTIVITY24HOURS_TITLE', $during),
			'BRYXFR_ACTIVITY24HOURS_TOTAL'		=> $this->language->lang('BRYXFR_ACTIVITY24HOURS_TOTAL',
				count($data['users']) + $data['guests'],
				$this->language->lang('BRYXFR_ACTIVITY24HOURS_REGISTERED', $counts['registered']),
				$this->language->lang('BRYXFR_ACTIVITY24HOURS_HIDDEN', $counts['hidden']),
				$this->language->lang('BRYXFR_ACTIVITY24HOURS_BOTS', $counts['bots']),
				$this->language->lang('BRYXFR_ACTIVITY24HOURS_GUESTS', $data['guests'])
			),
			'BRYXFR_ACTIVITY24HOURS_NEW'		=> $this->language->lang('BRYXFR_ACTIVITY24HOURS_NEW',
				$this->language->lang('BRYXFR_ACTIVITY24HOURS_NEW_MEMBERS', $data['members']),
				$this->language->lang('BRYXFR_ACTIVITY24HOURS_POSTS', $data['posts']),
				$this->language->lang('BRYXFR_ACTIVITY24HOURS_TOPICS', $data['topics'])
			),
			'BRYXFR_ACTIVITY24HOURS_RECORD'		=> $data['record']['count'] ? $this->language->lang('BRYXFR_ACTIVITY24HOURS_RECORD', $data['record']['count'], $during, $this->user->format_date($data['record']['time'])) : '',
			'BRYXFR_ACTIVITY24HOURS_CONNECTED'	=> $this->language->lang('BRYXFR_ACTIVITY24HOURS_CONNECTED', $during),
			'BRYXFR_ACTIVITY24HOURS_NAMES'		=> implode($this->language->lang('COMMA_SEPARATOR'), $names),
			'BRYXFR_ACTIVITY24HOURS_MORE'		=> $more ? $this->language->lang('BRYXFR_ACTIVITY24HOURS_MORE', $more) : '',
		));
	}
}
