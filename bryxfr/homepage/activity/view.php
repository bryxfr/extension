<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\activity;

use bryxfr\homepage\settings;

/**
 * Fills the template with the activity block, shown in the panel or under the statistics of the board index.
 */
class view
{
	/** Most names listed in the block; the others are counted. */
	public const MAX_NAMES = 200;

	/** @var counter */
	protected $counter;

	/** @var settings */
	protected $settings;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param counter					$counter
	 * @param settings					$settings
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 */
	public function __construct(counter $counter, settings $settings, \phpbb\auth\auth $auth, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->counter = $counter;
		$this->settings = $settings;
		$this->auth = $auth;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * Whether the current user sees the block at a place of the board index.
	 *
	 * @param string $place Place of the block, from settings::ACTIVITY_PLACES
	 * @return bool
	 */
	public function shown_in($place)
	{
		return $this->counter->active()
			&& $this->settings->get()['activity']['place'] === $place
			&& $this->auth->acl_get('u_bryxfr_activity24hours_view');
	}

	/**
	 * Default title of the block, with the period.
	 *
	 * @return string
	 */
	public function default_title()
	{
		$this->language->add_lang('activity', 'bryxfr/homepage');

		return $this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_TITLE', $this->during());
	}

	/**
	 * Assigns the content of the block.
	 *
	 * @return void
	 */
	public function assign()
	{
		$this->language->add_lang('activity', 'bryxfr/homepage');

		$data = $this->counter->get();
		$during = $this->during();

		$see_hidden = (bool) $this->auth->acl_get('u_viewonline');
		$counts = array('registered' => 0, 'hidden' => 0, 'bots' => 0);
		$names = array();
		$listed = 0;

		foreach ($data['users'] as $user)
		{
			$counts[$user['bot'] ? 'bots' : ($user['hidden'] ? 'hidden' : 'registered')]++;

			// A member who was hidden, or may have been, is only named to those who see the hidden members
			if (($user['hidden'] || $user['unsure']) && !$see_hidden && $user['id'] !== (int) $this->user->data['user_id'])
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
			'BRYXFR_HOMEPAGE_ACTIVITY_TOTAL'		=> $this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_TOTAL',
				count($data['users']) + $data['guests'],
				$this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_REGISTERED', $counts['registered']),
				$this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_HIDDEN', $counts['hidden']),
				$this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_BOTS', $counts['bots']),
				$this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_GUESTS', $data['guests'])
			),
			'BRYXFR_HOMEPAGE_ACTIVITY_NEW'			=> $this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_NEW',
				$this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_NEW_MEMBERS', $data['members']),
				$this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_POSTS', $data['posts']),
				$this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_TOPICS', $data['topics'])
			),
			'BRYXFR_HOMEPAGE_ACTIVITY_RECORD'		=> $data['record']['count'] ? $this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_RECORD', $data['record']['count'], $during, $this->user->format_date($data['record']['time'])) : '',
			'BRYXFR_HOMEPAGE_ACTIVITY_CONNECTED'	=> $this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_CONNECTED', $during),
			'BRYXFR_HOMEPAGE_ACTIVITY_NAMES'		=> implode($this->language->lang('COMMA_SEPARATOR'), $names),
			'BRYXFR_HOMEPAGE_ACTIVITY_MORE'			=> $more ? $this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_MORE', $more) : '',
		));
	}

	/**
	 * Period in words: "over the last 24 hours".
	 *
	 * @return string
	 */
	protected function during()
	{
		$period = $this->counter->period();

		return $this->language->lang('BRYXFR_HOMEPAGE_ACTIVITY_DURING_' . strtoupper($period['unit']), $period['value']);
	}
}
