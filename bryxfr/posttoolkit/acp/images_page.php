<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\acp;

use bryxfr\posttoolkit\controller\images as controller;
use bryxfr\posttoolkit\images\library;
use bryxfr\posttoolkit\images\processor;

/**
 * Settings, space used and the latest images, which can be deleted.
 */
class images_page
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_posttoolkit_images';

	/** @var int Images per page of the list */
	const PER_PAGE = 20;

	/** @var array Limits of each setting */
	const LIMITS = array(
		'file_limit'	=> array(1, 100),
		'user_limit'	=> array(1, 100000),
		'board_limit'	=> array(1, 1000000),
		'max_side'		=> array(0, 8000),
		'daily_limit'	=> array(0, 10000),
	);

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/**
	 * Shows the page and handles its forms
	 *
	 * @return void
	 */
	public function main()
	{
		global $phpbb_container;

		/** @var library $images */
		$images = $phpbb_container->get('bryxfr.posttoolkit.images.library');
		$config = $phpbb_container->get('config');
		$language = $phpbb_container->get('language');
		$request = $phpbb_container->get('request');
		$template = $phpbb_container->get('template');
		$user = $phpbb_container->get('user');
		$log = $phpbb_container->get('log');

		$language->add_lang(array('images', 'acp_images'), 'bryxfr/posttoolkit');
		$this->tpl_name = 'acp_bryxfr_posttoolkit_images';
		$this->page_title = 'ACP_BRYXFR_POSTTOOLKIT_IMAGES_MANAGE';
		add_form_key(self::FORM_KEY);

		$values = array(
			'enabled'	=> (int) $config['bryxfr_posttoolkit_images_enabled'],
			'webp'		=> (int) $config['bryxfr_posttoolkit_images_webp'],
		);
		foreach (array_keys(self::LIMITS) as $name)
		{
			$values[$name] = (int) $config['bryxfr_posttoolkit_images_' . $name];
		}
		$errors = array();

		if ($request->is_set_post('delete_address'))
		{
			$address = $request->variable('address', '', true);
			$row = $images->from_address($address);

			if (!$row)
			{
				trigger_error($language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_ADDRESS_UNKNOWN') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			if (confirm_box(true))
			{
				$images->delete(array($row));
				$log->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_POSTTOOLKIT_IMAGES_DELETED', false, array(1));
				trigger_error($language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETED', 1) . adm_back_link($this->u_action));
			}

			confirm_box(false, $language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETE_CONFIRM', 1), build_hidden_fields(array(
				'delete_address'	=> 1,
				'address'			=> $address,
			)));
		}
		else if ($request->is_set_post('delete_images'))
		{
			$rows = $images->get($request->variable('images', array(0)));

			if ($rows && confirm_box(true))
			{
				$images->delete($rows);
				$log->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_POSTTOOLKIT_IMAGES_DELETED', false, array(count($rows)));
				trigger_error($language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETED', count($rows)) . adm_back_link($this->u_action));
			}
			else if ($rows)
			{
				confirm_box(false, $language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_DELETE_CONFIRM', count($rows)), build_hidden_fields(array(
					'delete_images'	=> 1,
					'images'		=> array_map('intval', array_column($rows, 'image_id')),
				)));
			}
		}
		else if ($request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$values['enabled'] = $request->variable('enabled', 0) ? 1 : 0;
			$values['webp'] = $request->variable('webp', 0) ? 1 : 0;
			foreach (self::LIMITS as $name => $limits)
			{
				$values[$name] = $request->variable($name, 0);
				if ($values[$name] < $limits[0] || $values[$name] > $limits[1])
				{
					$errors[] = $language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_' . strtoupper($name) . '_INVALID', $limits[0], $limits[1]);
				}
			}

			if ($values['max_side'] > 0 && $values['max_side'] < 320)
			{
				$errors[] = $language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_MAX_SIDE_INVALID', 320, self::LIMITS['max_side'][1]);
			}

			if (!$errors && ($values['file_limit'] > $values['user_limit'] || $values['user_limit'] > $values['board_limit']))
			{
				$errors[] = $language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_LIMITS_ORDER');
			}

			if (!$errors)
			{
				foreach ($values as $name => $value)
				{
					$config->set('bryxfr_posttoolkit_images_' . $name, $value);
				}

				$log->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_POSTTOOLKIT_IMAGES_SETTINGS');
				trigger_error($language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		$this->list_images($images, $phpbb_container->get('pagination'), $request, $template, $user, $language);

		$usage = $images->usage();
		$upload_max = min(self::ini_bytes(ini_get('upload_max_filesize')), self::ini_bytes(ini_get('post_max_size')));

		$template->assign_vars(array(
			'BRYXFR_POSTTOOLKIT_IMAGES_ERRORS'			=> implode('<br />', $errors),
			'BRYXFR_POSTTOOLKIT_IMAGES_ENABLED'			=> $values['enabled'],
			'BRYXFR_POSTTOOLKIT_IMAGES_WEBP'			=> $values['webp'],
			'BRYXFR_POSTTOOLKIT_IMAGES_GD_MISSING'		=> !processor::supported(),
			'BRYXFR_POSTTOOLKIT_IMAGES_WEBP_MISSING'	=> processor::supported() && !processor::webp_supported(),
			'BRYXFR_POSTTOOLKIT_IMAGES_DAILY_LIMIT'		=> $values['daily_limit'],
			'BRYXFR_POSTTOOLKIT_IMAGES_FILE_LIMIT'		=> $values['file_limit'],
			'BRYXFR_POSTTOOLKIT_IMAGES_USER_LIMIT'		=> $values['user_limit'],
			'BRYXFR_POSTTOOLKIT_IMAGES_BOARD_LIMIT'		=> $values['board_limit'],
			'BRYXFR_POSTTOOLKIT_IMAGES_MAX_SIDE'		=> $values['max_side'],
			'BRYXFR_POSTTOOLKIT_IMAGES_PHP_LIMIT'		=> ($upload_max > 0 && $upload_max < controller::bytes($values['file_limit'])) ? get_formatted_filesize($upload_max) : '',
			'BRYXFR_POSTTOOLKIT_IMAGES_TOTAL'			=> $language->lang('BRYXFR_POSTTOOLKIT_IMAGES_ACP_TOTAL', $usage['count'], get_formatted_filesize($usage['bytes']), get_formatted_filesize(controller::bytes($values['board_limit']))),
			'U_ACTION'									=> $this->u_action,
		));
	}

	/**
	 * Latest images of the board, or of one member when a name is given.
	 *
	 * @param library								$images
	 * @param \phpbb\pagination						$pagination
	 * @param \phpbb\request\request_interface		$request
	 * @param \phpbb\template\template				$template
	 * @param \phpbb\user							$user
	 * @param \phpbb\language\language				$language
	 * @return void
	 */
	protected function list_images(library $images, \phpbb\pagination $pagination, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, \phpbb\language\language $language)
	{
		$username = $request->variable('member', '', true);
		$user_id = 0;
		$u_list = $this->u_action;

		if ($username !== '')
		{
			global $phpbb_root_path, $phpEx;

			if (!function_exists('user_get_id_name'))
			{
				include($phpbb_root_path . 'includes/functions_user.' . $phpEx);
			}

			$user_ids = array();
			$names = array($username);
			user_get_id_name($user_ids, $names);
			$user_id = $user_ids ? (int) reset($user_ids) : -1;
			$u_list .= '&amp;member=' . urlencode($username);

			$template->assign_var('BRYXFR_POSTTOOLKIT_IMAGES_MEMBER_UNKNOWN', $user_id < 0 ? $language->lang('NO_USER') : '');
		}

		$total = $user_id < 0 ? 0 : $images->usage(max(0, $user_id))['count'];
		$start = $pagination->validate_start($request->variable('start', 0), self::PER_PAGE, $total);
		$rows = $user_id < 0 ? array() : $images->latest($start, self::PER_PAGE, $user_id);

		foreach ($rows as $row)
		{
			$template->assign_block_vars('bryxfr_posttoolkit_images', array(
				'ID'		=> (int) $row['image_id'],
				'URL'		=> library::url($row),
				'AUTHOR'	=> get_username_string('full', (int) $row['user_id'], (string) $row['username'], (string) $row['user_colour']),
				'TIME'		=> $user->format_date((int) $row['image_time']),
				'SIZE'		=> get_formatted_filesize((int) $row['image_size']),
				'WIDTH'		=> (int) $row['image_width'],
				'HEIGHT'	=> (int) $row['image_height'],
			));
		}

		// The filter is sent with GET, which drops the query of the action: it is sent again as hidden fields
		$query = array();
		parse_str((string) parse_url(htmlspecialchars_decode($this->u_action), PHP_URL_QUERY), $query);

		$pagination->generate_template_pagination($u_list, 'pagination', 'start', $total, self::PER_PAGE, $start);
		$template->assign_vars(array(
			'BRYXFR_POSTTOOLKIT_IMAGES_MEMBER'		=> $username,
			'S_BRYXFR_POSTTOOLKIT_IMAGES_HIDDEN'	=> build_hidden_fields($query),
		));
	}

	/**
	 * Bytes of a size written in php.ini, such as 8M.
	 *
	 * @param string $value
	 * @return int
	 */
	protected static function ini_bytes($value)
	{
		$value = trim((string) $value);
		$number = (int) $value;

		switch (strtolower(substr($value, -1)))
		{
			case 'g':
				$number *= 1024;
			// no break
			case 'm':
				$number *= 1024;
			// no break
			case 'k':
				$number *= 1024;
		}

		return $number;
	}
}
