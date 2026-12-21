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

use bryxfr\theme\compiler;
use bryxfr\theme\files;
use bryxfr\theme\overrides;
use bryxfr\theme\themes;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds the theme in use, or the draft an administrator previews, to the pages of prosilver and its child styles.
 */
class listener implements EventSubscriberInterface
{
	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var compiler */
	protected $compiler;

	/** @var files */
	protected $files;

	/** @var overrides */
	protected $overrides;

	/** @var themes */
	protected $themes;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth			$auth
	 * @param \phpbb\config\config		$config
	 * @param \phpbb\language\language	$language
	 * @param \phpbb\template\template	$template
	 * @param \phpbb\user				$user
	 * @param compiler					$compiler
	 * @param files						$files
	 * @param overrides					$overrides
	 * @param themes					$themes
	 * @param string					$root_path
	 * @param string					$php_ext
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\language\language $language, \phpbb\template\template $template, \phpbb\user $user, compiler $compiler, files $files, overrides $overrides, themes $themes, $root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->language = $language;
		$this->template = $template;
		$this->user = $user;
		$this->compiler = $compiler;
		$this->files = $files;
		$this->overrides = $overrides;
		$this->themes = $themes;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Assign functions defined in this class to event listeners in the core
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.permissions'			=> 'add_permission',
			'core.page_header_after'	=> 'add_theme',
		);
	}

	/**
	 * Permission to edit the themes.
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
	 * Style sheet, script, icon and templates of the theme in use; for an administrator who previews a draft,
	 * the draft compiled on the fly and a banner.
	 *
	 * @return void
	 */
	public function add_theme()
	{
		if (!$this->is_prosilver())
		{
			return;
		}

		$preview = $this->preview();
		if ($preview !== null)
		{
			$settings = $preview['draft'] !== null ? $preview['draft'] : $preview['settings'];
			$this->language->add_lang('common', 'bryxfr/theme');
			$this->use_templates($this->compiler->templates($settings));

			$this->template->assign_vars(array(
				'S_BRYXFR_THEME_PREVIEW'	=> true,
				'BRYXFR_THEME_PREVIEW_NAME'	=> $preview['name'],
				'BRYXFR_THEME_INLINE_CSS'	=> compiler::inline($this->compiler->css($settings)),
				'BRYXFR_THEME_INLINE_JS'	=> compiler::inline(trim($this->compiler->js($settings))),
				'U_BRYXFR_THEME_ICON'		=> isset($settings['images']['icon']) ? $this->files->url($settings['images']['icon']['file']) : '',
				'U_BRYXFR_THEME_EDIT'		=> append_sid($this->root_path . 'adm/index.' . $this->php_ext, 'i=-bryxfr-theme-acp-main_module&amp;mode=manage&amp;action=edit&amp;theme_id=' . $preview['id'], true, $this->user->session_id),
			));

			return;
		}

		$this->use_templates((string) $this->config['bryxfr_theme_templates']);

		$this->template->assign_vars(array(
			'U_BRYXFR_THEME_CSS'	=> $this->config['bryxfr_theme_css'] ? $this->files->url($this->config['bryxfr_theme_css']) : '',
			'U_BRYXFR_THEME_JS'		=> $this->config['bryxfr_theme_js'] ? $this->files->url($this->config['bryxfr_theme_js']) : '',
			'U_BRYXFR_THEME_ICON'	=> $this->config['bryxfr_theme_icon'] ? $this->files->url($this->config['bryxfr_theme_icon']) : '',
		));
	}

	/**
	 * Templates of a theme, found before those of the style.
	 *
	 * @param string $folder Folder of templates, empty for none
	 * @return void
	 */
	protected function use_templates($folder)
	{
		$path = $folder !== '' ? $this->files->templates_path($folder) : null;

		if ($path !== null)
		{
			$this->overrides->prepend($path);
		}
	}

	/**
	 * The theme whose draft the current user previews, if the user may still edit themes.
	 *
	 * @return array|null
	 */
	protected function preview()
	{
		if (empty($this->user->data['is_registered']) || !empty($this->user->data['is_bot']) || !$this->auth->acl_get('a_bryxfr_theme'))
		{
			return null;
		}

		return $this->themes->previewed_by((int) $this->user->data['user_id']);
	}

	/**
	 * Whether the style of the page is prosilver or one of its child styles, whose markup the themes rely on.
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
