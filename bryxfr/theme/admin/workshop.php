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

use bryxfr\theme\builder;
use bryxfr\theme\catalogue;
use bryxfr\theme\code;
use bryxfr\theme\drafts;
use bryxfr\theme\files;
use bryxfr\theme\prosilver;

/**
 * Workshop: the board on one side, the settings and the images on the other. They are saved in the draft as
 * they change, and everything that waits in the theme is published at once.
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

	/** @var array Images that are not icons of the forums or topics, by section; those left go with the forms */
	const IMAGES = array(
		'page'		=> array(builder::BACKGROUND, builder::ICON),
		'header'	=> array(builder::LOGO),
		'posts'		=> array('images/no_avatar.gif', 'images/icons_contact.png'),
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
			// Not a form key, which expires: the page may stay open for hours
			if (!check_link_hash($this->request->variable('hash', ''), self::FORM_KEY))
			{
				throw new \InvalidArgumentException('FORM_INVALID');
			}

			$response->send($operation === 'upload' ? array('pictures' => $this->received()) : $this->operate($operation));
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
	 * Saves the settings and the images in the draft, publishes or gives up what waits.
	 *
	 * @param string $operation
	 * @return array New state of the theme
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function operate($operation)
	{
		$stamp = $this->request->variable('stamp', '');
		$used = $this->store->used_image_files();

		switch ($operation)
		{
			case 'save':
				$this->drafts->save_look($this->theme['id'], $this->request->variable('settings', array('' => ''), true), $this->chosen_images(), $this->request->variable('version', ''));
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

		$this->files->release_images(array_diff($used, $this->store->used_image_files()));

		return array('work' => $this->work());
	}

	/**
	 * Saves the images just uploaded, or made by the image editor. They are in no theme yet: the script of the
	 * page puts them in the draft, like any other change.
	 *
	 * @return array Name of the image in the theme => picture
	 * @throws \InvalidArgumentException
	 */
	protected function received()
	{
		$images = $this->builder->images();
		$upload = $this->request->file('image_file');
		$name = $this->request->variable('image', '');
		$pictures = array();

		if (!empty($upload['name']) && isset($images[$name]))
		{
			$pictures[$name] = $this->picture($this->files->store_upload($upload, builder::image_max_side($name)));
		}

		foreach (array_intersect_key($this->request->variable('image_data', array('' => '')), $images) as $name => $data)
		{
			$pictures[$name] = $this->picture($this->files->store_data($data, builder::image_max_side($name)));
		}

		if (!$pictures)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_MISSING');
		}

		return $pictures;
	}

	/**
	 * Images chosen in the page: those the theme has, or files saved before.
	 *
	 * @return array Name => image
	 * @throws \InvalidArgumentException
	 */
	protected function chosen_images()
	{
		$images = $this->store->get($this->theme['id'], drafts::IMAGES);
		$names = $this->builder->images() + (array) $images['active'] + (array) $images['draft'];
		$known = $chosen = array();

		foreach (array('active', 'draft') as $state)
		{
			foreach (drafts::images($images, $state) as $image)
			{
				$known[drafts::reference($image)] = $image;
			}
		}

		foreach ($this->request->variable('images', array('' => ''), true) as $name => $reference)
		{
			$reference = html_entity_decode($reference, ENT_QUOTES, 'UTF-8');
			$image = isset($known[$reference]) ? $known[$reference] : $this->files->image($reference);

			if (!isset($names[$name]) || $image === null)
			{
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_GONE');
			}

			if (isset($image['width'], $image['height']) && max($image['width'], $image['height']) > builder::image_max_side($name))
			{
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_SIDE');
			}

			$chosen[$name] = $image;
		}

		return $chosen;
	}

	/**
	 * Image as the script of the page needs it to show it.
	 *
	 * @param array $image
	 * @return array
	 */
	protected function picture(array $image)
	{
		return array(
			'reference'	=> drafts::reference($image),
			'url'		=> $this->builder->image_url($image),
			'width'		=> isset($image['width']) ? $image['width'] : 0,
			'height'	=> isset($image['height']) ? $image['height'] : 0,
		);
	}

	/**
	 * State of the theme for the script of the page. The images are among the settings, by the name of their file.
	 *
	 * @return array
	 */
	protected function work()
	{
		$resources = $this->drafts->resources($this->theme['id']);
		$look = $pictures = array();

		foreach (array('active', 'draft') as $state)
		{
			$images = drafts::images($resources[drafts::IMAGES], $state);
			$look[$state] = (object) (drafts::settings($resources[drafts::SETTINGS], $state) + array_map('bryxfr\theme\drafts::reference', $images));

			foreach ($images as $image)
			{
				$pictures[drafts::reference($image)] = $this->picture($image);
			}
		}

		return array(
			'version'	=> drafts::look_version($resources),
			'stamp'		=> drafts::stamp($resources),
			'settings'	=> $look['draft'],
			'published'	=> $look['active'],
			'pictures'	=> (object) $pictures,
			'waiting'	=> array_map(array($this, 'describe'), $this->drafts->waiting($resources)),
		);
	}

	/**
	 * Style sheet, script or template that waits to be published, as the list of the changes shows it.
	 *
	 * @param array $element	Resource and name
	 * @return array
	 */
	protected function describe(array $element)
	{
		$kind = isset(code::KINDS[$element['resource']]) ? $element['resource'] : 'templates';

		return $element + array(
			'kind'		=> $this->language->lang('ACP_BRYXFR_THEME_TAB_' . strtoupper($kind)),
			'locked'	=> !$this->is_founder(),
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
			'images'		=> $this->images(),
			'logo'			=> array(
				'image'			=> builder::LOGO,
				'rule'			=> builder::LOGO_RULE,
				'max_height'	=> builder::LOGO_MAX_HEIGHT,
			),
			'parts'			=> $this->parts(),
			'image_bytes'	=> files::IMAGE_MAX_BYTES,
		);
	}

	/**
	 * Images that a theme can replace, by the section of the settings where they are.
	 *
	 * @return array Name => data for the script of the page
	 */
	protected function images()
	{
		$rules = $this->builder->image_rules();
		$images = array();

		foreach ($this->builder->images() as $name => $path)
		{
			$size = $path !== '' ? prosilver::image_size($path) : null;
			$images[$name] = array(
				'label'		=> $this->image_name($name),
				'original'	=> $path !== '' ? $this->root_path . prosilver::THEME . $name : '',
				'width'		=> $size ? $size[0] : 0,
				'height'	=> $size ? $size[1] : 0,
				'max_side'	=> builder::image_max_side($name),
				'group'		=> self::image_group($name),
				'rules'		=> isset($rules[$name]) ? $rules[$name] : '',
			);
		}

		return $images;
	}

	/**
	 * Group of an image: a section of the settings, or the icons of the forums or topics.
	 *
	 * @param string $name
	 * @return string
	 */
	protected static function image_group($name)
	{
		foreach (self::IMAGES as $zone => $names)
		{
			if (in_array($name, $names, true))
			{
				return $zone;
			}
		}

		$group = prosilver::image_group($name);

		return $group === 'general' ? 'forms' : $group;
	}

	/**
	 * Parts of the board that open their settings, those of the icons included.
	 *
	 * @return array List of selector, settings and whether only the icon of the element counts
	 */
	protected function parts()
	{
		$parts = array();

		foreach ($this->prosilver->all_image_rules() as $rule)
		{
			if (prosilver::image_group($rule['image']) !== 'general')
			{
				$parts[] = array('selector' => $rule['selector'], 'keys' => array($rule['image']), 'icon' => true);
			}
		}

		foreach (catalogue::parts() as $selector => $keys)
		{
			$parts[] = array('selector' => $selector, 'keys' => $keys, 'icon' => false);
		}

		return $parts;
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
	 * Sections of the settings, with their colours, sizes, shapes and images.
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

			foreach ($zone === 'lists' ? array('forums', 'topics') : array($zone) as $group)
			{
				$this->template->assign_block_vars('bryxfr_zones.groups', array(
					'KEY'		=> $group,
					'LABEL'		=> $group !== 'header' ? $this->language->lang('ACP_BRYXFR_THEME_IMAGES_' . strtoupper($group)) : '',
					'S_ICONS'	=> $zone === 'lists',
				));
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
	 * Pages of the theme that are not in the workshop: the code.
	 *
	 * @return void
	 */
	protected function assign_links()
	{
		foreach (array_merge(array_keys(code::KINDS), array('templates')) as $page)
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
