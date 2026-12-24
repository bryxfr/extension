<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\controller;

use bryxfr\posttoolkit\counter_lock;
use bryxfr\posttoolkit\images\library;
use bryxfr\posttoolkit\images\processor;
use bryxfr\posttoolkit\members;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Receives images from the editor, shows them, and lists the images of the current member.
 */
class images extends base
{
	/** @var int Images per page of the list */
	const PER_PAGE = 24;

	/** @var string Link hash name of the forms */
	const HASH = 'bryxfr_posttoolkit_images';

	/** @var int Images listed at once in the panel of the editor */
	const PANEL_PAGE = 12;

	/** @var int Sending attempts allowed in a short time, refused ones included */
	const BURST = 20;

	/** @var int Duration of the short time, in seconds */
	const BURST_TIME = 600;

	/** @var library */
	protected $images;

	/** @var processor */
	protected $processor;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\pagination */
	protected $pagination;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Constructor
	 *
	 * @param library							$images
	 * @param processor							$processor
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\pagination					$pagination
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(library $images, processor $processor, \phpbb\auth\auth $auth, \phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\pagination $pagination, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->images = $images;
		$this->processor = $processor;
		$this->auth = $auth;
		$this->cache = $cache;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->pagination = $pagination;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * Receives one image sent from the editor and answers with its address.
	 *
	 * @return JsonResponse
	 */
	public function upload()
	{
		$this->language->add_lang('images', 'bryxfr/posttoolkit');

		if (!self::allowed($this->config, $this->auth, $this->user))
		{
			return $this->denied($this->user, 'BRYXFR_POSTTOOLKIT_IMAGES_DENIED');
		}

		if (!check_link_hash($this->request->variable('hash', ''), self::HASH))
		{
			return $this->error('FORM_INVALID', 400);
		}

		$user_id = (int) $this->user->data['user_id'];

		if ($this->too_fast('_bryxfr_posttoolkit_images_tries_', $user_id, self::BURST, self::BURST_TIME))
		{
			return $this->error('BRYXFR_POSTTOOLKIT_IMAGES_TOO_FAST', 429, array(self::BURST, self::BURST_TIME / 60));
		}

		$daily = (int) $this->config['bryxfr_posttoolkit_images_daily_limit'];

		if ($daily && $this->images->sent_since($user_id, time() - 86400) >= $daily)
		{
			return $this->error('BRYXFR_POSTTOOLKIT_IMAGES_DAILY', 429, array($daily));
		}

		// Values of the request are strings
		$file = $this->request->file('image');
		$error = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
		$file_limit = self::bytes($this->config['bryxfr_posttoolkit_images_file_limit']);

		if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($error === UPLOAD_ERR_OK && (int) $file['size'] > $file_limit))
		{
			return $this->error('BRYXFR_POSTTOOLKIT_IMAGES_TOO_BIG', 413, array(get_formatted_filesize($file_limit)));
		}

		if ($error !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']))
		{
			return $this->error('BRYXFR_POSTTOOLKIT_IMAGES_INVALID', 400);
		}
		$this->answer_for_gd();

		try
		{
			$image = $this->processor->process($file['tmp_name'], (int) $this->config['bryxfr_posttoolkit_images_max_side'], (bool) $this->config['bryxfr_posttoolkit_images_webp']);
		}
		catch (\RuntimeException $e)
		{
			return $this->error($e->getMessage(), 400, array($e->getCode()));
		}

		// Images sent at the same moment are stored one by one: each one finds the number and the room left by the others
		$size = strlen($image['data']);
		$lock = counter_lock::acquire($this->cache, '_bryxfr_posttoolkit_images_store');

		if ($daily && $this->images->sent_since($user_id, time() - 86400) >= $daily)
		{
			$lock->release();

			return $this->error('BRYXFR_POSTTOOLKIT_IMAGES_DAILY', 429, array($daily));
		}
		$has_room = $this->images->usage($user_id)['bytes'] + $size <= self::bytes($this->config['bryxfr_posttoolkit_images_user_limit'])
			&& $this->images->usage()['bytes'] + $size <= self::bytes($this->config['bryxfr_posttoolkit_images_board_limit']);
		$row = $has_room ? $this->images->store($image, $user_id) : null;
		$lock->release();

		if (!$has_room)
		{
			return $this->error('BRYXFR_POSTTOOLKIT_IMAGES_QUOTA', 413);
		}

		if ($row === null)
		{
			return $this->error('BRYXFR_POSTTOOLKIT_IMAGES_STORAGE', 500);
		}

		$url = library::url($row);

		return new JsonResponse(array(
			'url'		=> $url,
			'bbcode'	=> '[img]' . $url . '[/img]',
			'width'		=> $row['image_width'],
			'height'	=> $row['image_height'],
		));
	}

	/**
	 * Before version 8.4 of PHP, GD stops the page on a damaged WebP, and nothing can catch this error: the image is then
	 * refused at the end of the page, in place of the message of PHP.
	 *
	 * @return void
	 */
	protected function answer_for_gd()
	{
		@ini_set('display_errors', '0');

		register_shutdown_function(function () {
			$error = error_get_last();

			if ($error !== null && $error['type'] === E_ERROR && strpos($error['message'], 'gd-webp') === 0)
			{
				$this->error('BRYXFR_POSTTOOLKIT_IMAGES_INVALID', 400)->send();
			}
		});
	}

	/**
	 * Sends an image. Images are public: anyone with the address can see them, as in a post. Only browsers keep
	 * them, not shared caches: phpBB may add session cookies, which they must not give to other visitors.
	 *
	 * @param string $key
	 * @param string $ext
	 * @return Response
	 */
	public function view($key, $ext)
	{
		$file = $this->images->path($key, $ext);

		if (!isset(library::TYPES[$ext]) || !is_file($file))
		{
			return new Response('', 404, array('Content-Type' => 'text/plain'));
		}

		$response = new BinaryFileResponse($file, 200, array(
			'Content-Type'				=> library::TYPES[$ext],
			'Cache-Control'				=> 'private, max-age=31536000, immutable',
			'X-Content-Type-Options'	=> 'nosniff',
			'Content-Security-Policy'	=> "default-src 'none'",
		), false, 'inline');

		return $response;
	}

	/**
	 * Images of the current member, with their BBCode and a button to delete each one.
	 *
	 * @return Response
	 */
	public function mine()
	{
		$this->language->add_lang('images', 'bryxfr/posttoolkit');

		if (!$this->user->data['is_registered'])
		{
			login_box('', $this->language->lang('BRYXFR_POSTTOOLKIT_IMAGES_LOGIN'));
		}

		$user_id = (int) $this->user->data['user_id'];
		$u_mine = $this->helper->route('bryxfr_posttoolkit_images_mine');

		$image_id = $this->request->variable('delete', 0);
		if ($image_id)
		{
			$rows = $this->images->get(array($image_id), $user_id);
			if (!$rows)
			{
				throw new \phpbb\exception\http_exception(404, 'BRYXFR_POSTTOOLKIT_IMAGES_NOT_FOUND');
			}

			if (!confirm_box(true))
			{
				confirm_box(false, $this->language->lang('BRYXFR_POSTTOOLKIT_IMAGES_DELETE_CONFIRM'), build_hidden_fields(array('delete' => $image_id)));

				return redirect($u_mine);
			}

			$this->images->delete($rows);

			return $this->helper->message($this->language->lang('BRYXFR_POSTTOOLKIT_IMAGES_DELETED') . '<br /><br />' . $this->language->lang('BRYXFR_POSTTOOLKIT_IMAGES_BACK', '<a href="' . $u_mine . '">', '</a>'));
		}

		$usage = $this->images->usage($user_id);
		$start = $this->pagination->validate_start($this->request->variable('start', 0), self::PER_PAGE, $usage['count']);

		foreach ($this->images->of_user($user_id, $start, self::PER_PAGE) as $row)
		{
			$url = library::url($row);
			$this->template->assign_block_vars('bryxfr_posttoolkit_images', array(
				'ID'		=> (int) $row['image_id'],
				'URL'		=> $url,
				'BBCODE'	=> '[img]' . $url . '[/img]',
				'TIME'		=> $this->user->format_date((int) $row['image_time']),
				'SIZE'		=> get_formatted_filesize((int) $row['image_size']),
				'WIDTH'		=> (int) $row['image_width'],
				'HEIGHT'	=> (int) $row['image_height'],
			));
		}

		$this->pagination->generate_template_pagination($u_mine, 'pagination', 'start', $usage['count'], self::PER_PAGE, $start);

		$this->template->assign_vars(array(
			'BRYXFR_POSTTOOLKIT_IMAGES_USAGE'	=> $this->language->lang('BRYXFR_POSTTOOLKIT_IMAGES_USAGE', $usage['count'], get_formatted_filesize($usage['bytes']), get_formatted_filesize(self::bytes($this->config['bryxfr_posttoolkit_images_user_limit']))),
			'U_BRYXFR_POSTTOOLKIT_IMAGES_MINE'	=> $u_mine,
		));

		return $this->helper->render('images_mine.html', $this->language->lang('BRYXFR_POSTTOOLKIT_IMAGES_MINE'));
	}

	/**
	 * Images of the current member for the panel of the editor, newest first, with their usage.
	 *
	 * @return JsonResponse
	 */
	public function panel()
	{
		$this->language->add_lang('images', 'bryxfr/posttoolkit');

		if (!members::is_member($this->user))
		{
			return $this->denied($this->user);
		}

		$user_id = (int) $this->user->data['user_id'];
		$usage = $this->images->usage($user_id);
		$start = max(0, $this->request->variable('start', 0));
		$list = array();

		foreach ($this->images->of_user($user_id, $start, self::PANEL_PAGE) as $row)
		{
			$url = library::url($row);
			$list[] = array(
				'id'		=> (int) $row['image_id'],
				'url'		=> $url,
				'bbcode'	=> '[img]' . $url . '[/img]',
				'label'		=> $this->user->format_date((int) $row['image_time']),
			);
		}

		$daily = (int) $this->config['bryxfr_posttoolkit_images_daily_limit'];

		return new JsonResponse(array(
			'images'	=> $list,
			'more'		=> $start + self::PANEL_PAGE < $usage['count'],
			'next'		=> $start + self::PANEL_PAGE,
			'usage'		=> $this->language->lang('BRYXFR_POSTTOOLKIT_IMAGES_PANEL_USAGE',
				get_formatted_filesize($usage['bytes']),
				get_formatted_filesize(self::bytes($this->config['bryxfr_posttoolkit_images_user_limit'])),
				$this->images->sent_since($user_id, time() - 86400),
				$daily ?: '∞'
			),
		));
	}

	/**
	 * Deletes one image of the current member from the panel of the editor.
	 *
	 * @param int $image_id
	 * @return JsonResponse
	 */
	public function delete($image_id)
	{
		$this->language->add_lang('images', 'bryxfr/posttoolkit');

		if (!members::is_member($this->user))
		{
			return $this->denied($this->user);
		}

		if (!check_link_hash($this->request->variable('hash', ''), self::HASH))
		{
			return $this->error('FORM_INVALID', 400);
		}

		$rows = $this->images->get(array((int) $image_id), (int) $this->user->data['user_id']);

		if (!$rows)
		{
			return $this->error('BRYXFR_POSTTOOLKIT_IMAGES_NOT_FOUND', 404);
		}

		$this->images->delete($rows);

		return new JsonResponse(array('deleted' => (int) $image_id, 'message' => $this->language->lang('BRYXFR_POSTTOOLKIT_IMAGES_DELETED')));
	}

	/**
	 * Whether the current user may send images.
	 *
	 * @param \phpbb\config\config	$config
	 * @param \phpbb\auth\auth		$auth
	 * @param \phpbb\user			$user
	 * @return bool
	 */
	public static function allowed(\phpbb\config\config $config, \phpbb\auth\auth $auth, \phpbb\user $user)
	{
		return $config['bryxfr_posttoolkit_images_enabled'] && processor::supported() && $user->data['is_registered'] && $auth->acl_get('u_bryxfr_posttoolkit_images');
	}

	/**
	 * Bytes of a limit set in MiB.
	 *
	 * @param int $mib
	 * @return int
	 */
	public static function bytes($mib)
	{
		return (int) $mib * 1048576;
	}
}
