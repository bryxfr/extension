<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\controller;

use bryxfr\aiassistant\account;
use bryxfr\aiassistant\intake;
use bryxfr\aiassistant\members;
use bryxfr\aiassistant\settings;

/**
 * Public page about the assistant: what it does, what is sent to Anthropic, and the conditions each member accepts, or not.
 */
class about
{
	/** Form key */
	const FORM_KEY = 'bryxfr_aiassistant_about';

	/** @var account */
	protected $account;

	/** @var intake */
	protected $intake;

	/** @var members */
	protected $members;

	/** @var settings */
	protected $settings;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param account							$account
	 * @param intake							$intake
	 * @param members							$members
	 * @param settings							$settings
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param string							$php_ext
	 */
	public function __construct(account $account, intake $intake, members $members, settings $settings, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, $php_ext)
	{
		$this->account = $account;
		$this->intake = $intake;
		$this->members = $members;
		$this->settings = $settings;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->php_ext = $php_ext;
	}

	/**
	 * Shows the page and records the choice of the member.
	 *
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function show()
	{
		$this->language->add_lang('common', 'bryxfr/aiassistant');

		$user_id = (int) $this->user->data['user_id'];
		$is_member = members::is_member($this->user);
		$may_use = $is_member && $this->members->may_use($user_id);
		$topic_id = $this->request->variable('t', 0);
		$error = '';
		add_form_key(self::FORM_KEY);

		if ($is_member && ($this->request->is_set_post('accept') || $this->request->is_set_post('withdraw')))
		{
			$error = $this->receive($user_id, $may_use);

			if ($error === '')
			{
				redirect($this->next_page($topic_id));
			}
		}

		$accepted = $is_member && $this->members->has_accepted($user_id);

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_ERROR'		=> $error,
			'BRYXFR_AIASSISTANT_NAME'		=> $this->account->name(),
			'BRYXFR_AIASSISTANT_MODEL'		=> $this->settings->model()['name'],
			'BRYXFR_AIASSISTANT_DAILY'		=> (int) $this->settings->get('daily_limit'),
			'BRYXFR_AIASSISTANT_SITENAME'	=> $this->config['sitename'],
			'BRYXFR_AIASSISTANT_TOPIC'		=> $topic_id,
			'S_BRYXFR_AIASSISTANT_ACCEPTED'	=> $accepted,
			'S_BRYXFR_AIASSISTANT_MAY_USE'	=> $may_use,
			'S_BRYXFR_AIASSISTANT_MINOR'	=> $may_use && !$accepted && $this->members->is_minor($user_id),
			'U_BRYXFR_AIASSISTANT_ABOUT'	=> $this->helper->route('bryxfr_aiassistant_about'),
		));

		return $this->helper->render('@bryxfr_aiassistant/about.html', $this->language->lang('BRYXFR_AIASSISTANT_ABOUT'));
	}

	/**
	 * Records the choice of a member.
	 *
	 * @param int	$user_id
	 * @param bool	$may_use
	 * @return string Error message, empty when the choice is recorded
	 */
	protected function receive($user_id, $may_use)
	{
		if (!check_form_key(self::FORM_KEY))
		{
			return $this->language->lang('FORM_INVALID');
		}

		if ($this->request->is_set_post('withdraw'))
		{
			$this->members->withdraw(array($user_id));

			return '';
		}

		if (!$may_use || $this->members->is_minor($user_id))
		{
			return $this->language->lang($may_use ? 'BRYXFR_AIASSISTANT_OBJECTION_MINOR' : 'BRYXFR_AIASSISTANT_OBJECTION_PERMISSION');
		}

		if (!$this->request->variable('adult', 0) || !$this->request->variable('agree', 0))
		{
			return $this->language->lang('BRYXFR_AIASSISTANT_CHECK_BOTH');
		}

		$this->members->accept($user_id);

		return '';
	}

	/**
	 * Page shown after the choice: the topic the member comes from, whose last message now gets its answer, or this page.
	 *
	 * @param int $topic_id
	 * @return string
	 */
	protected function next_page($topic_id)
	{
		$post_id = $topic_id && $this->request->is_set_post('accept') ? $this->intake->last_post($topic_id) : 0;

		if (!$post_id)
		{
			return $this->helper->route('bryxfr_aiassistant_about');
		}

		$this->intake->receive($post_id, (int) $this->user->data['user_id']);

		return append_sid(generate_board_url() . '/viewtopic.' . $this->php_ext, 'p=' . $post_id) . '#p' . $post_id;
	}
}
