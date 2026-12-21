<?php
/**
 *
 * Night Mode. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\nightmode\event;

use bryxfr\nightmode\controller\main;
use bryxfr\nightmode\preference;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Dark stylesheet of the board and the ACP, switch of the header, UCP preference and board default.
 *
 * The dark stylesheet is a link whose media query decides when it applies: always (dark), never (light) or when the
 * device prefers a dark appearance (auto). The page is drawn with the right colours from the first paint, without
 * script, and printing always uses the light colours.
 */
class listener implements EventSubscriberInterface
{
	/** Media query of the dark stylesheet for each appearance. */
	public const MEDIA = array(
		preference::LIGHT	=> 'not all',
		preference::DARK	=> 'screen',
		preference::AUTO	=> 'screen and (prefers-color-scheme: dark)',
	);

	/** @var preference */
	protected $preference;

	/** @var \phpbb\config\config */
	protected $config;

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

	/** @var \phpbb\path_helper */
	protected $path_helper;

	/**
	 * Constructor
	 *
	 * @param preference						$preference
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\path_helper				$path_helper
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 */
	public function __construct(preference $preference, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\language\language $language, \phpbb\path_helper $path_helper, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->preference = $preference;
		$this->config = $config;
		$this->helper = $helper;
		$this->language = $language;
		$this->path_helper = $path_helper;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.page_header'						=> 'assign_board',
			'core.adm_page_header'					=> 'assign_acp',
			'core.acp_board_config_edit_add'		=> 'add_acp_settings',
			'core.ucp_prefs_personal_data'			=> 'ucp_preference',
			'core.ucp_prefs_personal_update_data'	=> 'ucp_save_preference',
		);
	}

	/**
	 * Board pages: dark stylesheet and switch of the header.
	 *
	 * @return void
	 */
	public function assign_board()
	{
		$this->language->add_lang('common', 'bryxfr/nightmode');

		$this->assign_stylesheet('styles/prosilver/theme/nightmode.css');

		if (!$this->preference->can_choose())
		{
			return;
		}

		$mode = $this->preference->current();
		$redirect = $this->user->page['page'];
		$links = array();

		foreach (preference::NAMES as $name)
		{
			$links['U_BRYXFR_NIGHTMODE_' . strtoupper($name)] = $this->helper->route('bryxfr_nightmode_theme', array(
				'mode'		=> $name,
				'hash'		=> generate_link_hash(main::LINK_HASH),
				'redirect'	=> $redirect,
			));
		}

		$this->template->assign_vars(array_merge($links, array(
			'S_BRYXFR_NIGHTMODE_SWITCH'	=> true,
			'BRYXFR_NIGHTMODE_MODE'		=> preference::NAMES[$mode],
		)));
	}

	/**
	 * ACP pages: dark stylesheet of the ACP, following the appearance chosen on the board.
	 *
	 * @return void
	 */
	public function assign_acp()
	{
		$this->assign_stylesheet('adm/style/nightmode_acp.css');
	}

	/**
	 * Dark stylesheet link and its media query, and the script of the switch and of the colours written in pages.
	 *
	 * @param string $path Path of the stylesheet in the extension
	 * @return void
	 */
	protected function assign_stylesheet($path)
	{
		$root = $this->path_helper->get_web_root_path() . 'ext/bryxfr/nightmode/';
		$version = '?assets_version=' . (int) $this->config['assets_version'];

		$this->template->assign_vars(array(
			'U_BRYXFR_NIGHTMODE_CSS'	=> $root . $path . $version,
			'U_BRYXFR_NIGHTMODE_JS'		=> $root . 'styles/prosilver/template/nightmode.js' . $version,
			'BRYXFR_NIGHTMODE_MEDIA'	=> self::MEDIA[$this->preference->current()],
		));
	}

	/**
	 * ACP › Board configuration › Board settings: default appearance.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] !== 'settings')
		{
			return;
		}

		$this->language->add_lang('common', 'bryxfr/nightmode');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], array(
			'legend_bryxfr_nightmode'	=> 'ACP_BRYXFR_NIGHTMODE',
			'bryxfr_nightmode_default'	=> array('lang' => 'ACP_BRYXFR_NIGHTMODE_DEFAULT', 'validate' => 'int:1:3', 'type' => 'select', 'function' => array($this, 'mode_options'), 'explain' => true),
		), array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Options of an appearance selection.
	 *
	 * @param int $value Selected appearance
	 * @return string
	 */
	public function mode_options($value)
	{
		$options = '';

		foreach (preference::NAMES as $mode => $name)
		{
			$selected = ($mode === (int) $value) ? ' selected="selected"' : '';
			$options .= '<option value="' . $mode . '"' . $selected . '>' . $this->language->lang('BRYXFR_NIGHTMODE_' . strtoupper($name)) . '</option>';
		}

		return $options;
	}

	/**
	 * UCP › Board preferences › Edit global settings: appearance of the member.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function ucp_preference($event)
	{
		$this->language->add_lang('common', 'bryxfr/nightmode');

		$data = $event['data'];
		$data['bryxfr_nightmode'] = $this->request->variable('bryxfr_nightmode', $this->preference->current());
		$event['data'] = $data;

		$this->template->assign_vars(array(
			'S_BRYXFR_NIGHTMODE_OPTIONS'	=> $this->mode_options($data['bryxfr_nightmode']),
		));
	}

	/**
	 * Saves the appearance chosen in the UCP.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function ucp_save_preference($event)
	{
		$mode = (int) $event['data']['bryxfr_nightmode'];

		if (isset(preference::NAMES[$mode]))
		{
			$sql_ary = $event['sql_ary'];
			$sql_ary['user_bryxfr_nightmode'] = $mode;
			$event['sql_ary'] = $sql_ary;
		}
	}
}
