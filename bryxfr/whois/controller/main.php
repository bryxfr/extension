<?php
/**
 *
 * Whois. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\whois\controller;

use bryxfr\whois\lookup;
use bryxfr\whois\summary;

/**
 * Lookup page.
 */
class main
{
	/** @var lookup */
	protected $lookup;

	/** @var summary */
	protected $summary;

	/** @var \phpbb\auth\auth */
	protected $auth;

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

	/**
	 * Constructor
	 *
	 * @param lookup							$lookup
	 * @param summary							$summary
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(lookup $lookup, summary $summary, \phpbb\auth\auth $auth, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->lookup = $lookup;
		$this->summary = $summary;
		$this->auth = $auth;
		$this->helper = $helper;
		$this->language = $language;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * Lookup form and result.
	 *
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function lookup()
	{
		$this->language->add_lang('common', 'bryxfr/whois');

		if (!lookup::allowed($this->auth))
		{
			if ($this->user->data['user_id'] == ANONYMOUS)
			{
				login_box('', $this->language->lang('BRYXFR_WHOIS_NOT_ALLOWED'));
			}

			return $this->helper->message('BRYXFR_WHOIS_NOT_ALLOWED', array(), 'NOT_AUTHORISED', 403);
		}

		$input = $this->request->variable('q', '', true);

		$this->template->assign_vars(array(
			'U_BRYXFR_WHOIS'		=> $this->helper->route('bryxfr_whois_lookup'),
			'BRYXFR_WHOIS_QUERY'	=> $input,
		));

		if ($input !== '' && $this->is_opened())
		{
			$this->show_result($input);
		}

		return $this->helper->render('@bryxfr_whois/whois_body.html', $this->language->lang('BRYXFR_WHOIS'));
	}

	/**
	 * Whether the user opened the page, from the board or by typing its address. The address of a lookup can also be the
	 * image of a message or a page opened by another site, which would use up the lookups of the reader: the form is then
	 * only filled in. Old browsers do not say it.
	 *
	 * @return bool
	 */
	protected function is_opened()
	{
		return in_array($this->request->header('Sec-Fetch-Dest'), array('', 'document'), true)
			&& in_array($this->request->header('Sec-Fetch-Site'), array('', 'none', 'same-origin'), true);
	}

	/**
	 * Looks up a query and shows the result or the reason why there is none.
	 *
	 * @param string $input
	 * @return void
	 */
	protected function show_result($input)
	{
		$query = $this->lookup->parse($input);
		$error = $query['error'] ?? $this->lookup->limit_reached($query, (int) $this->user->data['user_id']);

		if ($error === null)
		{
			try
			{
				$result = $this->lookup->find($query);
			}
			catch (\RuntimeException $exception)
			{
				$error = ($exception->getMessage() === 'BRYXFR_WHOIS_NO_SERVICE') ? 'BRYXFR_WHOIS_NO_SERVICE' : 'BRYXFR_WHOIS_UNAVAILABLE';
			}
		}

		if ($error !== null)
		{
			$this->template->assign_var('BRYXFR_WHOIS_ERROR', $this->language->lang($error));
			return;
		}

		if ($result['record'] === null)
		{
			$this->template->assign_var('BRYXFR_WHOIS_ERROR', $this->language->lang('BRYXFR_WHOIS_NOT_FOUND'));
			return;
		}

		$summary = $this->summary->read($result['record'], $this->language);

		$this->template->assign_vars(array(
			'S_BRYXFR_WHOIS_RESULT'		=> true,
			'BRYXFR_WHOIS_NAME'			=> $this->escape($summary['name']),
			'BRYXFR_WHOIS_NAMESERVERS'	=> $this->escape(implode(', ', $summary['nameservers'])),
			'BRYXFR_WHOIS_SOURCE'		=> $this->escape($result['source']),
			'BRYXFR_WHOIS_CHECKED'		=> $this->user->format_date($result['time']),
			'BRYXFR_WHOIS_TEXT'			=> $this->escape($this->summary->text_summary($query['value'], $summary, $result['source'], $this->language)),
		));

		foreach ($summary['fields'] as $key => $value)
		{
			$this->template->assign_block_vars('bryxfr_whois_fields', array(
				'LABEL'	=> $this->language->lang('BRYXFR_WHOIS_FIELD_' . $key),
				'VALUE'	=> $this->escape($value),
			));
		}

		foreach ($summary['events'] as $action => $date)
		{
			$this->template->assign_block_vars('bryxfr_whois_fields', array(
				'LABEL'	=> $this->language->lang('BRYXFR_WHOIS_EVENT_' . strtoupper(str_replace(' ', '_', $action))),
				'VALUE'	=> $this->escape($date),
			));
		}

		foreach ($summary['contacts'] as $contact)
		{
			$this->template->assign_block_vars('bryxfr_whois_contacts', array(
				'ROLES'			=> $this->escape(ucfirst(implode(', ', $contact['roles']))),
				'NAME'			=> $this->escape($contact['name']),
				'ORGANISATION'	=> $this->escape($contact['organisation']),
				'EMAIL'			=> $this->escape($contact['email']),
				'PHONE'			=> $this->escape($contact['phone']),
			));
		}
	}

	/**
	 * Text from a registry, made safe for HTML.
	 *
	 * @param string $text
	 * @return string
	 */
	protected function escape($text)
	{
		return utf8_htmlspecialchars($text);
	}
}
