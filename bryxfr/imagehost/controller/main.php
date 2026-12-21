<?php
/**
 *
 * Image Hosting. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\imagehost\controller;

use bryxfr\imagehost\images;
use bryxfr\imagehost\processor;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Receives images from the editor, shows them, and lists the images of the current member.
 */
class main
{
	/** @var int Images per page of the list */
	const PER_PAGE = 24;

	/** @var string Link hash name of the forms */
	const HASH = 'bryxfr_imagehost';

	/** @var images */
	protected $images;

	/** @var processor */
	protected $processor;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\language\language */
	protected $language;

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
	 * @param images							$images
	 * @param processor							$processor
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\pagination					$pagination
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(images $images, processor $processor, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\pagination $pagination, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->images = $images;
		$this->processor = $processor;
		$this->auth = $auth;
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
		$this->language->add_lang('common', 'bryxfr/imagehost');

		if (!self::allowed($this->config, $this->auth, $this->user))
		{
			return $this->error('BRYXFR_IMAGEHOST_DENIED', 403);
		}

		if (!check_link_hash($this->request->variable('hash', ''), self::HASH))
		{
			return $this->error('FORM_INVALID', 400);
		}

		// Values of the request are strings
		$file = $this->request->file('image');
		$error = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
		$file_limit = self::bytes($this->config['bryxfr_imagehost_file_limit']);

		if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($error === UPLOAD_ERR_OK && (int) $file['size'] > $file_limit))
		{
			return $this->error('BRYXFR_IMAGEHOST_TOO_BIG', 413, array(get_formatted_filesize($file_limit)));
		}

		if ($error !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']))
		{
			return $this->error('BRYXFR_IMAGEHOST_INVALID', 400);
		}

		try
		{
			$image = $this->processor->process($file['tmp_name'], (int) $this->config['bryxfr_imagehost_max_side']);
		}
		catch (\RuntimeException $e)
		{
			return $this->error($e->getMessage(), 400, array(processor::MAX_SIDE));
		}

		$size = strlen($image['data']);
		$mine = $this->images->usage((int) $this->user->data['user_id']);
		$board = $this->images->usage();

		if ($mine['bytes'] + $size > self::bytes($this->config['bryxfr_imagehost_user_limit']) || $board['bytes'] + $size > self::bytes($this->config['bryxfr_imagehost_board_limit']))
		{
			return $this->error('BRYXFR_IMAGEHOST_QUOTA', 413);
		}

		$row = $this->images->store($image, (int) $this->user->data['user_id']);
		if ($row === null)
		{
			return $this->error('BRYXFR_IMAGEHOST_STORAGE', 500);
		}

		$url = images::url($row);

		return new JsonResponse(array(
			'url'		=> $url,
			'bbcode'	=> '[img]' . $url . '[/img]',
			'width'		=> $row['image_width'],
			'height'	=> $row['image_height'],
		));
	}

	/**
	 * Sends an image. Images are public: anyone with the address can see them, as in a post.
	 *
	 * @param string $key
	 * @param string $ext
	 * @return Response
	 */
	public function view($key, $ext)
	{
		$file = $this->images->path($key, $ext);

		if (!isset(images::TYPES[$ext]) || !is_file($file))
		{
			return new Response('', 404, array('Content-Type' => 'text/plain'));
		}

		$response = new BinaryFileResponse($file, 200, array(
			'Content-Type'				=> images::TYPES[$ext],
			'Cache-Control'				=> 'public, max-age=31536000, immutable',
			'X-Content-Type-Options'	=> 'nosniff',
			'Content-Security-Policy'	=> "default-src 'none'",
		), true, 'inline');

		return $response;
	}

	/**
	 * Images of the current member, with their BBCode and a button to delete each one.
	 *
	 * @return Response
	 */
	public function mine()
	{
		$this->language->add_lang('common', 'bryxfr/imagehost');

		if (!$this->user->data['is_registered'])
		{
			login_box('', $this->language->lang('BRYXFR_IMAGEHOST_LOGIN'));
		}

		$user_id = (int) $this->user->data['user_id'];
		$u_mine = $this->helper->route('bryxfr_imagehost_mine');

		$image_id = $this->request->variable('delete', 0);
		if ($image_id)
		{
			$rows = $this->images->get(array($image_id), $user_id);
			if (!$rows)
			{
				throw new \phpbb\exception\http_exception(404, 'BRYXFR_IMAGEHOST_NOT_FOUND');
			}

			if (!confirm_box(true))
			{
				confirm_box(false, $this->language->lang('BRYXFR_IMAGEHOST_DELETE_CONFIRM'), build_hidden_fields(array('delete' => $image_id)));

				return redirect($u_mine);
			}

			$this->images->delete($rows);

			return $this->helper->message($this->language->lang('BRYXFR_IMAGEHOST_DELETED') . '<br /><br />' . $this->language->lang('BRYXFR_IMAGEHOST_BACK', '<a href="' . $u_mine . '">', '</a>'));
		}

		$usage = $this->images->usage($user_id);
		$start = $this->pagination->validate_start($this->request->variable('start', 0), self::PER_PAGE, $usage['count']);

		foreach ($this->images->of_user($user_id, $start, self::PER_PAGE) as $row)
		{
			$url = images::url($row);
			$this->template->assign_block_vars('bryxfr_imagehost_images', array(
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
			'BRYXFR_IMAGEHOST_USAGE'	=> $this->language->lang('BRYXFR_IMAGEHOST_USAGE', $usage['count'], get_formatted_filesize($usage['bytes']), get_formatted_filesize(self::bytes($this->config['bryxfr_imagehost_user_limit']))),
			'U_BRYXFR_IMAGEHOST_MINE'	=> $u_mine,
		));

		return $this->helper->render('imagehost_mine.html', $this->language->lang('BRYXFR_IMAGEHOST_MINE'));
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
		return $config['bryxfr_imagehost_enabled'] && $user->data['is_registered'] && $auth->acl_get('u_bryxfr_imagehost');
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

	/**
	 * Error answer, in the shape phpBB's AJAX scripts read.
	 *
	 * @param string	$message	Language key
	 * @param int		$status		HTTP status
	 * @param array		$args		Arguments of the message
	 * @return JsonResponse
	 */
	protected function error($message, $status, array $args = array())
	{
		return new JsonResponse(array(
			'MESSAGE_TITLE'	=> $this->language->lang('INFORMATION'),
			'MESSAGE_TEXT'	=> $this->language->lang($message, ...$args),
		), $status);
	}
}
