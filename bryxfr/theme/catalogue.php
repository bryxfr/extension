<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme;

/**
 * What the appearance of a theme can change: colours, font, sizes, shapes and design presets, with
 * the colour arithmetic of the automatic colours and of the contrast check.
 *
 * Two colours lead the others: as long as a colour is not chosen by hand, it follows the main colour or
 * the accent colour, as recipes() says. A theme without any of the two keeps the colours of prosilver.
 */
class catalogue
{
	/** @var float Smallest contrast ratio of a text on its background (WCAG AA) */
	const CONTRAST_MIN = 4.5;

	/** @var int Colours set by a theme from which it has a complete set of its own, made before the automatic colours */
	const COMPLETE_SET = 20;

	/**
	 * Colours that lead the others, with their prosilver value.
	 *
	 * @return array
	 */
	public static function sources()
	{
		return array(
			'main'		=> '#12a3eb',
			'accent'	=> '#105289',
		);
	}

	/**
	 * Colours: section, prosilver value, selectors and CSS property. The backgrounds marked "flat"
	 * lose the gradient of prosilver, so that the chosen colour shows.
	 *
	 * @return array
	 */
	public static function colours()
	{
		return array(
			'page'			=> array('page', '#f5f7fa', 'html, body', 'background-color'),
			'wrap'			=> array('page', '#ffffff', '.wrap', 'background-color'),
			'text'			=> array('page', '#536482', 'html, body', 'color'),
			'link'			=> array('page', '#105289', 'a, a.forumtitle, a.topictitle, .postlink, .postlink:visited', 'color'),
			'link_hover'	=> array('page', '#d31141', 'a:hover, a.forumtitle:hover, a.topictitle:hover, .postlink:hover', 'color'),

			'header'		=> array('header', '#12a3eb', '.headerbar', 'background-color', 'flat'),
			'header_text'	=> array('header', '#ffffff', '.headerbar, .site-description h1, .site-description p', 'color'),
			'navbar'		=> array('header', '#cadceb', '.navbar', 'background-color'),

			'category'		=> array('lists', '#0076b1', '.forabg, .forumbg', 'background-color', 'flat'),
			'category_text'	=> array('lists', '#ffffff', 'li.header dt, li.header dd, li.header a, li.header a:hover', 'color'),
			'row'			=> array('lists', '#eef5f9', 'ul.forums, ul.topics', 'background-color', 'flat'),
			'row_hover'		=> array('lists', '#f6f4d0', 'li.row:hover', 'background-color'),
			'row_border'	=> array('lists', '#ffffff', 'li.row', 'border-top-color'),

			'post_one'		=> array('posts', '#ecf3f7', '.bg1', 'background-color'),
			'post_two'		=> array('posts', '#e1ebf2', '.bg2', 'background-color'),
			'post_text'		=> array('posts', '#333333', '.content', 'color'),
			'quote'			=> array('posts', '#ebeadd', 'blockquote', 'background-color'),
			'quote_border'	=> array('posts', '#dbdbce', 'blockquote', 'border-color'),
			'code'			=> array('posts', '#ffffff', '.codebox', 'background-color'),

			'panel'			=> array('forms', '#ecf1f3', '.panel', 'background-color'),
			'panel_text'	=> array('forms', '#28313f', '.panel', 'color'),
			'input'			=> array('forms', '#ffffff', '.inputbox, select', 'background-color'),
			'input_text'	=> array('forms', '#333333', '.inputbox, .message-box textarea, select', 'color'),
			'button'		=> array('forms', '#e9e9e9', '.button', 'background-color', 'flat'),
			'button_text'	=> array('forms', '#d31141', '.button', 'color'),
		);
	}

	/**
	 * Rules added when a colour is set, for the parts of prosilver that have a colour of their own: control
	 * panels, tables, forms, menus, pagination, headings and lines. A colour of the theme is written as %key%,
	 * or as %key:#rrggbb% where prosilver shows another colour than the default one of the key.
	 *
	 * The texts keep the pairs of contrasts(), and the lines are a neutral shade, right on any background.
	 *
	 * @return array Key of the colour => list of CSS rules
	 */
	public static function rules()
	{
		$defaults = array_column(self::colours(), 1);
		$defaults = array_combine(array_keys(self::colours()), $defaults);

		return array_map(function ($rules) use ($defaults)
		{
			return preg_replace_callback('/%([a-z_]+)(?::(#[0-9a-f]{6}))?%/', function ($match) use ($defaults)
			{
				return 'var(' . self::variable($match[1]) . ', ' . (isset($match[2]) ? $match[2] : $defaults[$match[1]]) . ')';
			}, $rules);
		}, self::rule_templates());
	}

	/**
	 * Custom property of a colour.
	 *
	 * @param string $key
	 * @return string
	 */
	public static function variable($key)
	{
		return '--bryxfr-theme-' . str_replace('_', '-', $key);
	}

	/**
	 * Rules of rules(), before their colours are written.
	 *
	 * @return array
	 */
	protected static function rule_templates()
	{
		// Texts to which prosilver gives a dark grey or black of their own, whatever they are on
		$inherit = 'label, dd label, fieldset dl:hover dt label, dl.mini dt, dl.details dt, dl.details dd, dl.faq dt, .copyright,'
			. ' li.row strong, .postprofile strong, fieldset.polls dl, fieldset.polls dl.voted, .attachbox p, .attachbox p.stats, dl.file dd, dl.thumbnail dd,'
			. ' .notification_list p.notification-time, .pagination li.ellipsis span, .icon.icon-black, a:hover .icon.icon-black { color: inherit; }';

		return array(
			'wrap'			=> array(
				'.dropdown .dropdown-contents, .dropdown-extended a.mark_read, .phpbb_alert, .alert_close .icon:before { background-color: %wrap%; }',
				'.dropdown .pointer-inner { border-color: %wrap% transparent; }',
				'ul.navlinks { border-top-color: %wrap%; }',
				'.postprofile, .pm .postprofile { border-color: %wrap%; }',
				'.wrap { border-color: rgba(127, 127, 127, 0.2); }',
				'hr { border-color: transparent; border-top-color: rgba(127, 127, 127, 0.4); }',
				'h3, .content h2, .panel h2, .panel-container h3, .panel-container hr, .cp-menu hr, .panel-container .panel li.row, .signature, .notice,'
					. ' .codebox, .codebox p, .attachbox, .attachbox dd, .phpbb_alert, .caret, .contact-icons a, .cp-main .pm-message, ul.cplist, table.table1 tbody tr, fieldset.polls dl,'
					. ' .dropdown .dropdown-contents, .dropdown li, .dropdown li li, .dropdown li.separator, .jumpbox .dropdown li,'
					. ' .dropdown-extended ul li, .dropdown-extended .header, .dropdown-extended .footer { border-color: rgba(127, 127, 127, 0.4); }',
			),
			'text'			=> array(
				$inherit,
				'h2, ul.topiclist li, table.table1 td, .dropdown-extended .header, .dropdown-extended .footer, .icon.icon-bluegray, a:hover .icon.icon-bluegray { color: %text%; }',
			),
			'link'			=> array(
				'h3, .content h2, .panel h2, .sep, .icon.icon-blue, a:hover .icon.icon-blue, .post h3 a.first-unread, .post:target h3 a { color: %link%; }',
				'.postlink { border-bottom-color: currentColor; }',
				'.inputbox:hover, .inputbox:focus, .button:hover, .button:focus, a.button1:hover, input.button1:hover, input.button1:focus, a.button2:hover, input.button2:hover, input.button2:focus,'
					. ' input.button3:hover, input.button3:focus, .responsive-tab .responsive-tab-link:before { border-color: %link%; }',
				'.pagination li a:hover, .pagination li a:hover .icon, .pagination .dropdown-visible a.dropdown-trigger, .nojs .pagination .dropdown-container:hover a.dropdown-trigger'
					. ' { border-color: %link%; background: %link%; color: %wrap%; }',
			),
			'link_hover'	=> array(
				'.postlink:hover { background-color: transparent; }',
				'.arrow-left:hover, .arrow-right:hover { color: %link_hover%; }',
				'.responsive-tab .responsive-tab-link:hover:before { border-color: %link_hover%; }',
			),
			'header'		=> array(
				'.search-header { box-shadow: 0 0 10px rgba(0, 0, 0, 0.25); }',
			),
			'header_text'	=> array(
				'.skiplink a { color: %header_text%; }',
			),
			'navbar'		=> array(
				'.tabs .tab > a, .minitabs .tab > a, #navigation a { background: %navbar%; color: %link:#333333%; }',
				'.tabs .tab > a:hover, .minitabs .tab > a:hover, #navigation a:hover { background: %row%; color: %link_hover%; }',
				'.tabs .activetab > a, .tabs .activetab > a:hover, .minitabs .activetab > a, .minitabs .activetab > a:hover, #navigation .active-subsection a'
					. ' { border-color: %navbar%; background: %panel:#f9f9f9%; box-shadow: none; color: %panel_text:#333333%; }',
				'.bg3, .dropdown-extended .header { background-color: %navbar%; background-image: none; text-shadow: none; }',
				'.dropdown-extended .pointer-inner { border-color: %navbar% transparent; }',
			),
			'category'		=> array(
				'li.row { border-bottom-color: %category%; }',
				'.jumpbox-cat-link, .jumpbox-cat-link:hover, .pagination li.active span, .pollbar1, .pollbar2, .pollbar3, .pollbar4, .pollbar5 { border-color: %category%; background: %category%; color: %category_text%; }',
				'fieldset.polls dd div { color: %category_text%; }',
			),
			'category_text'	=> array(
				'table.table1 thead th, th a, th a:hover, .forabg .header a, .forabg .header a:hover, .forumbg .header a, .forumbg .header a:hover { color: %category_text%; }',
			),
			'row'			=> array(
				'.cp-mini, .jumpbox-forum-link, .jumpbox-sub-link { background-color: %row%; }',
				'.jumpbox .dropdown .pointer-inner { border-color: %row% transparent; }',
				'.reported { background-color: rgba(188, 42, 77, 0.1); }',
				'li.reported:hover { background-color: rgba(188, 42, 77, 0.2) !important; }',
			),
			'row_hover'		=> array(
				'table.table1 tbody tr:hover, table.table1 tbody tr.hover, .search-results li:hover, .search-results li.active, .dropdown-extended ul li:hover { background-color: %row_hover%; color: %text%; }',
				'.jumpbox-forum-link:hover, .jumpbox-sub-link:hover, .contact-icons a:hover, .gallery label:hover { background-color: %row_hover%; }',
			),
			'row_border'	=> array(
				'ul.topiclist dd { border-left-color: %row_border%; }',
				'.rtl ul.topiclist dd { border-right-color: %row_border%; }',
				'table.table1 tbody td, .panel-container .panel li.row { border-top-color: %row_border%; }',
			),
			'post_one'		=> array(
				'table.zebra-list tr:nth-child(odd) td, ul.zebra-list li:nth-child(odd), .cp-main .pm, .cp-main .pm-message { background-color: %post_one%; }',
			),
			'post_two'		=> array(
				'table.zebra-list tr:nth-child(even) td, ul.zebra-list li:nth-child(even) { background-color: %post_two%; }',
			),
			'post_text'		=> array(
				$inherit,
				'.postbody, .postprofile, .post:target .content { color: %post_text%; }',
				'p.post-notice { background-color: rgba(188, 42, 77, 0.15); }',
			),
			'quote'			=> array(
				'blockquote blockquote, blockquote blockquote blockquote { background-color: %quote%; }',
			),
			'code'			=> array(
				'.attachbox, .pm-message .attachbox, dl.thumbnail img { background-color: %code%; }',
				'dl.thumbnail dt a:hover { background-color: transparent; }',
			),
			'panel'			=> array(
				'.panel-container .panel { background-color: %panel%; }',
				'.gallery label { border-color: rgba(127, 127, 127, 0.4); background: transparent; }',
			),
			'panel_text'	=> array(
				$inherit,
				'.panel-container .panel li.header dt, .panel-container .panel li.header dd, .panel-container .panel li.header a, .panel-container .panel li.header a:hover,'
					. ' .panel-container table.table1 thead th, .panel-container table.table1 thead th a { color: %panel_text%; }',
				'.panel-container table.table1 thead th { border-bottom-color: currentColor; }',
			),
			'input'			=> array(
				'fieldset.quick-login input.inputbox, input[type=number] { background-color: %input%; }',
				'.inputbox, .search-box .inputbox, input[type=number], select { border-color: rgba(127, 127, 127, 0.6); }',
			),
			'input_text'	=> array(
				'input[type=number], .inputbox::placeholder { color: %input_text%; }',
			),
			'button'		=> array(
				'a.button1, input.button1, a.button2, input.button2, input.button3, .pagination li a { border-color: rgba(127, 127, 127, 0.6); background: %button%; }',
				'.button { border-color: rgba(127, 127, 127, 0.6); box-shadow: none; }',
				'.button:hover, .button:focus, a.button1:hover, input.button1:hover, a.button2:hover, input.button2:hover, input.button3:hover { background: %button%; text-shadow: none; }',
			),
			'button_text'	=> array(
				'.button .icon, .button-secondary, .button:hover .icon, .button:focus .icon, .button-secondary:hover, .button-secondary:focus, .pagination li a,'
					. ' a.button1, input.button1, a.button2, input.button2, input.button3, a.button1:hover, input.button1:hover, a.button2:hover, input.button2:hover, input.button3:hover,'
					. ' input.button1:focus, input.button2:focus, input.button3:focus { color: %button_text%; }',
			),
		);
	}

	/**
	 * Text colours and the background they must stay readable on.
	 *
	 * @return array
	 */
	public static function contrasts()
	{
		return array(
			'text'			=> 'wrap',
			'link'			=> 'wrap',
			'header_text'	=> 'header',
			'category_text'	=> 'category',
			'post_text'		=> 'post_one',
			'panel_text'	=> 'panel',
			'input_text'	=> 'input',
			'button_text'	=> 'button',
		);
	}

	/**
	 * Fonts: the key is stored, the stack is written in the style sheet.
	 *
	 * @return array
	 */
	public static function fonts()
	{
		return array(
			'system'	=> 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
			'arial'		=> 'Arial, Helvetica, sans-serif',
			'verdana'	=> 'Verdana, Geneva, sans-serif',
			'tahoma'	=> 'Tahoma, Verdana, sans-serif',
			'trebuchet'	=> '"Trebuchet MS", Arial, sans-serif',
			'georgia'	=> 'Georgia, "Times New Roman", serif',
			'palatino'	=> '"Palatino Linotype", Palatino, Georgia, serif',
		);
	}

	/**
	 * Every text to which prosilver gives a font, except the code and the icons.
	 *
	 * @return string
	 */
	public static function font_selectors()
	{
		return 'body, h1, h2, h3, h4, button, fieldset, input, select, select optgroup option, textarea, .message-box textarea,'
			. ' .content, .content p, .postbody, .postbody h3, p.author, .notice, dl.faq, dl.file, dl.file dt, dl.thumbnail dd, .attachbox dt, fieldset.polls, fieldset.polls dd div,'
			. ' a.forumtitle, a.topictitle, ul.topiclist dt, ul.topiclist dd, li.header dt, li.header dd, .dropdown-extended .header, .notification_list p.notifications_title,'
			. ' .button, .pagination li.active span, a.button1, input.button1, a.button2, input.button2, input.button3';
	}

	/**
	 * Sizes and shapes: section, smallest and largest value, value of prosilver, unit and rule. Not set: prosilver.
	 *
	 * @return array
	 */
	public static function measures()
	{
		return array(
			'text_size'		=> array('page', 10, 24, 10, 'px', '.navbar, .forabg, .forumbg, .panel, .postprofile { font-size: %1$dpx; }'),
			'radius'		=> array('page', 0, 16, 7, 'px', '.wrap, .headerbar, .navbar, .forabg, .forumbg, .panel, .post, .cp-mini, .cp-main .forabg, .cp-main .forumbg, .cp-main .post, .cp-main .panel { border-radius: %1$dpx; }'),
			'board_width'	=> array('page', 900, 1800, 1152, 'px', '.wrap { max-width: %1$dpx; }'),

			'title_size'	=> array('header', 16, 48, 20, 'px', '.site-description h1 { font-size: %1$dpx; }'),
			'header_space'	=> array('header', 0, 60, 5, 'px', '.headerbar { padding-top: %1$dpx; padding-bottom: %1$dpx; }'),

			'row_space'		=> array('lists', 0, 24, 2, 'px', 'ul.topiclist li.row dl { margin-top: %1$dpx; margin-bottom: %1$dpx; }'),

			'post_size'		=> array('posts', 10, 32, 13, 'px', '.postbody .content { font-size: %1$dpx; }'),
			'avatar_radius'	=> array('posts', 0, 50, 0, '%', '.avatar img, .header-avatar img, .profile-avatar img, .notification_list img { border-radius: %1$d%%; }'),

			'button_radius'	=> array('forms', 0, 16, 4, 'px', '.button, .inputbox, select, a.button1, input.button1, a.button2, input.button2, input.button3, .pagination li a, .pagination li.active span { border-radius: %1$dpx; }'
				. "\n" . '.search-box .inputbox, .rtl .button-search-end { border-radius: %1$dpx 0 0 %1$dpx; }'
				. "\n" . '.button-search-end, .rtl .search-box .inputbox { border-radius: 0 %1$dpx %1$dpx 0; }'
				. "\n" . '.button-search { border-radius: 0; }'),
		);
	}

	/**
	 * Parts of the board that open their settings when they are clicked in the workshop: selector => colours,
	 * sizes and images of the part, the main one first. An element is only the first part that it matches, so
	 * the most precise ones come before the others.
	 *
	 * The icons of the forums and topics are not here: builder::image_rules() gives their selectors.
	 *
	 * @return array
	 */
	public static function parts()
	{
		return array(
			'.site_logo, .logo'		=> array(builder::LOGO),
			'.site-description h1, .site-description p'	=> array('header_text', 'title_size'),
			'.headerbar'			=> array('header', 'header_space'),

			'.button, a.button1, input.button1, a.button2, input.button2, input.button3, .pagination a, .pagination li.active span'
				=> array('button', 'button_text', 'button_radius'),
			'.inputbox, select, textarea, input[type=number]'	=> array('input', 'input_text', 'button_radius'),

			'.navbar, .tabs .tab a, .minitabs .tab a, #navigation a'	=> array('navbar'),

			'li.header a, li.header dt, li.header dd, .forumbg th, .forumbg th a, .forabg th, .forabg th a'	=> array('category_text', 'category'),
			'li.header, .forabg, .forumbg'	=> array('category', 'category_text'),
			'li.row, table.table1 tbody tr'	=> array('row', 'row_space', 'row_hover', 'row_border'),

			'blockquote'			=> array('quote', 'quote_border'),
			'.codebox'				=> array('code'),
			'.avatar img, .avatar, .notification_list img'	=> array('images/no_avatar.gif', 'avatar_radius'),
			'.contact-icon'			=> array('images/icons_contact.png'),
			'.postbody .content'	=> array('post_text', 'post_size'),
			'.post.bg2'				=> array('post_two', 'post_one'),
			'.post'					=> array('post_one', 'post_two'),

			'.panel'				=> array('panel', 'panel_text'),

			'a:not(.row-item-link):not(.username-coloured)'	=> array('link', 'link_hover'),
			'.wrap'					=> array('wrap', 'text', 'radius', 'board_width'),
			'html'					=> array('page', builder::BACKGROUND),
		);
	}

	/**
	 * Every setting of the appearance of a theme.
	 *
	 * @return array
	 */
	public static function keys()
	{
		return array_merge(array_keys(self::sources()), array_keys(self::colours()), array('font'), array_keys(self::measures()));
	}

	/**
	 * How each automatic colour is made, in an order where each one only uses those before it:
	 *
	 *  from		the main or accent colour, another colour or a fixed one
	 *  with, weight	what it is mixed with, and the share of it
	 *  carries_text	a background darkened, if needed, until a text reads on it
	 *  reads_on	backgrounds on which it must be readable; without "from", white or dark grey
	 *
	 * The light backgrounds are mixed with the background of the content: when that one is chosen dark, they
	 * all become dark, and the texts light.
	 *
	 * The same recipes make the live preview (adm/style/acp_theme_workshop.js).
	 *
	 * @return array
	 */
	public static function recipes()
	{
		$surfaces = array('wrap', 'page', 'row', 'post_one', 'post_two', 'panel');

		return array(
			'wrap'			=> array('from' => '#ffffff'),
			'page'			=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.94),
			'navbar'		=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.82),
			'row'			=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.92),
			'row_hover'		=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.84),
			'row_border'	=> array('from' => 'wrap'),
			'post_one'		=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.96),
			'post_two'		=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.91),
			'quote'			=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.88),
			'quote_border'	=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.65),
			'code'			=> array('from' => 'wrap'),
			'panel'			=> array('from' => 'main', 'with' => 'wrap', 'weight' => 0.92),
			'input'			=> array('from' => 'wrap'),
			'button'		=> array('from' => '#808080', 'with' => 'wrap', 'weight' => 0.827),

			'header'		=> array('from' => 'main', 'carries_text' => true),
			'header_text'	=> array('reads_on' => array('header')),
			'category'		=> array('from' => 'accent', 'carries_text' => true),
			'category_text'	=> array('reads_on' => array('category')),

			'text'			=> array('from' => 'accent', 'with' => '#374151', 'weight' => 0.5, 'reads_on' => $surfaces),
			'link'			=> array('from' => 'accent', 'reads_on' => $surfaces),
			'link_hover'	=> array('from' => 'link', 'with' => '#000000', 'weight' => 0.3, 'reads_on' => $surfaces),
			'post_text'		=> array('from' => '#333333', 'reads_on' => array('post_one', 'post_two', 'quote', 'code')),
			'panel_text'	=> array('from' => '#28313f', 'reads_on' => array('panel')),
			'input_text'	=> array('from' => '#333333', 'reads_on' => array('input')),
			'button_text'	=> array('from' => 'accent', 'reads_on' => array('button')),
		);
	}

	/**
	 * Whether the colours of a theme follow a main colour or an accent colour.
	 *
	 * @param array $settings
	 * @return bool
	 */
	public static function is_linked(array $settings)
	{
		return isset($settings['main']) || isset($settings['accent']);
	}

	/**
	 * Settings of a theme with its automatic colours. Those of prosilver stay unset.
	 *
	 * @param array $settings
	 * @return array
	 */
	public static function complete(array $settings)
	{
		if (!self::is_linked($settings))
		{
			return $settings;
		}

		$settings = self::with_sources($settings);

		foreach (self::recipes() as $key => $recipe)
		{
			if (!isset($settings[$key]))
			{
				$settings[$key] = self::cook($recipe, $settings);
			}
		}

		return $settings;
	}

	/**
	 * Every colour, size and shape as the board shows it: those of the theme, then those of prosilver.
	 *
	 * @param array $settings
	 * @return array
	 */
	public static function shown(array $settings)
	{
		$default = function ($field)
		{
			return $field[1];
		};
		$measure = function ($field)
		{
			return $field[3];
		};

		return self::complete($settings) + array_map($default, self::colours()) + array_map($measure, self::measures());
	}

	/**
	 * The same look with automatic colours, for a theme that has a complete set of colours: its preset is
	 * recognised, or its header and its links lead the others. The colours that differ are chosen by hand.
	 *
	 * @param array $settings
	 * @return array
	 */
	public static function linked(array $settings)
	{
		$own = array_intersect_key($settings, self::colours());

		if (self::is_linked($settings) || count($own) < self::COMPLETE_SET)
		{
			return $settings;
		}

		$own += array_map(function ($field)
		{
			return $field[1];
		}, self::colours());
		$sources = array('main' => $own['header'], 'accent' => $own['link']);
		$best = count($own) / 2;

		foreach (self::presets() as $preset)
		{
			$same = $preset ? count(array_intersect_assoc($own, self::complete($preset))) : 0;

			if ($same > $best)
			{
				$best = $same;
				$sources = $preset;
			}
		}

		$linked = $sources;
		$colours = $sources;

		foreach (self::recipes() as $key => $recipe)
		{
			if (self::cook($recipe, $colours) !== $own[$key])
			{
				$linked[$key] = $own[$key];
			}
			$colours[$key] = $own[$key];
		}

		return $linked + array_diff_key($settings, $own);
	}

	/**
	 * Settings with both leading colours: the accent colour not chosen is a dark shade of the main one.
	 *
	 * @param array $settings
	 * @return array
	 */
	protected static function with_sources(array $settings)
	{
		if (!isset($settings['main']))
		{
			$settings['main'] = self::sources()['main'];
		}

		if (!isset($settings['accent']))
		{
			$settings['accent'] = self::readable_on(self::mix($settings['main'], '#000000', 0.25), array('#ffffff'));
		}

		return $settings;
	}

	/**
	 * Colour made by a recipe.
	 *
	 * @param array $recipe
	 * @param array $colours	Colours already known
	 * @return string
	 */
	protected static function cook(array $recipe, array $colours)
	{
		$value = function ($name) use ($colours)
		{
			return $name[0] === '#' ? $name : $colours[$name];
		};
		$backgrounds = isset($recipe['reads_on']) ? array_map($value, $recipe['reads_on']) : array();

		if (!isset($recipe['from']))
		{
			return self::readable($backgrounds[0]);
		}

		$colour = $value($recipe['from']);

		if (isset($recipe['with']))
		{
			$colour = self::mix($colour, $value($recipe['with']), $recipe['weight']);
		}

		if (!empty($recipe['carries_text']))
		{
			$colour = self::readable_background($colour);
		}

		return $backgrounds ? self::readable_on($colour, $backgrounds) : $colour;
	}

	/**
	 * Design presets: main and accent colours. "prosilver" puts back every colour, the font, the sizes and
	 * the shapes.
	 *
	 * @return array Key => settings
	 */
	public static function presets()
	{
		return array('prosilver' => array()) + array_map(function ($pair)
		{
			return array('main' => $pair[0], 'accent' => $pair[1]);
		}, self::preset_colours());
	}

	/**
	 * Main colour of each design preset, and a dark shade readable on white.
	 *
	 * @return array
	 */
	public static function preset_colours()
	{
		return array(
			'ocean'		=> array('#0369a1', '#075985'),
			'sky'		=> array('#0ea5e9', '#0369a1'),
			'lagoon'	=> array('#0891b2', '#155e75'),
			'turquoise'	=> array('#0d9488', '#115e59'),
			'mint'		=> array('#10b981', '#047857'),
			'forest'	=> array('#276749', '#17452f'),
			'fir'		=> array('#166534', '#14532d'),
			'olive'		=> array('#65a30d', '#3f6212'),
			'sand'		=> array('#ca8a04', '#713f12'),
			'sun'		=> array('#f59e0b', '#92400e'),
			'tangerine'	=> array('#ea580c', '#9a3412'),
			'coral'		=> array('#f43f5e', '#be123c'),
			'raspberry'	=> array('#be123c', '#881337'),
			'burgundy'	=> array('#7f1d1d', '#7f1d1d'),
			'rose'		=> array('#db2777', '#9d174d'),
			'orchid'	=> array('#c026d3', '#86198f'),
			'plum'		=> array('#75458b', '#543164'),
			'lavender'	=> array('#8b5cf6', '#5b21b6'),
			'indigo'	=> array('#4f46e5', '#3730a3'),
			'navy'		=> array('#1e3a8a', '#1e3a8a'),
			'steel'		=> array('#4b6c8a', '#2f4a63'),
			'slate'		=> array('#475569', '#334155'),
			'graphite'	=> array('#3f3f46', '#27272a'),
			'chocolate'	=> array('#92400e', '#78350f'),
		);
	}

	/**
	 * Questions of the assistant: page of the board that shows the answers, and settings of each answer. Shapes,
	 * spaces and sizes include those of prosilver, so that a new theme already has its answers pointed out.
	 *
	 * @return array Question => page and choices
	 */
	public static function questions()
	{
		$moods = array('ocean', 'lagoon', 'forest', 'sun', 'coral', 'raspberry', 'plum', 'slate');

		return array(
			'mood'		=> array(
				'page'		=> 'index',
				'choices'	=> array_intersect_key(self::presets(), array_flip($moods)),
			),
			'shapes'	=> array(
				'page'		=> 'topic',
				'choices'	=> array(
					'square'	=> array('radius' => 0, 'button_radius' => 0, 'avatar_radius' => 0),
					'soft'		=> array('radius' => 7, 'button_radius' => 4, 'avatar_radius' => 0),
					'round'		=> array('radius' => 16, 'button_radius' => 16, 'avatar_radius' => 50),
				),
			),
			'space'		=> array(
				'page'		=> 'index',
				'choices'	=> array(
					'tight'		=> array('row_space' => 0, 'header_space' => 0),
					'normal'	=> array('row_space' => 2, 'header_space' => 5),
					'airy'		=> array('row_space' => 8, 'header_space' => 18),
				),
			),
			'text'		=> array(
				'page'		=> 'topic',
				'choices'	=> array(
					'medium'	=> array('post_size' => 13, 'text_size' => 10),
					'large'		=> array('post_size' => 16, 'text_size' => 12),
					'huge'		=> array('post_size' => 19, 'text_size' => 14),
				),
			),
		);
	}

	/**
	 * Appearance settings kept from a form or from storage: colours, font, sizes and shapes; empty values
	 * (automatic or prosilver) are left out.
	 *
	 * @param array	$input
	 * @param bool	$strict	Throw on a wrong value instead of leaving it out
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	public static function clean_settings(array $input, $strict = false)
	{
		$settings = array();

		foreach (array_keys(self::sources() + self::colours()) as $key)
		{
			$value = isset($input[$key]) ? strtolower(trim((string) $input[$key])) : '';
			if ($value === '')
			{
				continue;
			}

			if (!self::is_colour($value))
			{
				if ($strict)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_COLOUR_INVALID');
				}
				continue;
			}
			$settings[$key] = $value;
		}

		$font = isset($input['font']) ? (string) $input['font'] : '';
		if ($font !== '')
		{
			if (isset(self::fonts()[$font]))
			{
				$settings['font'] = $font;
			}
			else if ($strict)
			{
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FONT_INVALID');
			}
		}

		foreach (self::measures() as $key => $field)
		{
			$value = isset($input[$key]) ? trim((string) $input[$key]) : '';
			if ($value === '')
			{
				continue;
			}

			if (!ctype_digit($value) || (int) $value < $field[1] || (int) $value > $field[2])
			{
				if ($strict)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SIZE_INVALID');
				}
				continue;
			}
			$settings[$key] = (int) $value;
		}

		return $settings;
	}

	/**
	 * Whether the value is a #rrggbb colour in lower case.
	 *
	 * @param string $value
	 * @return bool
	 */
	public static function is_colour($value)
	{
		return (bool) preg_match('/^#[0-9a-f]{6}$/D', $value);
	}

	/**
	 * Mix of two colours, $weight being the share of the second one.
	 *
	 * @param string	$first	#rrggbb
	 * @param string	$second	#rrggbb
	 * @param float		$weight	From 0 to 1
	 * @return string
	 */
	public static function mix($first, $second, $weight)
	{
		$a = self::channels($first);
		$b = self::channels($second);
		$mixed = array();

		for ($i = 0; $i < 3; $i++)
		{
			$mixed[] = (int) round($a[$i] + ($b[$i] - $a[$i]) * $weight);
		}

		return vsprintf('#%02x%02x%02x', $mixed);
	}

	/**
	 * Contrast ratio (WCAG) of two colours, from 1 to 21.
	 *
	 * @param string $first		#rrggbb
	 * @param string $second	#rrggbb
	 * @return float
	 */
	public static function contrast($first, $second)
	{
		$values = array(self::luminance($first), self::luminance($second));

		return (max($values) + 0.05) / (min($values) + 0.05);
	}

	/**
	 * White or very dark grey, whichever reads best on the background.
	 *
	 * @param string $background	#rrggbb
	 * @return string
	 */
	public static function readable($background)
	{
		return self::contrast('#ffffff', $background) >= self::contrast('#1f2937', $background) ? '#ffffff' : '#1f2937';
	}

	/**
	 * Background darkened, only as much as needed, when neither white nor dark grey reads on it.
	 *
	 * @param string $background	#rrggbb
	 * @return string
	 */
	public static function readable_background($background)
	{
		while (self::contrast(self::readable($background), $background) < self::CONTRAST_MIN)
		{
			$background = self::mix($background, '#000000', 0.04);
		}

		return $background;
	}

	/**
	 * Text made darker on light backgrounds, or lighter on dark ones, only as much as needed to read on all of them.
	 *
	 * @param string	$text			#rrggbb
	 * @param array		$backgrounds	#rrggbb
	 * @return string
	 */
	public static function readable_on($text, array $backgrounds)
	{
		$target = self::readable($backgrounds[0]) === '#ffffff' ? '#ffffff' : '#000000';

		for ($step = 0; $step < 20 && !self::reads_on($text, $backgrounds); $step++)
		{
			$text = self::mix($text, $target, 0.1);
		}

		return $text;
	}

	/**
	 * Whether a text has enough contrast on all the backgrounds.
	 *
	 * @param string	$text			#rrggbb
	 * @param array		$backgrounds	#rrggbb
	 * @return bool
	 */
	protected static function reads_on($text, array $backgrounds)
	{
		foreach ($backgrounds as $background)
		{
			if (self::contrast($text, $background) < self::CONTRAST_MIN)
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Texts whose colour is not readable enough on their background, for a set of settings.
	 *
	 * @param array $settings
	 * @return array Text key => array(background key, ratio)
	 */
	public static function low_contrasts(array $settings)
	{
		$colours = self::colours();
		$low = array();

		foreach (self::contrasts() as $text => $background)
		{
			$ratio = self::contrast(
				isset($settings[$text]) ? $settings[$text] : $colours[$text][1],
				isset($settings[$background]) ? $settings[$background] : $colours[$background][1]
			);

			if ($ratio < self::CONTRAST_MIN)
			{
				$low[$text] = array($background, round($ratio, 1));
			}
		}

		return $low;
	}

	/**
	 * Red, green and blue of a #rrggbb colour.
	 *
	 * @param string $colour
	 * @return array
	 */
	protected static function channels($colour)
	{
		return array_map('hexdec', str_split(substr($colour, 1, 6), 2));
	}

	/**
	 * Relative luminance (WCAG) of a #rrggbb colour.
	 *
	 * @param string $colour
	 * @return float
	 */
	protected static function luminance($colour)
	{
		$weights = array(0.2126, 0.7152, 0.0722);
		$luminance = 0.0;

		foreach (self::channels($colour) as $i => $channel)
		{
			$channel /= 255;
			$luminance += $weights[$i] * ($channel <= 0.04045 ? $channel / 12.92 : pow(($channel + 0.055) / 1.055, 2.4));
		}

		return $luminance;
	}
}
