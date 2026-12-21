<?php
/**
 *
 * Image Hosting. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\imagehost\acp;

use bryxfr\imagehost\controller\main;
use bryxfr\imagehost\images;

/**
 * ACP module: settings, space used and the latest images, which can be deleted.
 */
class main_module
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_imagehost';

	/** @var int Images per page of the list */
	const PER_PAGE = 20;

	/** @var array Limits of each setting */
	const LIMITS = array(
		'file_limit'	=> array(1, 100),
		'user_limit'	=> array(1, 100000),
		'board_limit'	=> array(1, 1000000),
		'max_side'		=> array(0, 8000),
	);

	/** @var string */
	public $page_title;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/**
	 * Main ACP module
	 *
	 * @param int		$id
	 * @param string	$mode
	 * @return void
	 */
	public function main($id, $mode)
	{
		global $phpbb_container;

		/** @var images $images */
		$images = $phpbb_container->get('bryxfr.imagehost.images');
		$config = $phpbb_container->get('config');
		$language = $phpbb_container->get('language');
		$request = $phpbb_container->get('request');
		$template = $phpbb_container->get('template');
		$user = $phpbb_container->get('user');
		$log = $phpbb_container->get('log');

		$language->add_lang(array('common', 'acp_imagehost'), 'bryxfr/imagehost');
		$this->tpl_name = 'acp_bryxfr_imagehost';
		$this->page_title = 'ACP_BRYXFR_IMAGEHOST_MANAGE';
		add_form_key(self::FORM_KEY);

		$values = array('enabled' => (int) $config['bryxfr_imagehost_enabled']);
		foreach (array_keys(self::LIMITS) as $name)
		{
			$values[$name] = (int) $config['bryxfr_imagehost_' . $name];
		}
		$errors = array();

		if ($request->is_set_post('delete_images'))
		{
			$rows = $images->get($request->variable('images', array(0)));

			if ($rows && confirm_box(true))
			{
				$images->delete($rows);
				$log->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_IMAGEHOST_DELETED', false, array(count($rows)));
				trigger_error($language->lang('BRYXFR_IMAGEHOST_ACP_DELETED', count($rows)) . adm_back_link($this->u_action));
			}
			else if ($rows)
			{
				confirm_box(false, $language->lang('BRYXFR_IMAGEHOST_ACP_DELETE_CONFIRM', count($rows)), build_hidden_fields(array(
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
			foreach (self::LIMITS as $name => $limits)
			{
				$values[$name] = $request->variable($name, 0);
				if ($values[$name] < $limits[0] || $values[$name] > $limits[1])
				{
					$errors[] = $language->lang('BRYXFR_IMAGEHOST_ACP_' . strtoupper($name) . '_INVALID', $limits[0], $limits[1]);
				}
			}

			if ($values['max_side'] > 0 && $values['max_side'] < 320)
			{
				$errors[] = $language->lang('BRYXFR_IMAGEHOST_ACP_MAX_SIDE_INVALID', 320, self::LIMITS['max_side'][1]);
			}

			if (!$errors && ($values['file_limit'] > $values['user_limit'] || $values['user_limit'] > $values['board_limit']))
			{
				$errors[] = $language->lang('BRYXFR_IMAGEHOST_ACP_LIMITS_ORDER');
			}

			if (!$errors)
			{
				foreach ($values as $name => $value)
				{
					$config->set('bryxfr_imagehost_' . $name, $value);
				}

				$log->add('admin', $user->data['user_id'], $user->ip, 'LOG_BRYXFR_IMAGEHOST_SETTINGS');
				trigger_error($language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
			}
		}

		$this->list_images($images, $phpbb_container->get('pagination'), $request, $template, $user);

		$usage = $images->usage();
		$upload_max = min(self::ini_bytes(ini_get('upload_max_filesize')), self::ini_bytes(ini_get('post_max_size')));

		$template->assign_vars(array(
			'BRYXFR_IMAGEHOST_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_IMAGEHOST_ENABLED'		=> $values['enabled'],
			'BRYXFR_IMAGEHOST_FILE_LIMIT'	=> $values['file_limit'],
			'BRYXFR_IMAGEHOST_USER_LIMIT'	=> $values['user_limit'],
			'BRYXFR_IMAGEHOST_BOARD_LIMIT'	=> $values['board_limit'],
			'BRYXFR_IMAGEHOST_MAX_SIDE'		=> $values['max_side'],
			'BRYXFR_IMAGEHOST_PHP_LIMIT'	=> ($upload_max > 0 && $upload_max < main::bytes($values['file_limit'])) ? get_formatted_filesize($upload_max) : '',
			'BRYXFR_IMAGEHOST_TOTAL'		=> $language->lang('BRYXFR_IMAGEHOST_ACP_TOTAL', $usage['count'], get_formatted_filesize($usage['bytes']), get_formatted_filesize(main::bytes($values['board_limit']))),
			'U_ACTION'						=> $this->u_action,
		));
	}

	/**
	 * Latest images of the board.
	 *
	 * @param images								$images
	 * @param \phpbb\pagination						$pagination
	 * @param \phpbb\request\request_interface		$request
	 * @param \phpbb\template\template				$template
	 * @param \phpbb\user							$user
	 * @return void
	 */
	protected function list_images(images $images, \phpbb\pagination $pagination, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$total = $images->usage()['count'];
		$start = $pagination->validate_start($request->variable('start', 0), self::PER_PAGE, $total);

		foreach ($images->latest($start, self::PER_PAGE) as $row)
		{
			$template->assign_block_vars('bryxfr_imagehost_images', array(
				'ID'		=> (int) $row['image_id'],
				'URL'		=> images::url($row),
				'AUTHOR'	=> get_username_string('full', (int) $row['user_id'], (string) $row['username'], (string) $row['user_colour']),
				'TIME'		=> $user->format_date((int) $row['image_time']),
				'SIZE'		=> get_formatted_filesize((int) $row['image_size']),
				'WIDTH'		=> (int) $row['image_width'],
				'HEIGHT'	=> (int) $row['image_height'],
			));
		}

		$pagination->generate_template_pagination($this->u_action, 'pagination', 'start', $total, self::PER_PAGE, $start);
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
