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
use bryxfr\theme\drafts;
use bryxfr\theme\files;
use bryxfr\theme\package;
use bryxfr\theme\prosilver;
use bryxfr\theme\store;

/**
 * Page of the themes: a card for each one, with a drawing of its look, then the calendar. Creating, renaming,
 * duplicating, importing, putting in use and deleting a theme is left to founders, as a theme also holds code.
 * The main theme keeps its name and stays.
 */
class themes extends base
{
	/** @var array Operations on the themes */
	const OPERATIONS = array('create', 'rename', 'duplicate', 'import', 'use', 'delete');

	/** @var array Colours, sizes and shapes that the drawing of a theme uses, with the unit of each one */
	const LOOK = array(
		'page'			=> '',
		'wrap'			=> '',
		'text'			=> '',
		'link'			=> '',
		'header'		=> '',
		'header_text'	=> '',
		'navbar'		=> '',
		'category'		=> '',
		'category_text'	=> '',
		'row'			=> '',
		'row_border'	=> '',
		'post_one'		=> '',
		'post_text'		=> '',
		'button'		=> '',
		'button_text'	=> '',
		'radius'		=> 'px',
		'button_radius'	=> 'px',
	);

	/** @var calendar|null Calendar; null until the cache is purged after an update from 1.0.25 */
	protected $calendar;

	/** @var package|null Export and import; null until the cache is purged after an update from 1.0.19 */
	protected $package;

	/**
	 * Sets the calendar.
	 *
	 * @param calendar $calendar
	 * @return void
	 */
	public function set_calendar(calendar $calendar)
	{
		$this->calendar = $calendar;
	}

	/**
	 * Sets the export and the import of the themes.
	 *
	 * @param package $package
	 * @return void
	 */
	public function set_package(package $package)
	{
		$this->package = $package;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run($module)
	{
		$this->u_action = $module->u_action;
		$this->run_for_all($module, 'acp_bryxfr_theme_themes');
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return 'themes';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$error = $failed = '';
		$action = $this->request->variable('theme_action', '');
		$export = $this->request->variable('export', 0);

		try
		{
			if ($action !== '')
			{
				$this->operate($action);
			}
			else if ($export && $this->package)
			{
				$this->export($export);
			}
			else if ($this->request->server('REQUEST_METHOD') === 'POST' && !$this->request->variable_names(\phpbb\request\request_interface::POST))
			{
				// PHP drops the whole form when a file goes over post_max_size
				$action = 'import:0';
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_TOO_BIG');
			}
		}
		catch (\InvalidArgumentException $e)
		{
			$error = $this->error_message($e);
			$failed = strtok($action, ':');
		}

		add_form_key(self::FORM_KEY);
		$themes = $this->store->themes();
		$looks = $this->store->overview(array_keys($themes), array(drafts::SETTINGS, drafts::IMAGES));
		$colours = $this->assign_themes($themes, $looks, $failed === 'rename');

		if ($this->calendar)
		{
			$this->calendar->show($this->module, $themes, $colours);
			$error = $error !== '' ? $error : $this->calendar->error();
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_THEME_FOUNDER'	=> $this->is_founder(),
			'BRYXFR_THEME_ERROR'		=> $error,
			'BRYXFR_THEME_FAILED'		=> $failed,
			'BRYXFR_THEME_SAVED'		=> $this->saved_message($this->request->variable('saved', '')),
			'BRYXFR_THEME_SITE'			=> $this->config['sitename'],
			'BRYXFR_THEME_NAME_MAX'		=> store::NAME_MAX,
			'BRYXFR_THEME_NEW_NAME'		=> $this->request->variable('theme_name', '', true),
			'S_BRYXFR_THEME_IMPORT'		=> $this->package !== null,
			'BRYXFR_THEME_IMPORT_MAX'	=> $this->package ? get_formatted_filesize($this->package->max_bytes()) : '',
			'BRYXFR_THEME_IMPORT_NAME'	=> $this->request->variable('import_name', '', true),
			'BRYXFR_THEME_IMPORT_TARGET'	=> $this->request->variable('import_target', 0),
			'U_ACTION'					=> $this->u_action,
		));
	}

	/**
	 * Cards of the themes.
	 *
	 * @param array	$themes
	 * @param array	$looks		Published settings and images of each theme, and whether a draft waits
	 * @param bool	$renaming	Whether a name was just refused
	 * @return array Main colour shown by each theme, by its ID
	 */
	protected function assign_themes(array $themes, array $looks, $renaming)
	{
		$in_use = $this->builder->in_use();
		$usual = (int) $this->config['bryxfr_theme_active'];
		$starts = $this->next_starts();
		$plans = $this->has_versions() ? $this->versions->planned() : array();
		$names = $renaming ? $this->request->variable('theme_names', array(0 => ''), true) : array();
		$logo = $this->root_path . prosilver::THEME . builder::LOGO;
		$colours = array();

		foreach ($themes as $id => $theme)
		{
			$active = $id === $in_use['theme'];
			$settings = catalogue::shown(drafts::settings($looks[$id]['resources'][drafts::SETTINGS], 'active'));
			$images = drafts::images($looks[$id]['resources'][drafts::IMAGES], 'active');
			$colours[$id] = $settings['header'];
			$note = '';

			if ($active && $in_use['entry'])
			{
				$note = $this->language->lang('ACP_BRYXFR_THEME_SCHEDULED_UNTIL', $this->date($in_use['end']));
			}
			else if (!$active && $id === $usual)
			{
				$note = $this->language->lang('ACP_BRYXFR_THEME_USUAL_EXPLAIN');
			}
			else if (isset($starts[$id]))
			{
				$note = $this->language->lang('ACP_BRYXFR_THEME_SCHEDULED_FROM', $this->date($starts[$id]));
			}

			$this->template->assign_block_vars('bryxfr_themes', array(
				'ID'			=> $id,
				'NAME'			=> $theme['name'],
				'TIME'			=> $this->user->format_date($theme['time']),
				'NOTE'			=> $note,
				'PLANNED'		=> isset($plans[$id]) ? $this->date($plans[$id]['time']) : '',
				'LOOK'			=> self::look($settings),
				'LOGO'			=> isset($images[builder::LOGO]) ? utf8_htmlspecialchars($this->builder->image_url($images[builder::LOGO])) : $logo,
				'BACKGROUND'	=> isset($images[builder::BACKGROUND]) ? utf8_htmlspecialchars($this->builder->image_url($images[builder::BACKGROUND])) : '',
				'NEW_NAME'		=> isset($names[$id]) ? $names[$id] : $theme['name'],
				'S_ACTIVE'		=> $active,
				'S_USUAL'		=> $id === $usual,
				'S_MAIN'		=> $theme['main'],
				'S_DRAFT'		=> $looks[$id]['draft'],
				'S_RENAMING'	=> isset($names[$id]),
				'U_EDIT'		=> $this->mode_url('colours', $id),
				'U_VERSIONS'	=> $this->has_versions() ? $this->mode_url('colours', $id) . '#history' : '',
				'U_EXPORT'		=> $this->package ? $this->u_action . '&amp;export=' . $id : '',
				'U_SCHEDULE'	=> $this->calendar ? $this->u_action . '&amp;schedule_theme=' . $id . '#schedule_start' : '',
			));
		}

		return $colours;
	}

	/**
	 * Look of a theme for its drawing, as custom properties of CSS. Each value was checked when the theme was read.
	 *
	 * @param array $settings
	 * @return string
	 */
	protected static function look(array $settings)
	{
		$properties = '';

		foreach (self::LOOK as $key => $unit)
		{
			$properties .= '--bryxfr-look-' . str_replace('_', '-', $key) . ':' . $settings[$key] . $unit . ';';
		}

		return $properties . (isset($settings['font']) ? 'font-family:' . utf8_htmlspecialchars(catalogue::fonts()[$settings['font']]) : '');
	}

	/**
	 * Message shown after an operation. A theme put in use during a period waits for its end.
	 *
	 * @param string $operation
	 * @return string
	 */
	protected function saved_message($operation)
	{
		$period = $this->calendar ? $this->calendar->done_message($operation) : '';
		if ($period !== '')
		{
			return $period;
		}

		if (!in_array($operation, array_merge(self::OPERATIONS, array('replace')), true))
		{
			return '';
		}

		$in_use = $this->builder->in_use();
		if ($operation === 'use' && $in_use['entry'])
		{
			return $this->language->lang('ACP_BRYXFR_THEME_DONE_USE_LATER', $this->date($in_use['end']));
		}

		return $this->language->lang('ACP_BRYXFR_THEME_DONE_' . strtoupper($operation));
	}

	/**
	 * Next start of the periods of each theme.
	 *
	 * @return array ID of the theme => timestamp
	 */
	protected function next_starts()
	{
		$starts = array();
		$now = time();

		foreach ($this->schedule ? $this->schedule->entries() : array() as $entry)
		{
			$dates = $this->schedule->dates($entry, $now);
			if ($dates !== null && $dates[0] > $now)
			{
				$starts[$entry['theme']] = isset($starts[$entry['theme']]) ? min($starts[$entry['theme']], $dates[0]) : $dates[0];
			}
		}

		return $starts;
	}

	/**
	 * Does an operation on a theme: "operation:theme ID".
	 *
	 * @param string $action
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function operate($action)
	{
		if (!$this->is_founder())
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_FOUNDERS_ONLY');
		}

		list($operation, $theme_id) = array_pad(explode(':', $action, 2), 2, 0);
		$theme_id = (int) $theme_id;

		if (!in_array($operation, self::OPERATIONS, true))
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		$themes = $this->store->themes();
		if (!in_array($operation, array('create', 'rename', 'import'), true) && !isset($themes[$theme_id]))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NOT_FOUND');
		}

		if ($operation === 'delete')
		{
			$this->delete($themes[$theme_id], $action);

			return;
		}

		if ($operation === 'import')
		{
			$this->import($themes, $action);

			return;
		}

		$this->check_form();
		$name = '';
		$next = $this->u_action . '&amp;saved=' . $operation;

		switch ($operation)
		{
			case 'create':
				$name = $this->clean_name($this->request->variable('theme_name', '', true));
				$source = $this->request->variable('theme_source', 0);

				if ($source && !isset($themes[$source]))
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NOT_FOUND');
				}
				$this->check_name($name);
				$theme_id = $this->store->create($name, $source ? $this->store->get_all($source) : array());
				$this->record($theme_id);

				if ($this->request->variable('theme_source', '') === 'assistant')
				{
					$next = $this->mode_url('colours', $theme_id) . '#assistant';
				}
			break;

			case 'rename':
				$names = $this->request->variable('theme_names', array(0 => ''), true);
				$renamed = array();

				foreach ($names as $id => $new)
				{
					$new = $this->clean_name($new);
					if (isset($themes[$id]) && !$themes[$id]['main'] && $new !== $themes[$id]['name'])
					{
						$this->check_name($new, $id);
						$renamed[$id] = $new;
					}
				}

				foreach ($renamed as $id => $new)
				{
					$this->store->rename($id, $new);
				}
				if (!$renamed)
				{
					redirect($this->u_action);
				}
				$name = implode(', ', $renamed);
			break;

			case 'duplicate':
				$name = $this->copy_name($themes[$theme_id]['name']);
				$this->record($this->store->create($name, $this->store->get_all($theme_id)));
			break;

			case 'use':
				$name = $themes[$theme_id]['name'];
				$this->config->set('bryxfr_theme_active', $theme_id);
				$this->builder->refresh();
			break;
		}

		$this->log_theme($operation, $name);
		redirect($next);
	}

	/**
	 * Deletes a theme and its periods after confirmation; the main theme, the usual one and the one
	 * in use stay.
	 *
	 * @param array		$theme
	 * @param string	$action
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function delete(array $theme, $action)
	{
		if ($theme['main'] || in_array($theme['id'], array((int) $this->config['bryxfr_theme_active'], $this->builder->in_use()['theme']), true))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_DELETE_REFUSED');
		}

		if (!confirm_box(true))
		{
			confirm_box(false, $this->language->lang('ACP_BRYXFR_THEME_DELETE_CONFIRM', $theme['name']), build_hidden_fields(array(
				'theme_action'	=> $action,
			)));

			redirect($this->u_action);
		}

		$this->store->delete($theme['id']);
		if ($this->versions)
		{
			$this->versions->delete_theme($theme['id']);
		}
		if ($this->schedule)
		{
			$this->schedule->delete_theme($theme['id']);
			$this->builder->refresh();
		}
		$this->files->clean_images($this->used_images());
		$this->log_theme('delete', $theme['name']);

		redirect($this->u_action . '&amp;saved=delete');
	}

	/**
	 * Sends a whole theme as a file. Any administrator of the themes can already read all of it.
	 *
	 * @param int $theme_id
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function export($theme_id)
	{
		$theme = $this->store->theme($theme_id);
		if ($theme === null)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NOT_FOUND');
		}

		$content = $this->package->export($theme);
		$name = trim(preg_replace('#[\x00-\x1f\x7f/\\\\:*?"<>|%]+#', '-', html_entity_decode($theme['name'], ENT_QUOTES, 'UTF-8')), ' .-');

		$this->download('theme-' . $name . '-' . $this->user->format_date(time(), 'Y-m-d', true) . '.json', $content);
	}

	/**
	 * Imports a file as a new theme, or in place of the content of a theme after confirmation.
	 *
	 * @param array		$themes
	 * @param string	$action
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function import(array $themes, $action)
	{
		if (!$this->package)
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		$target = $this->request->variable('import_target', 0);
		$key = $this->request->variable('import_key', '');

		if ($target && !isset($themes[$target]))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NOT_FOUND');
		}

		if ($key === '')
		{
			$this->check_form();
			$content = $this->uploaded_theme();
		}
		else
		{
			// Answer to the confirmation: the file waits on the board since the form was sent
			$content = $this->files->take_import($key);

			if ($this->request->is_set_post('cancel'))
			{
				redirect($this->u_action);
			}

			if ($content === null || !$target || !confirm_box(true))
			{
				throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_EXPIRED');
			}
		}

		$package = $this->read_theme($content);
		$notes = $this->import_notes($package);

		if ($target && $key === '')
		{
			$in_use = $target === $this->builder->in_use()['theme'];
			$message = $this->language->lang('ACP_BRYXFR_THEME_IMPORT_CONFIRM' . ($in_use ? '_IN_USE' : ''), $themes[$target]['name'], utf8_htmlspecialchars($package['name']));

			$message .= ' ' . $this->language->lang('ACP_BRYXFR_THEME_IMPORT_' . ($this->has_versions() ? 'KEPT' : 'LOST'));
			if ($this->has_versions() && isset($this->versions->planned()[$target]))
			{
				$message .= ' ' . $this->language->lang('ACP_BRYXFR_THEME_IMPORT_PLANNED');
			}

			confirm_box(false, implode('<br /><br />', array_merge(array($message), $notes)), build_hidden_fields(array(
				'theme_action'	=> $action,
				'import_target'	=> $target,
				'import_key'	=> $this->files->keep_import($content),
			)));

			redirect($this->u_action);
		}

		$name = $target ? $themes[$target]['name'] : $this->imported_name($package['name']);
		$this->record($this->package->write($package, $name, $target));

		if ($target && $this->has_versions())
		{
			$this->versions->cancel($target);
		}

		if ($target && $target === $this->builder->in_use()['theme'])
		{
			$this->builder->refresh();
		}

		$operation = $target ? 'replace' : 'import';
		$this->log_theme($operation, $name);

		if ($notes)
		{
			trigger_error(implode('<br /><br />', array_merge(array($this->language->lang('ACP_BRYXFR_THEME_DONE_' . strtoupper($operation))), $notes)) . adm_back_link($this->u_action));
		}

		redirect($this->u_action . '&amp;saved=' . $operation);
	}

	/**
	 * Content of the file of the import form.
	 *
	 * @return string
	 * @throws \InvalidArgumentException
	 */
	protected function uploaded_theme()
	{
		$upload = $this->request->file('import_file');
		if (!isset($upload['error']) || (int) $upload['error'] === UPLOAD_ERR_NO_FILE)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMPORT_MISSING');
		}

		return $this->files->read_upload($upload, files::THEME_MAX_BYTES, 'ACP_BRYXFR_THEME_IMPORT');
	}

	/**
	 * Checks an imported file and names the element it is refused for.
	 *
	 * @param string $content
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	protected function read_theme($content)
	{
		try
		{
			return $this->package->read($content);
		}
		catch (\phpbb\exception\runtime_exception $e)
		{
			throw new \InvalidArgumentException($this->language->lang('ACP_BRYXFR_THEME_IMPORT_REFUSED', $this->element_name($e->get_parameters()[0]), $this->error_message($e)));
		}
	}

	/**
	 * What an import does not do as the file asks.
	 *
	 * @param array $package
	 * @return array Messages
	 */
	protected function import_notes(array $package)
	{
		$notes = array();

		foreach (array('left_out' => 'ACP_BRYXFR_THEME_IMPORT_LEFT_OUT', 'faulty' => 'ACP_BRYXFR_THEME_IMPORT_FAULTY') as $list => $message)
		{
			if ($package[$list])
			{
				$notes[] = $this->language->lang($message, implode(', ', array_map(array($this, 'element_name'), $package[$list])));
			}
		}

		return $notes;
	}

	/**
	 * Name of an element of an imported file, for a message.
	 *
	 * @param string $element
	 * @return string
	 */
	protected function element_name($element)
	{
		$names = array(
			'settings'			=> 'ACP_BRYXFR_THEME_SETTINGS',
			'images'			=> 'ACP_BRYXFR_THEME_TAB_IMAGES',
			'stylesheets'		=> 'ACP_BRYXFR_THEME_TAB_STYLESHEETS',
			'scripts'			=> 'ACP_BRYXFR_THEME_TAB_SCRIPTS',
		);

		return isset($names[$element]) ? $this->language->lang($names[$element]) : utf8_htmlspecialchars($this->image_name($element));
	}

	/**
	 * Name of a new theme made from a file: the one typed in the form, or the one of the file, made
	 * different when a theme already has it.
	 *
	 * @param string $name	Name in the file, in plain text
	 * @return string
	 * @throws \InvalidArgumentException
	 */
	protected function imported_name($name)
	{
		$typed = $this->clean_name($this->request->variable('import_name', '', true));
		if ($typed !== '')
		{
			$this->check_name($typed);

			return $typed;
		}

		$name = $this->clean_name(utf8_htmlspecialchars(utf8_normalize_nfc($name)));
		$name = $this->store->name_exists($name) ? $this->copy_name($name) : $name;
		$this->check_name($name);

		return $name;
	}

	/**
	 * First free name for the copy of a theme.
	 *
	 * @param string $name
	 * @return string
	 */
	protected function copy_name($name)
	{
		// Room for the words added, and no entity cut in two
		$base = preg_replace('/&[^;]*$/', '', utf8_substr($name, 0, store::NAME_MAX - 12));
		$copy = $this->language->lang('ACP_BRYXFR_THEME_COPY_OF', $base);

		for ($i = 2; $this->store->name_exists($copy) && $i < 100; $i++)
		{
			$copy = $this->language->lang('ACP_BRYXFR_THEME_COPY_OF', $base) . ' ' . $i;
		}

		return $copy;
	}

	/**
	 * Name of a theme on one line, without control characters. Emoji are kept as HTML entities, as
	 * phpBB does: its connection to the database does not take them.
	 *
	 * @param string $name
	 * @return string
	 */
	protected function clean_name($name)
	{
		return utf8_encode_ucr(trim(preg_replace('#[\x00-\x1f\x7f]+#u', ' ', $name)));
	}

	/**
	 * Checks a theme name.
	 *
	 * @param string	$name
	 * @param int		$theme_id	Theme being renamed
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	protected function check_name($name, $theme_id = 0)
	{
		if ($name === '' || utf8_strlen($name) > store::NAME_MAX)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NAME_INVALID');
		}

		if ($this->store->name_exists($name, $theme_id))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NAME_TAKEN');
		}
	}

	/**
	 * Adds an operation on the themes to the administration log.
	 *
	 * @param string $operation
	 * @param string $name
	 * @return void
	 */
	protected function log_theme($operation, $name)
	{
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_THEME_' . strtoupper($operation), false, array($name));
	}
}
