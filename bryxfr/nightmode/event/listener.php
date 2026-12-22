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

use bryxfr\nightmode\controller\save;
use bryxfr\nightmode\palette;
use bryxfr\nightmode\preference;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Night style sheet of the board and of the ACP, switch between day and night, preference of the members, and night
 * colours of the themes of Theme Editor.
 *
 * The night style sheet is a link whose media query tells the browser whether it may be needed at once, so that the
 * page never waits for it in day mode. Its rules only apply under the class that the script of the page sets on the
 * html element before the first paint. It is for screens only: paper stays light.
 */
class listener implements EventSubscriberInterface
{
	/** Media query of the night style sheet for each appearance. */
	const MEDIA = array(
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

	/** @var \phpbb\path_helper */
	protected $path_helper;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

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
	 * Events listened to
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			// After Theme Editor, which tells there that the page is a preview
			'core.page_header_after'				=> array('add_to_board', -10),
			'core.adm_page_header'					=> 'add_to_acp',
			'core.ucp_prefs_personal_data'			=> 'show_preference',
			'core.ucp_prefs_personal_update_data'	=> 'save_preference',
			'bryxfr.theme.settings_css'				=> 'add_theme_colours',
		);
	}

	/**
	 * Pages of the board: night style sheet and switch.
	 *
	 * @return void
	 */
	public function add_to_board()
	{
		$this->language->add_lang('common', 'bryxfr/nightmode');

		// The preview of Theme Editor shows the day colours being chosen; its switch keeps nothing
		if ($this->template->retrieve_var('S_BRYXFR_THEME_PREVIEW'))
		{
			$this->assign('styles/prosilver/theme/nightmode.css', preference::LIGHT, array());
			return;
		}

		$this->preference->adopt();

		$settings = array('cookie' => $this->preference->cookie());

		if ($this->preference->is_member())
		{
			$settings['save'] = $this->helper->route('bryxfr_nightmode_save', array(), false);
			$settings['hash'] = generate_link_hash(save::LINK_HASH);
			$settings['member'] = $this->preference->member_choice() !== preference::NONE;
		}

		$this->assign('styles/prosilver/theme/nightmode.css', $this->preference->current(), $settings);
	}

	/**
	 * Pages of the ACP: they follow the appearance chosen on the board, without a switch.
	 *
	 * @return void
	 */
	public function add_to_acp()
	{
		$this->assign('adm/style/nightmode_acp.css', $this->preference->current(), array('cookie' => $this->preference->cookie()));
	}

	/**
	 * Night style sheet and settings of the script.
	 *
	 * @param string	$stylesheet	Path in the extension
	 * @param int		$mode		Appearance of the page
	 * @param array		$settings	Settings of the script
	 * @return void
	 */
	protected function assign($stylesheet, $mode, array $settings)
	{
		$folder = $this->path_helper->get_web_root_path() . 'ext/bryxfr/nightmode/';
		$version = '?assets_version=' . (int) $this->config['assets_version'];
		$settings['mode'] = preference::NAMES[$mode];

		$this->template->assign_vars(array(
			'BRYXFR_NIGHTMODE'			=> json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
			'BRYXFR_NIGHTMODE_MEDIA'	=> self::MEDIA[$mode],
			'U_BRYXFR_NIGHTMODE_CSS'	=> $folder . $stylesheet . $version,
			'U_BRYXFR_NIGHTMODE_JS'		=> $folder . 'styles/prosilver/template/nightmode.js' . $version,
		));
	}

	/**
	 * UCP › Board preferences › Edit global settings: appearance of the member.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function show_preference($event)
	{
		$this->language->add_lang('common', 'bryxfr/nightmode');

		$data = $event['data'];
		$data['bryxfr_nightmode'] = $this->request->variable('bryxfr_nightmode', $this->preference->current());
		$event['data'] = $data;

		$this->template->assign_var('S_BRYXFR_NIGHTMODE_OPTIONS', preference::options($this->language, $data['bryxfr_nightmode']));
	}

	/**
	 * Saves the appearance chosen in the UCP.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function save_preference($event)
	{
		$mode = (int) $event['data']['bryxfr_nightmode'];

		if (isset(preference::NAMES[$mode]))
		{
			$sql_ary = $event['sql_ary'];
			$sql_ary['user_bryxfr_nightmode'] = $mode;
			$event['sql_ary'] = $sql_ary;

			// The page that confirms the change already follows it
			$this->user->data['user_bryxfr_nightmode'] = $mode;
		}
	}

	/**
	 * Night version of the colours of a theme, added to its style sheet when Theme Editor writes it. The rules of the
	 * theme use its custom properties: new values are enough.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_theme_colours($event)
	{
		$settings = $event['settings'];
		$contrasts = \bryxfr\theme\catalogue::contrasts();
		$colours = array();

		foreach (\bryxfr\theme\catalogue::colours() as $name => $field)
		{
			$colours[$name] = array(isset($settings[$name]) ? $settings[$name] : $field[1], $field[3]);
		}

		// A colour left to prosilver only changes when the theme sets its background
		$night = array_filter(palette::colours($colours, $contrasts), function ($name) use ($settings, $contrasts)
		{
			return isset($settings[$name]) || (isset($contrasts[$name]) && isset($settings[$contrasts[$name]]));
		}, ARRAY_FILTER_USE_KEY);

		if ($night)
		{
			$css = ":root.bryxfr-night {\n";

			foreach ($night as $name => $colour)
			{
				$css .= "\t--bryxfr-theme-" . str_replace('_', '-', $name) . ': ' . $colour . ";\n";
			}

			$event['css'] .= $css . "}\n";
		}
	}
}
