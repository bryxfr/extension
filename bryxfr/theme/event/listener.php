<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\event;

use bryxfr\theme\builder;
use bryxfr\theme\code;
use bryxfr\theme\files;
use bryxfr\theme\prosilver;
use bryxfr\theme\store;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shows the theme in use, or the drafts of a theme to the administrator who previews it,
 * on prosilver and the styles based on it.
 */
class listener implements EventSubscriberInterface
{
	/** @var string Parameter of the address that asks for the preview of a theme */
	const PREVIEW = 'bryxfr_theme_preview';

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var builder */
	protected $builder;

	/** @var files */
	protected $files;

	/** @var prosilver */
	protected $prosilver;

	/** @var store */
	protected $store;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var array Replaced images of the page: name in the theme folder => address */
	protected $images = array();

	/** @var array Addresses of the replaced images, by path of the theme folder */
	protected $references = array();

	/** @var bool Whether the page shows the drafts of a theme */
	protected $previewing = false;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param builder							$builder
	 * @param files								$files
	 * @param prosilver							$prosilver
	 * @param store								$store
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\language\language $language, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, builder $builder, files $files, prosilver $prosilver, store $store, $root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->language = $language;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->builder = $builder;
		$this->files = $files;
		$this->prosilver = $prosilver;
		$this->store = $store;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Events listened to
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'								=> 'add_permission',
			'core.page_header_after'						=> 'add_theme',
			'core.twig_environment_render_template_after'	=> array(array('replace_images'), array('list_templates')),
		);
	}

	/**
	 * Adds the permission of the extension.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['a_bryxfr_theme'] = array('lang' => 'ACL_A_BRYXFR_THEME', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * Adds the theme in use, or the previewed drafts, to the page.
	 *
	 * @return void
	 */
	public function add_theme()
	{
		global $phpbb_admin_path;

		if (!$this->is_prosilver() || (defined('ADMIN_START') && ADMIN_START))
		{
			return;
		}

		$preview = $this->preview();
		$build = $preview !== null ? $this->builder->build($preview['id'], true) : $this->builder->published();

		if ($build['templates'] !== '')
		{
			$path = $this->files->templates_path($build['templates']);
			if ($path !== null && $preview !== null)
			{
				$this->prosilver->preview($path);
			}
			else if ($path !== null)
			{
				$this->prosilver->prepend($path);
			}
		}

		$role = code::role($this->user, $this->auth);
		$page = pathinfo(explode('/', isset($this->user->page['page_name']) ? $this->user->page['page_name'] : '')[0], PATHINFO_FILENAME);

		foreach (array('stylesheets', 'scripts') as $kind)
		{
			foreach ($build[$kind] as $file)
			{
				if (code::visible($file['options'], $role, $page))
				{
					$this->template->assign_block_vars('bryxfr_theme_' . $kind, array(
						'NAME'	=> $file['name'],
						'URL'	=> $this->files->url($file['file']),
					));
				}
			}
		}

		$this->images = array_map(array($this->builder, 'image_url'), $build['images']);
		$this->template->assign_vars(array(
			'U_BRYXFR_THEME_COLOURS'		=> $build['colours'] !== '' ? $this->files->url($build['colours']) : '',
			'U_BRYXFR_THEME_BACKGROUNDS'	=> $build['backgrounds'] !== '' ? $this->files->url($build['backgrounds']) : '',
			'U_BRYXFR_THEME_ICON'			=> $this->builder->image_url($build['icon']),
		));

		if ($preview !== null)
		{
			// Personal preview: neither shared caches nor search engines keep it
			header('Cache-Control: private, no-store');
			header('X-Robots-Tag: noindex');

			$this->language->add_lang('common', 'bryxfr/theme');
			$this->previewing = true;
			set_exception_handler(array($this, 'show_failure'));
			$this->template->assign_vars(array(
				'S_BRYXFR_THEME_PREVIEW'	=> true,
				'BRYXFR_THEME_PREVIEW_ID'	=> $preview['id'],
				'BRYXFR_THEME_PREVIEW_NAME'	=> $preview['name'],
				'U_BRYXFR_THEME_EDIT'		=> append_sid($phpbb_admin_path . 'index.' . $this->php_ext, 'i=-bryxfr-theme-acp-main_module&amp;mode=colours&amp;theme_id=' . $preview['id'], true, $this->user->session_id),
			));
		}
	}

	/**
	 * Replaces the address of the replaced images of prosilver in the img tags of each rendered
	 * template, those of the extensions included.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function replace_images($event)
	{
		if (!$this->images)
		{
			return;
		}

		$context = $event['context'];
		$theme_path = isset($context['T_THEME_PATH']) ? rtrim((string) $context['T_THEME_PATH'], '/') : '';
		if ($theme_path === '')
		{
			return;
		}

		if (!isset($this->references[$theme_path]))
		{
			$this->references[$theme_path] = array();
			foreach ($this->images as $name => $url)
			{
				$this->references[$theme_path][$theme_path . '/' . $name] = $url;
			}
		}

		$event['output'] = builder::replace_img($event['output'], $this->references[$theme_path]);
	}

	/**
	 * Adds to a previewed page the names of its templates, which the workshop lists.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function list_templates($event)
	{
		$end = $this->previewing ? strripos($event['output'], '</body>') : false;
		if ($end === false)
		{
			return;
		}

		$list = '<script type="application/json" id="bryxfr-theme-templates">' . json_encode($this->prosilver->shown(), JSON_HEX_TAG) . '</script>';
		$event['output'] = substr_replace($event['output'], $list, $end, 0);
	}

	/**
	 * Tells why a previewed page cannot be shown: a template of the draft that stops while the page is made.
	 *
	 * @param \Throwable $error
	 * @return void
	 */
	public function show_failure($error)
	{
		$from_template = $error instanceof \Twig\Error\Error;
		$source = $from_template ? $error->getSourceContext() : null;
		$failure = array(
			'name'	=> $source !== null ? $source->getName() : '',
			'line'	=> $source !== null ? $error->getTemplateLine() : 0,
			'text'	=> phpbb_filter_root_path(preg_replace('#\s*\(looked into: .*?\)#s', '', $from_template ? $error->getRawMessage() : $error->getMessage())),
		);

		$this->template->assign_vars(array(
			'BRYXFR_THEME_FAILURE'		=> utf8_htmlspecialchars(json_encode($failure)),
			'BRYXFR_THEME_FAILURE_TEXT'	=> utf8_htmlspecialchars($this->language->lang(
				$source !== null ? 'BRYXFR_THEME_PREVIEW_FAILED_AT' : 'BRYXFR_THEME_PREVIEW_FAILED',
				$failure['text'],
				$failure['name'],
				$failure['line']
			)),
		));
		$this->template->set_filenames(array('bryxfr_theme_failure' => '@bryxfr_theme/theme_failure.html'));
		$this->template->display('bryxfr_theme_failure');
	}

	/**
	 * Theme whose drafts the page shows: asked by the address, to an administrator of the themes
	 * logged in to the ACP. Nobody else ever sees a draft.
	 *
	 * @return array|null
	 */
	protected function preview()
	{
		$theme_id = $this->request->variable(self::PREVIEW, 0, false, \phpbb\request\request_interface::GET);

		if ($theme_id < 1 || empty($this->user->data['is_registered']) || !empty($this->user->data['is_bot'])
			|| empty($this->user->data['session_admin']) || !$this->auth->acl_get('a_bryxfr_theme'))
		{
			return null;
		}

		return $this->store->theme($theme_id);
	}

	/**
	 * Whether the style of the user is prosilver or based on it.
	 *
	 * @return bool
	 */
	protected function is_prosilver()
	{
		$style = $this->user->style;
		if (empty($style['style_path']))
		{
			return false;
		}

		return $style['style_path'] === 'prosilver' || in_array('prosilver', explode('/', (string) $style['style_parent_tree']), true);
	}
}
