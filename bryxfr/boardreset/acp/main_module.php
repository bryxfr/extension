<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset\acp;

use bryxfr\boardreset\exception\step_failed;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP module, for founders only: what the reset does, backup, then confirmation by a phrase and the password.
 */
class main_module
{
	const FORM_KEY = 'bryxfr_boardreset';

	public $u_action;
	public $tpl_name;
	public $page_title;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var \bryxfr\boardreset\manager */
	protected $manager;

	/** @var \bryxfr\boardreset\job */
	protected $job;

	public function main($id, $mode)
	{
		global $phpbb_container, $phpbb_log;

		$this->language = $phpbb_container->get('language');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');
		$this->manager = $phpbb_container->get('bryxfr.boardreset.manager');
		$this->job = $phpbb_container->get('bryxfr.boardreset.job');

		$this->language->add_lang(array('acp_boardreset', 'boardreset_run'), 'bryxfr/boardreset');
		$this->tpl_name = 'acp_bryxfr_boardreset';
		$this->page_title = 'ACP_BRYXFR_BOARDRESET';

		if ((int) $this->user->data['user_type'] !== USER_FOUNDER)
		{
			trigger_error('ACP_BRYXFR_BOARDRESET_FOUNDERS', E_USER_WARNING);
		}
		add_form_key(self::FORM_KEY);

		@set_time_limit(0);

		try
		{
			$open = $this->manager->open();
			$running = false;

			if ($this->request->is_set_post('start') && !$open)
			{
				$this->check_form();
				$this->start($phpbb_container->get('bryxfr.boardreset.files'));
				$phpbb_log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_BOARDRESET_START');
				$open = $running = true;
			}
			else if ($this->request->is_set_post('cancel') && $open)
			{
				$this->check_form();

				if (!$this->manager->cancel())
				{
					trigger_error($this->language->lang('ACP_BRYXFR_BOARDRESET_TOO_LATE') . adm_back_link($this->u_action), E_USER_WARNING);
				}
				$phpbb_log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_BOARDRESET_CANCEL');
				trigger_error($this->language->lang('ACP_BRYXFR_BOARDRESET_CANCELLED') . adm_back_link($this->u_action));
			}
			else if ($this->request->is_set_post('confirm') && $open && $this->manager->is_saved())
			{
				$this->check_form();
				$this->confirm($phpbb_container->get('passwords.manager'));
			}
			else if ($open && !$this->manager->is_saved() && check_link_hash($this->request->variable('hash', ''), self::FORM_KEY))
			{
				$this->manager->advance();
				$running = true;
			}
		}
		catch (step_failed $error)
		{
			trigger_error($this->get_text($error->get_message()) . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (!$open)
		{
			$this->show_summary($phpbb_container);
		}
		else if (!$this->manager->is_saved())
		{
			$this->show_progress($running);
		}
		else
		{
			$this->show_confirmation();
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_BOARDRESET_SUMMARY'	=> !$open,
			'S_BRYXFR_BOARDRESET_SAVED'		=> $open && $this->manager->is_saved(),
			'U_ACTION'						=> $this->u_action,
		));
	}

	/**
	 * Refuse a form that does not come from this page.
	 *
	 * @return void
	 */
	protected function check_form()
	{
		if (!check_form_key(self::FORM_KEY))
		{
			trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
		}
	}

	/**
	 * Start the backup, unless something prevents the reset.
	 *
	 * @param \bryxfr\boardreset\files $files
	 * @return void
	 */
	protected function start(\bryxfr\boardreset\files $files)
	{
		$obstacles = $this->manager->get_obstacles($files);

		if ($obstacles)
		{
			trigger_error(implode('<br />', array_map(array($this, 'get_text'), $obstacles)) . adm_back_link($this->u_action), E_USER_WARNING);
		}
		$this->manager->start();
	}

	/**
	 * Check the phrase and the password, then leave the board for the page that resets it.
	 *
	 * @param \phpbb\passwords\manager $passwords
	 * @return void
	 */
	protected function confirm(\phpbb\passwords\manager $passwords)
	{
		if (!$this->manager->is_current())
		{
			trigger_error($this->language->lang('ACP_BRYXFR_BOARDRESET_EXPIRED') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (trim($this->request->variable('phrase', '', true)) !== $this->language->lang('ACP_BRYXFR_BOARDRESET_PHRASE'))
		{
			trigger_error($this->language->lang('ACP_BRYXFR_BOARDRESET_PHRASE_WRONG') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		// The account keeps its password: it has to be known, and to work without any other way of logging in.
		$password = $this->request->untrimmed_variable('password', '', true);

		if ($password === '' || !$passwords->check($password, $this->user->data['user_password'], $this->user->data))
		{
			trigger_error($this->language->lang('ACP_BRYXFR_BOARDRESET_PASSWORD_WRONG') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		redirect($this->manager->confirm($this->user->data['user_id'], $this->language->lang('USER_LANG'), $this->request->variable('members', false)));
	}

	/**
	 * What the reset takes away and leaves in place.
	 *
	 * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
	 * @return void
	 */
	protected function show_summary($container)
	{
		/** @var \bryxfr\boardreset\tables $tables */
		$tables = $container->get('bryxfr.boardreset.tables');
		/** @var \bryxfr\boardreset\files $files */
		$files = $container->get('bryxfr.boardreset.files');

		$list = $tables->get_board_tables();

		foreach ($files->get_summary() as $folder => $count)
		{
			$this->template->assign_block_vars('bryxfr_folders', array('NAME' => $folder . '/', 'COUNT' => $count));
		}

		foreach ($this->manager->get_obstacles($files) as $obstacle)
		{
			$this->template->assign_block_vars('bryxfr_obstacles', array('TEXT' => $this->get_text($obstacle)));
		}

		$this->assign_list('bryxfr_tables', array_keys($list));
		$this->assign_list('bryxfr_others', $tables->get_other_prefixes());
		$this->assign_list('bryxfr_unknown', array_merge($files->get_unknown(), $files->get_custom_paths($container->get('config'))));

		$this->template->assign_vars(array(
			'BRYXFR_BOARDRESET_TABLES'	=> count($list),
			'BRYXFR_BOARDRESET_SIZE'	=> get_formatted_filesize(array_sum(array_column($list, 'size'))),
		));
	}

	/**
	 * Progress of the backup. The next step starts by itself, unless the last one failed or the page was just opened:
	 * the backup can then be continued or cancelled.
	 *
	 * @param bool $running		Whether a step was made by this request
	 * @return void
	 */
	protected function show_progress($running)
	{
		$url = $this->u_action . '&amp;hash=' . generate_link_hash(self::FORM_KEY);
		$error = $this->job->get('error', array());

		if ($running && !$error)
		{
			meta_refresh(1, $url);
		}

		$this->template->assign_vars(array(
			'BRYXFR_BOARDRESET_ERROR'		=> $error ? $this->get_text($error) : '',
			'BRYXFR_BOARDRESET_PROGRESS'	=> $this->language->lang('ACP_BRYXFR_BOARDRESET_PROGRESS', count($this->job->get('parts', array())), count($this->job->get('tables', array()))),
			'U_BRYXFR_BOARDRESET_NEXT'		=> $url,
		));
	}

	/**
	 * Result of the backup and form of the confirmation.
	 *
	 * @return void
	 */
	protected function show_confirmation()
	{
		$parts = $this->job->get('parts');

		$this->template->assign_vars(array(
			'BRYXFR_BOARDRESET_BACKUP'		=> 'store/' . $this->job->get('backup'),
			'BRYXFR_BOARDRESET_CHECKED'		=> $this->language->lang('ACP_BRYXFR_BOARDRESET_CHECKED', count($parts), array_sum(array_column($parts, 'rows'))),
			'BRYXFR_BOARDRESET_MEMBERS'		=> $this->manager->count_members($this->user->data['user_id']),
			'BRYXFR_BOARDRESET_TIME'		=> $this->user->format_date($this->job->get('backup_time')),
			'BRYXFR_BOARDRESET_USERNAME'	=> $this->user->data['username'],
			'S_BRYXFR_BOARDRESET_CURRENT'	=> $this->manager->is_current(),
		));
	}

	/**
	 * Send a list to the template.
	 *
	 * @param string $block
	 * @param array	 $items
	 * @return void
	 */
	protected function assign_list($block, array $items)
	{
		foreach ($items as $item)
		{
			// A name that is not in UTF-8, as those of old archives, would be shown empty
			$name = preg_match('//u', $item) ? $item : mb_convert_encoding($item, 'UTF-8', 'ISO-8859-1');

			$this->template->assign_block_vars($block, array('NAME' => utf8_htmlspecialchars($name)));
		}
	}

	/**
	 * Text of a message, its arguments being escaped.
	 *
	 * @param array $message	Language key and its arguments
	 * @return string
	 */
	protected function get_text(array $message)
	{
		$key = array_shift($message);

		return $this->language->lang($key, ...array_map('utf8_htmlspecialchars', array_map('strval', $message)));
	}
}
