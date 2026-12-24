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
use bryxfr\theme\sources;
use bryxfr\theme\store;

/**
 * Workshop: the board on one side, the settings, the images and the code on the other. They are saved in the draft
 * as they change, and everything that waits in the theme is published at once.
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

	/** @var array Sections of the code, and the icon of each */
	const CODE = array(
		'stylesheets'	=> 'fa-css3',
		'scripts'		=> 'fa-code',
		'templates'		=> 'fa-file-code-o',
	);

	/** @var drafts */
	protected $drafts;

	/** @var sources|null Code of the theme; null until the cache is purged after an update from 1.0.26 */
	protected $sources;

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
	 * Sets the code of the theme.
	 *
	 * @param sources $sources
	 * @return void
	 */
	public function set_sources(sources $sources)
	{
		$this->sources = $sources;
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

		$this->builder->clean_previews();
		$this->assign_preview();
		$this->assign_presets();
		$this->assign_questions();
		$this->assign_zones();
		$this->assign_code();

		$this->template->assign_vars(array(
			'BRYXFR_THEME_ID'			=> $this->theme['id'],
			'BRYXFR_THEME_CATALOGUE'	=> self::json($this->catalogue()),
			'BRYXFR_THEME_WORK'			=> self::json($this->work()),
			'BRYXFR_THEME_PHRASES'		=> self::json($this->language->lang_raw('ACP_BRYXFR_THEME_WORKSHOP_PHRASES')),
			'BRYXFR_THEME_HASH'			=> generate_link_hash(self::FORM_KEY),
			'S_BRYXFR_THEME_VERSIONS'	=> $this->has_versions(),
			'BRYXFR_THEME_TIMEZONE'		=> $this->has_versions() ? $this->schedule->timezone()->getName() : '',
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

			$response->send($this->operate($operation));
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
	 * Opens the code of a style sheet, a script or a template, or changes it in the draft.
	 *
	 * @param string $operation
	 * @return array What was asked, or the new state of the theme
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function operate_code($operation)
	{
		$theme_id = $this->theme['id'];
		$key = $this->request->variable('resource', '');
		$name = $this->request->variable('name', '');
		$version = $this->request->variable('version', '');

		if ($operation === 'open')
		{
			return array('file' => $this->sources->read($theme_id, $key, $name));
		}

		if (!$this->is_founder())
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FOUNDERS_ONLY');
		}

		switch ($operation)
		{
			case 'write':
				$code = $this->request->raw_variable('code', '', \phpbb\request\request_interface::POST);
				$version = $this->sources->write($theme_id, $key, $name, $version, is_string($code) ? $code : '', array(
					'title'		=> self::text($this->request->variable('title', '', true)),
					'roles'		=> $this->request->variable('roles', array('')),
					'pages'		=> $this->request->variable('pages', array('')),
					'disabled'	=> $this->request->variable('disabled', false),
				));
			break;

			case 'create':
				$name = $this->sources->create($theme_id, $key, $name);
			break;

			case 'remove':
				$this->sources->remove($theme_id, $key, $name, $version);
			break;
		}

		$this->builder->clean_previews();

		return array('name' => $name, 'version' => $version, 'work' => $this->work());
	}

	/**
	 * Saves the settings and the images in the draft, publishes what waits, now or at a date, or gives it up, and
	 * brings a former version back.
	 *
	 * @param string $operation
	 * @return array New state of the theme, or what was asked
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function operate($operation)
	{
		if ($this->sources && in_array($operation, array('open', 'write', 'create', 'remove'), true))
		{
			return $this->operate_code($operation);
		}

		$stamp = $this->request->variable('stamp', '');
		$used = $this->used_images();

		if (in_array($operation, array('versions', 'revert', 'plan', 'unplan'), true) && !$this->has_versions())
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		switch ($operation)
		{
			case 'upload':
				return array('pictures' => $this->received());

			case 'versions':
				return $this->history();

			case 'save':
				$this->drafts->save_look($this->theme['id'], $this->request->variable('settings', array('' => ''), true), $this->chosen_images(), $this->request->variable('version', ''));
			break;

			case 'publish':
				$plan = $this->seen_plan();
				$changes = $this->drafts->pending($this->theme['id'], $stamp, $this->is_founder());
				$this->drafts->publish($this->theme['id'], $changes);

				if ($plan && !$plan['locked'])
				{
					$this->versions->cancel($this->theme['id']);
				}
				$this->changed('publish', self::code_names($changes));
			break;

			case 'plan':
				$this->plan($stamp);
			break;

			case 'unplan':
				$this->check_plan($this->seen_plan());
				$this->versions->cancel($this->theme['id']);
				$this->changed('unplan', '');
			break;

			case 'revert':
				$version = $this->versions->content($this->theme['id'], $this->request->variable('id', 0));
				if ($version === null)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_VERSION_GONE');
				}

				$this->drafts->restore($this->theme['id'], $stamp, $this->is_founder(), $version);
				$this->changed('revert', '');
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

		// The images that have just stopped being used stay one more day, for "Undo"
		$still_used = $this->used_images();
		$this->files->release(array_diff($used, $still_used));

		if ($operation !== 'save')
		{
			$this->files->clean_images($still_used);
		}

		return array('work' => $this->work());
	}

	/**
	 * Plans the publication of everything that waits, in place of the one planned before.
	 *
	 * @param string $stamp State of the theme that was shown
	 * @return void
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function plan($stamp)
	{
		$this->check_plan($this->seen_plan());
		$time = $this->schedule->parse($this->request->variable('date', ''));

		if ($time <= time())
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_PLAN_PAST');
		}

		$changes = $this->drafts->pending($this->theme['id'], $stamp, $this->is_founder());
		$this->versions->plan($this->theme['id'], $this->user->data['user_id'], $time, $changes);

		// The board has to know the new date
		$this->builder->refresh();
		$this->changed('plan', $this->date($time));
	}

	/**
	 * Planned publication of the theme, which must be the one that the page showed.
	 *
	 * @return array|null
	 * @throws \RuntimeException When someone else changed it meanwhile
	 */
	protected function seen_plan()
	{
		$plan = $this->planned();

		if ($this->request->variable('planned', 0) !== ($plan ? $plan['id'] : 0))
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}

		return $plan;
	}

	/**
	 * Refuses that an administrator changes the planned publication of a founder, when it holds code.
	 *
	 * @param array|null $plan
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function check_plan($plan)
	{
		if ($plan && $plan['locked'])
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_PLAN_LOCKED');
		}
	}

	/**
	 * Planned publication of the theme, for the script of the page.
	 *
	 * @return array|null
	 */
	protected function planned()
	{
		$planned = $this->has_versions() ? $this->versions->planned() : array();
		if (!isset($planned[$this->theme['id']]))
		{
			return null;
		}

		$plan = $planned[$this->theme['id']];

		return array(
			'id'		=> $plan['id'],
			'date'		=> self::text($this->date($plan['time'])),
			'value'		=> $this->schedule->local($plan['time']),
			'user'		=> self::text($plan['user']),
			'changes'	=> $this->elements($plan['changes']),
			'locked'	=> !$this->is_founder() && (bool) array_filter(array_keys($plan['changes']), array('bryxfr\theme\drafts', 'is_code')),
		);
	}

	/**
	 * Published versions of the theme, with what the preview needs to show them.
	 *
	 * @return array
	 */
	protected function history()
	{
		$versions = $pictures = array();

		foreach ($this->versions->all($this->theme['id']) as $version_id => $version)
		{
			$images = drafts::images($version[drafts::IMAGES], 'active');
			$pictures += $this->pictures($images);

			$versions[] = array(
				'id'		=> $version_id,
				'date'		=> self::text($this->user->format_date($version['time'])),
				'user'		=> self::text($version['user']),
				'changes'	=> $this->elements($version['changes']),
				'settings'	=> self::look($version[drafts::SETTINGS], $images, 'active'),
			);
		}

		return array(
			'versions'	=> $versions,
			'pictures'	=> (object) $pictures,
		);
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
			$look[$state] = self::look($resources[drafts::SETTINGS], $images, $state);
			$pictures += $this->pictures($images);
		}

		return array(
			'version'	=> drafts::look_version($resources),
			'stamp'		=> drafts::stamp($resources),
			'settings'	=> $look['draft'],
			'published'	=> $look['active'],
			'pictures'	=> (object) $pictures,
			'waiting'	=> array_map(array($this, 'describe'), $this->drafts->waiting($resources)),
			'planned'	=> $this->planned(),
			'code'		=> $this->sources ? $this->code($resources) : null,
		);
	}

	/**
	 * Style sheets, scripts and replaced templates, for the script of the page.
	 *
	 * @param array $resources
	 * @return array Kind => list
	 */
	protected function code(array $resources)
	{
		$code = $this->sources->overview($resources);

		foreach ($code['templates'] as &$template)
		{
			$template['error'] = $template['error'] === null ? null : array(
				'text'	=> $this->language->lang('ACP_BRYXFR_THEME_TEMPLATE_ERROR', $template['error'][0], $template['error'][1]),
				'line'	=> $template['error'][1],
			);
		}

		return $code;
	}

	/**
	 * Names of the style sheets, scripts and templates among published changes, for the log.
	 *
	 * @param array $changes As drafts::pending() gives them
	 * @return string
	 */
	protected static function code_names(array $changes)
	{
		$names = array();

		foreach ($changes as $key => $change)
		{
			if (drafts::is_code($key))
			{
				$names = array_merge($names, drafts::is_template($key) ? array(substr($key, strlen(store::TEMPLATE))) : array_keys($change['active']));
			}
		}

		return implode(', ', $names);
	}

	/**
	 * Settings and images together, as the script of the page has them.
	 *
	 * @param array		$settings	Resource of the settings
	 * @param array		$images		Name => image
	 * @param string	$state
	 * @return object
	 */
	protected static function look(array $settings, array $images, $state)
	{
		return (object) (drafts::settings($settings, $state) + array_map(array('bryxfr\theme\drafts', 'reference'), $images));
	}

	/**
	 * Images for the script of the page, by the name of their file.
	 *
	 * @param array $images
	 * @return array
	 */
	protected function pictures(array $images)
	{
		$pictures = array();

		foreach ($images as $image)
		{
			$pictures[drafts::reference($image)] = $this->picture($image);
		}

		return $pictures;
	}

	/**
	 * Changes of a version or of a planned publication, as a list.
	 *
	 * @param array $changes Key => names
	 * @return array
	 */
	protected function elements(array $changes)
	{
		$elements = array();

		foreach ($changes as $key => $names)
		{
			foreach ($names as $name)
			{
				$element = array('resource' => $key, 'name' => $name);
				$elements[] = drafts::is_code($key) ? $this->describe($element) : $element;
			}
		}

		return $elements;
	}

	/**
	 * Text that the script of the page writes as it is: phpBB gives it with HTML entities.
	 *
	 * @param string $text
	 * @return string
	 */
	protected static function text($text)
	{
		return html_entity_decode($text, ENT_QUOTES, 'UTF-8');
	}

	/**
	 * Style sheet, script or template, as the lists of the changes show it.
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
			'templates'		=> $this->templates(),
		);
	}

	/**
	 * Templates of prosilver, by name, with their group and what they are for.
	 *
	 * @return array
	 */
	protected function templates()
	{
		$descriptions = (array) $this->language->lang_raw('ACP_BRYXFR_THEME_TEMPLATE_DESCRIPTIONS');
		$templates = array();

		foreach (array_keys($this->prosilver->templates()) as $name)
		{
			$templates[$name] = array(
				'group'	=> prosilver::template_group($name),
				'label'	=> isset($descriptions[$name]) ? $descriptions[$name] : '',
			);
		}

		return $templates;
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
	 * Questions of the assistant.
	 *
	 * @return void
	 */
	protected function assign_questions()
	{
		foreach (catalogue::questions() as $question => $field)
		{
			$name = 'ACP_BRYXFR_THEME_ASK_' . strtoupper($question);
			$colours = $question === 'mood';

			$this->template->assign_block_vars('bryxfr_questions', array(
				'KEY'		=> $question,
				'LABEL'		=> $this->language->lang($name),
				'EXPLAIN'	=> $this->language->lang($name . '_EXPLAIN'),
				'PAGE'		=> $field['page'],
				'S_COLOURS'	=> $colours,
			));

			foreach ($field['choices'] as $choice => $settings)
			{
				$this->template->assign_block_vars('bryxfr_questions.choices', array(
					'KEY'		=> $choice,
					'LABEL'		=> $this->language->lang(($colours ? 'ACP_BRYXFR_THEME_PRESET_' : $name . '_') . strtoupper($choice)),
					'SETTINGS'	=> utf8_htmlspecialchars(json_encode($settings)),
					'MAIN'		=> $colours ? $settings['main'] : '',
					'ACCENT'	=> $colours ? $settings['accent'] : '',
				));
			}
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
	 * Sections of the code: style sheets, scripts and templates, with the choices of their options.
	 *
	 * @return void
	 */
	protected function assign_code()
	{
		if (!$this->sources)
		{
			return;
		}

		foreach (self::CODE as $kind => $icon)
		{
			$is_file = isset(code::KINDS[$kind]);

			$this->template->assign_block_vars('bryxfr_code', array(
				'KEY'		=> $kind,
				'LABEL'		=> $this->language->lang('ACP_BRYXFR_THEME_TAB_' . strtoupper($kind)),
				'SUMMARY'	=> $this->language->lang('ACP_BRYXFR_THEME_' . strtoupper($kind) . '_SUMMARY'),
				'EXPLAIN'	=> $this->language->lang('ACP_BRYXFR_THEME_' . strtoupper($kind) . '_EXPLAIN'),
				'ICON'		=> $icon,
				'EXTENSION'	=> $is_file ? code::KINDS[$kind] : '',
			));
		}

		foreach (prosilver::template_groups() as $group)
		{
			$this->template->assign_block_vars('bryxfr_groups', array(
				'KEY'	=> $group,
				'LABEL'	=> $this->language->lang('ACP_BRYXFR_THEME_GROUP_' . strtoupper($group)),
			));
		}

		foreach (code::ROLES as $role)
		{
			$this->template->assign_block_vars('bryxfr_roles', array(
				'KEY'	=> $role,
				'LABEL'	=> $this->language->lang('ACP_BRYXFR_THEME_ROLE_' . strtoupper($role)),
			));
		}

		foreach (array_keys(code::PAGES) as $page)
		{
			$this->template->assign_block_vars('bryxfr_pages', array(
				'KEY'	=> $page,
				'LABEL'	=> $this->language->lang('ACP_BRYXFR_THEME_PAGE_' . strtoupper($page)),
			));
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_CODE'			=> true,
			'BRYXFR_THEME_CODE_PHRASES'		=> self::json($this->language->lang_raw('ACP_BRYXFR_THEME_CODE_PHRASES')),
			'BRYXFR_THEME_FILES_MAX'		=> code::FILES_MAX,
			'BRYXFR_THEME_TITLE_MAX'		=> code::TITLE_MAX,
			'BRYXFR_THEME_START'			=> self::json($this->start()),
			'U_BRYXFR_THEME_FILES'			=> $this->files->url(''),
			'U_BRYXFR_THEME_CODE_EDITOR'	=> $this->root_path . 'ext/bryxfr/theme/adm/style/editor/editor.min.js?assets_version=' . $this->config['assets_version'],
		));
	}

	/**
	 * Code that the address asks to open: the style sheets, scripts and templates had pages of their own before
	 * version 1.0.27.
	 *
	 * @return array Section and name of the file
	 */
	protected function start()
	{
		$mode = $this->request->variable('mode', '');

		return array(
			'zone'	=> isset(self::CODE[$mode]) ? $mode : '',
			'name'	=> $this->request->variable('file', ''),
		);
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
