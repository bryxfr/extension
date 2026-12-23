<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use bryxfr\membertoolkit\features;
use bryxfr\membertoolkit\reactions\bar;
use bryxfr\membertoolkit\reactions\manager;

/**
 * Adds, changes or removes a reaction, and lists the members who reacted to a post.
 */
class reactions
{
	/** @var int Members per page of the list */
	public const PER_PAGE = 50;

	/** @var manager */
	protected $manager;

	/** @var bar */
	protected $bar;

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

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param manager							$manager
	 * @param bar								$bar
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\pagination					$pagination
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param string							$php_ext
	 */
	public function __construct(manager $manager, bar $bar, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\pagination $pagination, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, $php_ext)
	{
		$this->manager = $manager;
		$this->bar = $bar;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->pagination = $pagination;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->php_ext = $php_ext;
	}

	/**
	 * Adds, changes or removes the reaction of the current user (form sent with POST: type is a reaction type, or
	 * none to remove the reaction). Answers with the new bar to AJAX requests and goes back to the post otherwise.
	 *
	 * @param int $post_id
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function react($post_id)
	{
		$this->language->add_lang('reactions', 'bryxfr/membertoolkit');
		$post_id = (int) $post_id;

		if (!$this->config[features::REACTIONS])
		{
			return $this->error('BRYXFR_MTK_REACTIONS_OFF', 404);
		}

		if (empty($this->user->data['is_registered']))
		{
			if (!$this->request->is_ajax())
			{
				// Back to the post after the login: this address only answers to a form
				login_box($this->post_url($post_id), $this->language->lang('BRYXFR_MTK_REACTIONS_LOGIN'));
			}

			return $this->error('BRYXFR_MTK_REACTIONS_NOT_ALLOWED', 403);
		}

		if (!check_link_hash($this->request->variable('hash', '', false, \phpbb\request\request_interface::POST), 'bryxfr_mtk_reactions_' . $post_id))
		{
			return $this->error('FORM_INVALID', 400);
		}

		$post = $this->manager->post($post_id);
		if ($post === null || !$this->manager->can_view($post))
		{
			return $this->error('BRYXFR_MTK_REACTIONS_NO_POST', 404);
		}

		if (!$this->manager->can_react($post))
		{
			return $this->error('BRYXFR_MTK_REACTIONS_NOT_ALLOWED', 403);
		}

		if ($this->manager->rate_limited())
		{
			return $this->error('BRYXFR_MTK_REACTIONS_RATE_LIMIT', 429);
		}

		$type = $this->request->variable('type', '', false, \phpbb\request\request_interface::POST);
		if ($type !== 'none' && !isset(manager::TYPES[$type]))
		{
			return $this->error('FORM_INVALID', 400);
		}

		$type = ($type === 'none') ? '' : $type;
		$this->manager->set($post, $type);

		if (!$this->request->is_ajax())
		{
			redirect($this->post_url($post_id));
		}

		list($counts, $own, $latest) = $this->bar->load(array($post_id));

		$this->template->set_filenames(array('bryxfr_mtk_reactions_bar' => '@bryxfr_membertoolkit/reactions_ajax.html'));
		$this->template->assign_var('BRYXFR_MTK_REACTIONS_BAR', $this->bar->build(
			$post_id,
			true,
			isset($counts[$post_id]) ? $counts[$post_id] : array(),
			isset($own[$post_id]) ? $own[$post_id] : '',
			isset($latest[$post_id]) ? $latest[$post_id] : array()
		));

		return new JsonResponse(array(
			'html'		=> $this->template->assign_display('bryxfr_mtk_reactions_bar'),
			'message'	=> ($type !== '') ? $this->language->lang('BRYXFR_MTK_REACTIONS_ADDED', $this->language->lang('BRYXFR_MTK_REACTIONS_' . strtoupper($type))) : $this->language->lang('BRYXFR_MTK_REACTIONS_REMOVED'),
		));
	}

	/**
	 * Members who reacted to a post, newest first, with a filter by reaction.
	 *
	 * @param int $post_id
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	public function who($post_id)
	{
		$this->language->add_lang('reactions', 'bryxfr/membertoolkit');
		$post_id = (int) $post_id;

		if (!$this->config[features::REACTIONS])
		{
			return $this->error('BRYXFR_MTK_REACTIONS_OFF', 404);
		}

		$post = $this->manager->post($post_id);
		if ($post === null)
		{
			return $this->helper->message('BRYXFR_MTK_REACTIONS_NO_POST', array(), 'INFORMATION', 404);
		}

		if (!$this->manager->can_view($post))
		{
			if (empty($this->user->data['is_registered']))
			{
				login_box('', $this->language->lang('BRYXFR_MTK_REACTIONS_LOGIN'));
			}

			return $this->helper->message('NOT_AUTHORISED', array(), 'INFORMATION', 403);
		}

		$counts = $this->manager->counts(array($post_id));
		$counts = isset($counts[$post_id]) ? $counts[$post_id] : array();

		if ($this->request->is_ajax())
		{
			return $this->who_panel($post_id, $counts);
		}

		$type = $this->request->variable('type', '');
		$type = isset(manager::TYPES[$type]) ? $type : '';
		$total = ($type !== '') ? (isset($counts[$type]) ? $counts[$type] : 0) : array_sum($counts);

		$this->template->assign_block_vars('bryxfr_mtk_reactions_tabs', array(
			'LABEL'		=> $this->language->lang('BRYXFR_MTK_REACTIONS_ALL'),
			'COUNT'		=> array_sum($counts),
			'S_ACTIVE'	=> $type === '',
			'U_TAB'		=> $this->helper->route('bryxfr_membertoolkit_reactions_who', array('post_id' => $post_id)),
		));

		foreach (manager::TYPES as $key => $emoji)
		{
			if (!empty($counts[$key]))
			{
				$this->template->assign_block_vars('bryxfr_mtk_reactions_tabs', array(
					'EMOJI'		=> $emoji,
					'LABEL'		=> $this->language->lang('BRYXFR_MTK_REACTIONS_' . strtoupper($key)),
					'COUNT'		=> $counts[$key],
					'S_ACTIVE'	=> $type === $key,
					'U_TAB'		=> $this->helper->route('bryxfr_membertoolkit_reactions_who', array('post_id' => $post_id, 'type' => $key)),
				));
			}
		}

		$base_url = $this->helper->route('bryxfr_membertoolkit_reactions_who', ($type !== '') ? array('post_id' => $post_id, 'type' => $type) : array('post_id' => $post_id));
		$start = $this->pagination->validate_start($this->request->variable('start', 0), self::PER_PAGE, $total);
		$this->pagination->generate_template_pagination($base_url, 'pagination', 'start', $total, self::PER_PAGE, $start);

		foreach ($this->manager->who($post_id, $type, $start, self::PER_PAGE) as $row)
		{
			$this->template->assign_block_vars('bryxfr_mtk_reactions_who', array(
				'EMOJI'		=> manager::TYPES[$row['reaction_type']] ?? '',
				'LABEL'		=> isset(manager::TYPES[$row['reaction_type']]) ? $this->language->lang('BRYXFR_MTK_REACTIONS_' . strtoupper($row['reaction_type'])) : '',
				'USERNAME'	=> get_username_string('full', $row['user_id'], $row['username'], $row['user_colour']),
				'TIME'		=> $this->user->format_date((int) $row['reaction_time']),
			));
		}

		$title = $this->language->lang('BRYXFR_MTK_REACTIONS_WHO');

		$this->template->assign_vars(array(
			'BRYXFR_MTK_REACTIONS_TITLE'	=> $title,
			'BRYXFR_MTK_REACTIONS_SUBJECT'	=> censor_text($post['post_subject']),
			'BRYXFR_MTK_REACTIONS_TOTAL'	=> $this->language->lang('BRYXFR_MTK_REACTIONS_MEMBERS', $total),
			'U_BRYXFR_MTK_REACTIONS_POST'	=> $this->post_url($post_id),
		));

		return $this->helper->render('@bryxfr_membertoolkit/reactions_who.html', $title);
	}

	/**
	 * Short list of the members who reacted, for the panel under the post: the latest members of each reaction,
	 * then the number of the others, with a link to the full list.
	 *
	 * @param int	$post_id
	 * @param array	$counts [type => count]
	 * @return JsonResponse
	 */
	protected function who_panel($post_id, array $counts)
	{
		foreach (manager::TYPES as $key => $emoji)
		{
			if (empty($counts[$key]))
			{
				continue;
			}

			$names = array();
			foreach ($this->manager->who($post_id, $key, 0, bar::NAMES) as $row)
			{
				$names[] = get_username_string('full', $row['user_id'], $row['username'], $row['user_colour']);
			}

			$others = $counts[$key] - count($names);

			$this->template->assign_block_vars('bryxfr_mtk_reactions_who', array(
				'EMOJI'		=> $emoji,
				'LABEL'		=> $this->language->lang('BRYXFR_MTK_REACTIONS_' . strtoupper($key)),
				'COUNT'		=> $counts[$key],
				'NAMES'		=> implode($this->language->lang('COMMA_SEPARATOR'), $names),
				'OTHERS'	=> ($others > 0) ? $this->language->lang('BRYXFR_MTK_REACTIONS_OTHERS', $others) : '',
			));
		}

		$this->template->assign_var('U_BRYXFR_MTK_REACTIONS_ALL', $this->helper->route('bryxfr_membertoolkit_reactions_who', array('post_id' => (int) $post_id)));
		$this->template->set_filenames(array('bryxfr_mtk_reactions_who_panel' => '@bryxfr_membertoolkit/reactions_who_panel.html'));

		$response = new JsonResponse(array('html' => $this->template->assign_display('bryxfr_mtk_reactions_who_panel')));
		$response->headers->set('X-Robots-Tag', 'noindex');

		return $response;
	}

	/**
	 * Error answer: JSON for AJAX requests, a message page otherwise.
	 *
	 * @param string	$key	Language key
	 * @param int		$status	HTTP status
	 * @return \Symfony\Component\HttpFoundation\Response
	 */
	protected function error($key, $status)
	{
		if ($this->request->is_ajax())
		{
			return new JsonResponse(array(
				'MESSAGE_TITLE'	=> $this->language->lang('INFORMATION'),
				'MESSAGE_TEXT'	=> $this->language->lang($key),
			), $status);
		}

		return $this->helper->message($key, array(), 'INFORMATION', $status);
	}

	/**
	 * Absolute address of a post.
	 *
	 * @param int $post_id
	 * @return string
	 */
	protected function post_url($post_id)
	{
		return append_sid(generate_board_url() . '/viewtopic.' . $this->php_ext, 'p=' . (int) $post_id) . '#p' . (int) $post_id;
	}
}
