<?php
/**
 *
 * Home Panel. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\homepage\controller;

use bryxfr\homepage\panel;

/**
 * Preview of the panel for the administrators, shown in the ACP at mobile and desktop widths.
 */
class main
{
	/** @var panel */
	protected $panel;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

	/**
	 * Constructor
	 *
	 * @param panel						$panel
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\controller\helper	$helper
	 * @param \phpbb\language\language	$language
	 */
	public function __construct(panel $panel, \phpbb\auth\auth $auth, \phpbb\controller\helper $helper, \phpbb\language\language $language)
	{
		$this->panel = $panel;
		$this->auth = $auth;
		$this->helper = $helper;
		$this->language = $language;
	}

	/**
	 * Panel alone, as saved, even when it is hidden on the index.
	 *
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function preview()
	{
		if (!$this->auth->acl_get('a_board'))
		{
			return $this->helper->message('NOT_AUTHORISED', array(), 'INFORMATION', 403);
		}

		$this->panel->assign();

		return $this->helper->render('@bryxfr_homepage/homepage_preview.html', $this->language->lang('BRYXFR_HOMEPAGE_PREVIEW'));
	}
}
