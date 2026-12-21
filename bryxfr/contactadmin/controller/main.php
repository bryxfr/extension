<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\contactadmin\controller;

use bryxfr\contactadmin\sender;
use bryxfr\contactadmin\store;

/**
 * Contact page: form, checks, log and delivery of the request.
 */
class main
{
	/** Name of the form key. */
	public const FORM_KEY = 'bryxfr_contactadmin';

	/** Lengths allowed, in characters. */
	public const LENGTHS = array(
		'name'		=> array(2, 60),
		'subject'	=> array(3, 120),
		'message'	=> array(10, 10000),
	);

	/** Visual confirmation: nobody, guests, everyone. */
	public const CAPTCHA_NOBODY = 0;
	public const CAPTCHA_GUESTS = 1;
	public const CAPTCHA_EVERYONE = 2;

	/** @var store */
	protected $store;

	/** @var sender */
	protected $sender;

	/** @var \phpbb\captcha\factory */
	protected $captcha_factory;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\config\db_text */
	protected $config_text;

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
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param store								$store
	 * @param sender							$sender
	 * @param \phpbb\captcha\factory			$captcha_factory
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\config\db_text				$config_text
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(store $store, sender $sender, \phpbb\captcha\factory $captcha_factory, \phpbb\config\config $config, \phpbb\config\db_text $config_text, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->store = $store;
		$this->sender = $sender;
		$this->captcha_factory = $captcha_factory;
		$this->config = $config;
		$this->config_text = $config_text;
		$this->helper = $helper;
		$this->language = $language;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Contact form.
	 *
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function form()
	{
		$this->language->add_lang('common', 'bryxfr/contactadmin');

		if (empty($this->config[sender::CONFIG_PREFIX . 'enabled']) || !empty($this->user->data['is_bot']))
		{
			return $this->helper->message('BRYXFR_CONTACTADMIN_DISABLED', array(), 'INFORMATION', 404);
		}

		$is_guest = $this->user->data['user_id'] == ANONYMOUS;
		$reasons = self::reasons((string) $this->config_text->get(sender::CONFIG_PREFIX . 'reasons'));
		$captcha = $this->captcha($is_guest);

		$data = array(
			'name'		=> $is_guest ? $this->request->variable('name', '', true) : $this->user->data['username'],
			'email'		=> $is_guest ? strtolower($this->request->variable('email', '')) : $this->user->data['user_email'],
			'reason'	=> $this->request->variable('reason', '', true),
			'subject'	=> $this->request->variable('subject', '', true),
			'message'	=> $this->request->variable('message', '', true),
			'consent'	=> $this->request->is_set_post('consent'),
		);

		$errors = array();
		add_form_key(self::FORM_KEY);

		if ($this->request->is_set_post('submit'))
		{
			$errors = $this->check($data, $reasons, $is_guest, $captcha);

			if (!$errors)
			{
				$this->send($data);

				if ($captcha !== null)
				{
					$captcha->reset();
				}

				return $this->helper->message('BRYXFR_CONTACTADMIN_SENT', array(), 'BRYXFR_CONTACTADMIN', 200);
			}
		}

		$this->assign_form($data, $reasons, $is_guest, $captcha, $errors);

		return $this->helper->render('@bryxfr_contactadmin/contactadmin_body.html', $this->language->lang('BRYXFR_CONTACTADMIN'));
	}

	/**
	 * Reasons of contact set in the ACP, one per line.
	 *
	 * @param string $text
	 * @return array
	 */
	public static function reasons($text)
	{
		return array_values(array_unique(array_filter(array_map('trim', explode("\n", $text)), 'strlen')));
	}

	/**
	 * Visual confirmation of the form, when the settings ask for one for this user.
	 *
	 * @param bool $is_guest
	 * @return \phpbb\captcha\plugins\captcha_abstract|object|null
	 */
	protected function captcha($is_guest)
	{
		$setting = (int) $this->config[sender::CONFIG_PREFIX . 'captcha'];

		if ($setting === self::CAPTCHA_NOBODY || ($setting === self::CAPTCHA_GUESTS && !$is_guest))
		{
			return null;
		}

		$captcha = $this->captcha_factory->get_instance($this->config['captcha_plugin']);
		$captcha->init(CONFIRM_POST);

		return $captcha;
	}

	/**
	 * Checks a submitted form.
	 *
	 * @param array			$data
	 * @param array			$reasons
	 * @param bool			$is_guest
	 * @param object|null	$captcha
	 * @return array Error messages
	 */
	protected function check(array $data, array $reasons, $is_guest, $captcha)
	{
		$errors = array();

		if (!check_form_key(self::FORM_KEY))
		{
			$errors[] = $this->language->lang('FORM_INVALID');
		}

		if ($is_guest)
		{
			if (!function_exists('phpbb_validate_email'))
			{
				include($this->root_path . 'includes/functions_user.' . $this->php_ext);
			}

			$email_error = phpbb_validate_email($data['email']);
			if ($email_error !== false)
			{
				$errors[] = $this->language->lang('BRYXFR_CONTACTADMIN_EMAIL_INVALID');
			}
		}

		foreach (self::LENGTHS as $field => list($min, $max))
		{
			$length = utf8_strlen(trim($data[$field]));

			if ($length < $min || $length > $max)
			{
				$errors[] = $this->language->lang('BRYXFR_CONTACTADMIN_' . strtoupper($field) . '_LENGTH', $min, $max);
			}
		}

		if ($reasons && !in_array($data['reason'], $reasons, true))
		{
			$errors[] = $this->language->lang('BRYXFR_CONTACTADMIN_REASON_MISSING');
		}

		if (!empty($this->config[sender::CONFIG_PREFIX . 'consent']) && !$data['consent'])
		{
			$errors[] = $this->language->lang('BRYXFR_CONTACTADMIN_CONSENT_MISSING');
		}

		if ($captcha !== null)
		{
			$captcha_error = $captcha->validate();
			if ($captcha_error !== false)
			{
				$errors[] = $captcha_error;
			}
		}

		$limit = (int) $this->config[sender::CONFIG_PREFIX . 'hourly_limit'];
		if (!$errors && $this->store->count_recent($this->user->ip, (int) $this->user->data['user_id'], time() - 3600) >= $limit)
		{
			$errors[] = $this->language->lang('BRYXFR_CONTACTADMIN_LIMIT', $limit);
		}

		return $errors;
	}

	/**
	 * Logs and delivers a checked request.
	 *
	 * @param array $data
	 * @return void
	 */
	protected function send(array $data)
	{
		$request = array(
			'request_time'	=> time(),
			'user_id'		=> (int) $this->user->data['user_id'],
			'sender_name'	=> trim($data['name']),
			'sender_email'	=> $data['email'],
			'sender_ip'		=> $this->user->ip,
			'reason'		=> $data['reason'],
			'subject'		=> trim($data['subject']),
			'message'		=> trim($data['message']),
			'delivery'		=> '',
			'delivered'		=> false,
		);

		$request_id = $this->store->add($request);
		$this->store->set_delivery($request_id, $this->sender->deliver($request));
	}

	/**
	 * Template variables of the form.
	 *
	 * @param array			$data
	 * @param array			$reasons
	 * @param bool			$is_guest
	 * @param object|null	$captcha
	 * @param array			$errors
	 * @return void
	 */
	protected function assign_form(array $data, array $reasons, $is_guest, $captcha, array $errors)
	{
		$hidden_fields = '';

		if ($captcha !== null && !$captcha->is_solved())
		{
			$this->template->assign_var('CAPTCHA_TEMPLATE', $captcha->get_template());
			$hidden_fields = build_hidden_fields($captcha->get_hidden_fields());
		}

		foreach ($reasons as $reason)
		{
			$this->template->assign_block_vars('bryxfr_contactadmin_reasons', array(
				'VALUE'		=> $reason,
				'SELECTED'	=> $reason === $data['reason'],
			));
		}

		$this->template->assign_vars(array(
			'U_BRYXFR_CONTACTADMIN'				=> $this->helper->route('bryxfr_contactadmin_form'),
			'S_BRYXFR_CONTACTADMIN_GUEST'		=> $is_guest,
			'S_BRYXFR_CONTACTADMIN_CONSENT'		=> !empty($this->config[sender::CONFIG_PREFIX . 'consent']),
			'S_BRYXFR_CONTACTADMIN_HIDDEN'		=> $hidden_fields,
			'BRYXFR_CONTACTADMIN_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_CONTACTADMIN_NAME'			=> $data['name'],
			'BRYXFR_CONTACTADMIN_EMAIL'			=> $data['email'],
			'BRYXFR_CONTACTADMIN_SUBJECT'		=> $data['subject'],
			'BRYXFR_CONTACTADMIN_MESSAGE'		=> $data['message'],
			'BRYXFR_CONTACTADMIN_CONSENTED'		=> $data['consent'],
			'U_BRYXFR_CONTACTADMIN_PRIVACY'		=> append_sid($this->root_path . 'ucp.' . $this->php_ext, 'mode=privacy'),
		));
	}
}
