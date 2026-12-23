<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme\admin;

use bryxfr\theme\catalogue;
use bryxfr\theme\code;
use bryxfr\theme\drafts;
use bryxfr\theme\store;

/**
 * Workshop: the board on one side, the settings on the other. The settings are saved in the draft as they
 * change, and everything that waits in the theme is published at once.
 */
class workshop extends base
{
	/** @var array Sections of the settings, and the page of the board that shows them best */
	const ZONES = array(
		'page'		=> '',
		'header'	=> '',
		'lists'		=> 'index',
		'posts'		=> 'topic',
		'forms'		=> 'topic',
	);

	/** @var drafts */
	protected $drafts;

	/**
	 * Sets the drafts.
	 *
	 * @param drafts $drafts
	 * @return void
	 */
	public function set_drafts(drafts $drafts)
	{
		$this->drafts = $drafts;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return 'colours';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$operation = $this->request->variable('operation', '', false, \phpbb\request\request_interface::POST);
		if ($operation !== '')
		{
			$this->answer($operation);
		}

		$this->module->tpl_name = 'acp_bryxfr_theme_workshop';
		$this->module->page_title = 'ACP_BRYXFR_THEME_TAB_COLOURS';

		$this->assign_preview();
		$this->assign_presets();
		$this->assign_zones();
		$this->assign_links();

		$this->template->assign_vars(array(
			'BRYXFR_THEME_ID'			=> $this->theme['id'],
			'BRYXFR_THEME_CATALOGUE'	=> self::json($this->catalogue()),
			'BRYXFR_THEME_WORK'			=> self::json($this->work()),
			'BRYXFR_THEME_PHRASES'		=> self::json($this->language->lang_raw('ACP_BRYXFR_THEME_WORKSHOP_PHRASES')),
			'BRYXFR_THEME_HASH'			=> generate_link_hash(self::FORM_KEY),
			'U_BRYXFR_THEME_LIST'		=> $this->mode_url('themes'),
		));
	}

	/**
	 * Does an operation asked by the script of the page, and answers with the new state of the theme.
	 *
	 * @param string $operation
	 * @return void
	 */
	protected function answer($operation)
	{
		$response = new \phpbb\json_response();

		try
		{
			$this->operate($operation);
			$response->send(array('work' => $this->work()));
		}
		catch (\phpbb\exception\runtime_exception $e)
		{
			$response->send(array('error' => $this->language->lang_array($e->getMessage(), $e->get_parameters())));
		}
		catch (\InvalidArgumentException $e)
		{
			$response->send(array('error' => $this->error_message($e)));
		}
		catch (\RuntimeException $e)
		{
			// Someone else saved the theme: the page must be opened again
			$response->send(array('error' => $this->error_message($e), 'stale' => true));
		}
	}

	/**
	 * Saves the settings in the draft, publishes or gives up what waits.
	 *
	 * @param string $operation
	 * @return void
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function operate($operation)
	{
		// Not a form key, which expires: the page may stay open for hours
		if (!check_link_hash($this->request->variable('hash', ''), self::FORM_KEY))
		{
			throw new \InvalidArgumentException('FORM_INVALID');
		}

		$stamp = $this->request->variable('stamp', '');

		switch ($operation)
		{
			case 'save':
				$this->drafts->save_settings($this->theme['id'], $this->request->variable('settings', array('' => ''), true), $this->request->variable('version', ''));
			break;

			case 'publish':
				$this->drafts->publish($this->theme['id'], $stamp, $this->is_founder());
				$this->changed('publish', '');
			break;

			case 'discard':
				$resource = $this->request->variable('resource', '');
				$name = $this->request->variable('name', '');

				$this->drafts->discard($this->theme['id'], $stamp, $this->is_founder(), $resource, $name);
				$this->changed('discard', $name);
			break;

			default:
				throw new \InvalidArgumentException('NO_ACTION');
		}
	}

	/**
	 * State of the theme for the script of the page.
	 *
	 * @return array
	 */
	protected function work()
	{
		$resources = $this->drafts->resources($this->theme['id']);
		$settings = $resources[drafts::SETTINGS];

		return array(
			'version'	=> drafts::version($settings),
			'stamp'		=> drafts::stamp($resources),
			'settings'	=> (object) drafts::settings($settings, 'draft'),
			'published'	=> (object) drafts::settings($settings, 'active'),
			'waiting'	=> array_map(array($this, 'describe'), $this->drafts->waiting($resources)),
		);
	}

	/**
	 * Image or file that waits to be published, as the list of the changes shows it.
	 *
	 * @param array $element	Resource and name
	 * @return array
	 */
	protected function describe(array $element)
	{
		$is_template = strpos($element['resource'], store::TEMPLATE) === 0;
		$kind = $is_template ? 'templates' : $element['resource'];
		$name = $element['name'];
		$label = $name !== '' && $name[0] === '@' ? $this->language->lang('ACP_BRYXFR_THEME_IMAGE_' . strtoupper(substr($name, 1))) : $name;

		return $element + array(
			'label'		=> html_entity_decode($label, ENT_QUOTES, 'UTF-8'),
			'kind'		=> $this->language->lang('ACP_BRYXFR_THEME_TAB_' . strtoupper($kind)),
			'locked'	=> !$this->is_founder() && drafts::is_code($element['resource']),
		);
	}

	/**
	 * What the script of the page needs to draw the settings in the preview, as the server does.
	 *
	 * @return array
	 */
	protected function catalogue()
	{
		$rules = catalogue::rules();
		$recipes = catalogue::recipes();
		$contrasts = catalogue::contrasts();
		$sources = $colours = $measures = array();

		foreach (catalogue::sources() as $key => $colour)
		{
			$sources[$key] = array(
				'label'		=> $this->language->lang('ACP_BRYXFR_THEME_COLOUR_' . strtoupper($key)),
				'original'	=> $colour,
			);
		}

		foreach (catalogue::colours() as $key => $field)
		{
			$colours[$key] = array(
				'label'		=> $this->language->lang('ACP_BRYXFR_THEME_COLOUR_' . strtoupper($key)),
				'original'	=> $field[1],
				'rules'		=> $field[2] . ' { ' . $field[3] . ': var(' . catalogue::variable($key) . ');' . (isset($field[4]) ? ' background-image: none;' : '') . " }\n" . (isset($rules[$key]) ? implode("\n", $rules[$key]) : ''),
				'variable'	=> catalogue::variable($key),
				'recipe'	=> $recipes[$key],
				'on'		=> isset($contrasts[$key]) ? $contrasts[$key] : '',
			);
		}

		foreach (catalogue::measures() as $key => $field)
		{
			$measures[$key] = array(
				'label'		=> $this->language->lang('ACP_BRYXFR_THEME_MEASURE_' . strtoupper($key)),
				'original'	=> $field[3],
				'unit'		=> $field[4],
				'rules'		=> $field[5],
			);
		}

		$fonts = catalogue::fonts();
		foreach ($fonts as $key => $stack)
		{
			$fonts[$key] = array(
				'label'	=> $this->language->lang('ACP_BRYXFR_THEME_FONT_' . strtoupper($key)),
				'stack'	=> $stack,
			);
		}

		return array(
			'sources'		=> $sources,
			'colours'		=> $colours,
			'recipes'		=> array_keys($recipes),
			'measures'		=> $measures,
			'fonts'			=> $fonts,
			'font_rules'	=> catalogue::font_selectors() . ' { font-family: %s; }',
			'presets'		=> array_map(function ($preset)
			{
				return (object) $preset;
			}, catalogue::presets()),
			'contrast_min'	=> catalogue::CONTRAST_MIN,
		);
	}

	/**
	 * Design presets.
	 *
	 * @return void
	 */
	protected function assign_presets()
	{
		foreach (catalogue::presets() as $key => $preset)
		{
			$preset += catalogue::sources();

			$this->template->assign_block_vars('bryxfr_presets', array(
				'KEY'			=> $key,
				'LABEL'			=> $this->language->lang('ACP_BRYXFR_THEME_PRESET_' . strtoupper($key)),
				'DESCRIPTION'	=> $this->language->lang('ACP_BRYXFR_THEME_PRESET_' . strtoupper($key) . '_EXPLAIN'),
				'MAIN'			=> $preset['main'],
				'ACCENT'		=> $preset['accent'],
			));
		}
	}

	/**
	 * Sections of the settings, with their colours, sizes and shapes.
	 *
	 * @return void
	 */
	protected function assign_zones()
	{
		foreach (self::ZONES as $zone => $page)
		{
			$this->template->assign_block_vars('bryxfr_zones', array(
				'KEY'		=> $zone,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_SECTION_' . strtoupper($zone)),
				'EXPLAIN'	=> $this->language->lang('ACP_BRYXFR_THEME_SECTION_' . strtoupper($zone) . '_EXPLAIN'),
				'PAGE'		=> $page,
				'S_GENERAL'	=> $zone === 'page',
			));

			foreach (catalogue::colours() as $key => $field)
			{
				if ($field[0] === $zone)
				{
					$this->template->assign_block_vars('bryxfr_zones.colours', array(
						'KEY'	=> $key,
						'LABEL'	=> $this->language->lang('ACP_BRYXFR_THEME_COLOUR_' . strtoupper($key)),
					));
				}
			}

			foreach (catalogue::measures() as $key => $field)
			{
				if ($field[0] === $zone)
				{
					$this->template->assign_block_vars('bryxfr_zones.measures', array(
						'KEY'	=> $key,
						'LABEL'	=> $this->language->lang('ACP_BRYXFR_THEME_MEASURE_' . strtoupper($key)),
						'MIN'	=> $field[1],
						'MAX'	=> $field[2],
						'STEP'	=> $field[2] > 1000 ? 4 : 1,
					));
				}
			}
		}

		foreach (catalogue::sources() as $key => $colour)
		{
			$this->template->assign_block_vars('bryxfr_sources', array(
				'KEY'	=> $key,
				'LABEL'	=> $this->language->lang('ACP_BRYXFR_THEME_COLOUR_' . strtoupper($key)),
			));
		}

		foreach (catalogue::fonts() as $key => $stack)
		{
			$this->template->assign_block_vars('bryxfr_fonts', array(
				'KEY'	=> $key,
				'LABEL'	=> $this->language->lang('ACP_BRYXFR_THEME_FONT_' . strtoupper($key)),
				'STACK'	=> utf8_htmlspecialchars($stack),
			));
		}
	}

	/**
	 * Pages of the theme that are not in the workshop: images and code.
	 *
	 * @return void
	 */
	protected function assign_links()
	{
		foreach (array_merge(array('images'), array_keys(code::KINDS), array('templates')) as $page)
		{
			$this->template->assign_block_vars('bryxfr_links', array(
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_TAB_' . strtoupper($page)),
				'ICON'		=> self::TABS[$page],
				'U_PAGE'	=> $this->mode_url($page, $this->theme['id']),
			));
		}
	}

	/**
	 * Data for an HTML attribute.
	 *
	 * @param mixed $data
	 * @return string Escaped JSON
	 */
	protected static function json($data)
	{
		return utf8_htmlspecialchars(json_encode($data));
	}
}
