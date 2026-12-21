<?php
/**
 *
 * Post Templates. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\postmodels\event;

use bryxfr\postmodels\catalog;
use bryxfr\postmodels\controller\main;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Permissions, and the list of templates above the editor of posts and private messages.
 */
class listener implements EventSubscriberInterface
{
	/** @var catalog */
	protected $catalog;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/**
	 * Constructor
	 *
	 * @param catalog					$catalog
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\template\template	$template
	 */
	public function __construct(catalog $catalog, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\template\template $template)
	{
		$this->catalog = $catalog;
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->template = $template;
	}

	/**
	 * Events listened to.
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'						=> 'add_permissions',
			'core.posting_modify_template_vars'		=> 'show_in_posting',
			'core.ucp_pm_compose_template'			=> 'show_in_pm',
		);
	}

	/**
	 * Permissions to use templates in forums and private messages, and to manage them.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permissions($event)
	{
		$permissions = $event['permissions'];
		$permissions['f_bryxfr_postmodels'] = array('lang' => 'ACL_F_BRYXFR_POSTMODELS', 'cat' => 'post');
		$permissions['u_bryxfr_postmodels_pm'] = array('lang' => 'ACL_U_BRYXFR_POSTMODELS_PM', 'cat' => 'pm');
		$permissions['a_bryxfr_postmodels'] = array('lang' => 'ACL_A_BRYXFR_POSTMODELS', 'cat' => 'posting');
		$event['permissions'] = $permissions;
	}

	/**
	 * Templates of the forum, when posting.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_in_posting($event)
	{
		$this->assign((int) $event['forum_id'], (int) $event['topic_id']);
	}

	/**
	 * Templates of private messages, when writing one.
	 *
	 * @return void
	 */
	public function show_in_pm()
	{
		$this->assign(0, 0);
	}

	/**
	 * Lists the templates the current user may insert.
	 *
	 * @param int $forum_id	0 for private messages
	 * @param int $topic_id
	 * @return void
	 */
	protected function assign($forum_id, $topic_id)
	{
		if (!$this->config['bryxfr_postmodels_enabled'] || !main::allowed($this->auth, $forum_id))
		{
			return;
		}

		$models = $this->catalog->visible($forum_id);
		if (!$models)
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/postmodels');

		foreach ($models as $model)
		{
			$params = array('model_id' => $model['id']);
			if ($forum_id)
			{
				$params['f'] = $forum_id;
			}
			if ($topic_id)
			{
				$params['t'] = $topic_id;
			}

			$this->template->assign_block_vars('bryxfr_postmodels', array(
				'TITLE'		=> $model['title'],
				'U_CONTENT'	=> $this->helper->route('bryxfr_postmodels_content', $params),
			));
		}

		$this->template->assign_var('S_BRYXFR_POSTMODELS', true);
	}
}
