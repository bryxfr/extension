<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\acp;

use bryxfr\posttoolkit\models\catalog;

/**
 * The setting, then the list of templates with their form.
 */
class models_page
{
	/** @var string Form key */
	const FORM_KEY = 'bryxfr_posttoolkit_models';

	/** @var int Longest template text */
	const CONTENT_LENGTH = 60000;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $u_action;

	/** @var catalog */
	protected $catalog;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\log\log_interface */
	protected $log;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/**
	 * Shows the page and handles its forms
	 *
	 * @return void
	 */
	public function main()
	{
		global $phpbb_container;

		$this->catalog = $phpbb_container->get('bryxfr.posttoolkit.models.catalog');
		$this->config = $phpbb_container->get('config');
		$this->language = $phpbb_container->get('language');
		$this->log = $phpbb_container->get('log');
		$this->request = $phpbb_container->get('request');
		$this->template = $phpbb_container->get('template');
		$this->user = $phpbb_container->get('user');

		$this->language->add_lang(array('models', 'acp_models'), 'bryxfr/posttoolkit');
		$this->tpl_name = 'acp_bryxfr_posttoolkit_models';
		add_form_key(self::FORM_KEY);

		$action = $this->request->variable('action', '');
		$model_id = $this->request->variable('id', 0);

		switch ($action)
		{
			case 'add':
			case 'edit':
				$this->edit($model_id);
			break;

			case 'duplicate':
				$this->edit(0, $model_id);
			break;

			case 'delete':
				$this->delete($model_id);
			break;

			case 'move_up':
			case 'move_down':
				if (!check_link_hash($this->request->variable('hash', ''), 'bryxfr_posttoolkit_models_move'))
				{
					trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
				}
				$this->catalog->move($model_id, $action === 'move_up');

				// Loading the page again must not move the template again; the list comes back where it was
				redirect($this->u_action . '#bryxfr-posttoolkit-model-' . $model_id);
			break;

			default:
				$this->overview();
			break;
		}
	}

	/**
	 * The setting and the list of templates.
	 *
	 * @return void
	 */
	protected function overview()
	{
		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$this->config->set('bryxfr_posttoolkit_models_enabled', $this->request->variable('enabled', 0) ? 1 : 0);
			$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_POSTTOOLKIT_MODELS_SETTINGS');
			trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
		}

		$hash = generate_link_hash('bryxfr_posttoolkit_models_move');
		$founder = $this->is_founder();

		foreach ($this->catalog->all() as $model)
		{
			$editable = $founder || $model['level'] < catalog::FOUNDERS;

			$this->template->assign_block_vars('bryxfr_posttoolkit_models', array(
				'ID'		=> $model['id'],
				'TITLE'		=> $model['title'],
				'LEVEL'		=> $this->language->lang(catalog::LEVELS[$model['level']]),
				'S_PM'		=> $model['pm'],
				'U_EDIT'	=> $editable ? $this->u_action . '&amp;action=edit&amp;id=' . $model['id'] : '',
				'U_COPY'	=> $editable ? $this->u_action . '&amp;action=duplicate&amp;id=' . $model['id'] : '',
				'U_DELETE'	=> $editable ? $this->u_action . '&amp;action=delete&amp;id=' . $model['id'] : '',
				'U_UP'		=> $this->u_action . '&amp;action=move_up&amp;id=' . $model['id'] . '&amp;hash=' . $hash,
				'U_DOWN'	=> $this->u_action . '&amp;action=move_down&amp;id=' . $model['id'] . '&amp;hash=' . $hash,
			));
		}

		$this->template->assign_vars(array(
			'BRYXFR_POSTTOOLKIT_MODELS_ENABLED'	=> (int) $this->config['bryxfr_posttoolkit_models_enabled'],
			'U_ACTION'							=> $this->u_action,
			'U_ADD'								=> $this->u_action . '&amp;action=add',
		));
	}

	/**
	 * Form of a template: a new one, an existing one, or a copy of an existing one saved as a new template.
	 * The preview shows the text as it would look in a post, with example values.
	 *
	 * @param int $model_id		Template edited, 0 for a new one
	 * @param int $copy_id		Template copied into a new one
	 * @return void
	 */
	protected function edit($model_id, $copy_id = 0)
	{
		$founder = $this->is_founder();
		$errors = array();
		$preview = '';

		if ($model_id || $copy_id)
		{
			$model = $this->catalog->get($model_id ?: $copy_id);
			if ($model === null)
			{
				trigger_error($this->language->lang('BRYXFR_POSTTOOLKIT_MODELS_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			if (!$founder && (int) $model['model_level'] === catalog::FOUNDERS)
			{
				trigger_error($this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_FOUNDERS_ONLY') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			if ($copy_id)
			{
				$title = $this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_COPY_OF', utf8_decode_ncr($model['model_title']));
				// Cut as it is saved, without the first half of an entity at the end
				$model['model_title'] = preg_replace('/&[^;]*$/', '', utf8_substr(utf8_encode_ucr($title), 0, catalog::TITLE_LENGTH));
			}
		}
		else
		{
			$model = array(
				'model_title'	=> '',
				'model_content'	=> '',
				'model_level'	=> catalog::MEMBERS,
				'model_pm'		=> 1,
			);
		}

		$submit = $this->request->is_set_post('submit');

		if ($submit || $this->request->is_set_post('preview'))
		{
			if (!check_form_key(self::FORM_KEY))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			// The tables of phpBB do not take emojis as they are: they are saved as entities, like those of the topic titles
			$model = array(
				'model_title'	=> utf8_encode_ucr(trim($this->request->variable('model_title', '', true))),
				'model_content'	=> utf8_encode_ucr(rtrim(str_replace("\r\n", "\n", $this->request->variable('model_content', '', true)))),
				'model_level'	=> $this->request->variable('model_level', 0),
				'model_pm'		=> $this->request->variable('model_pm', 0) ? 1 : 0,
			);

			$errors = $this->validate($model, $model_id, $founder);

			if (!$submit)
			{
				$preview = $this->preview($model['model_content']);
			}
			else if (!$errors)
			{
				$this->catalog->save($model, $model_id);
				$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, $model_id ? 'LOG_BRYXFR_POSTTOOLKIT_MODELS_EDITED' : 'LOG_BRYXFR_POSTTOOLKIT_MODELS_ADDED', false, array($model['model_title']));
				trigger_error($this->language->lang($model_id ? 'ACP_BRYXFR_POSTTOOLKIT_MODELS_EDITED' : 'ACP_BRYXFR_POSTTOOLKIT_MODELS_ADDED') . adm_back_link($this->u_action));
			}
		}

		foreach (catalog::LEVELS as $level => $name)
		{
			if ($level < catalog::FOUNDERS || $founder)
			{
				$this->template->assign_block_vars('bryxfr_posttoolkit_models_levels', array(
					'VALUE'		=> $level,
					'NAME'		=> $this->language->lang($name),
					'SELECTED'	=> $level === (int) $model['model_level'],
				));
			}
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_POSTTOOLKIT_MODELS_EDIT'		=> true,
			'BRYXFR_POSTTOOLKIT_MODELS_ERRORS'		=> implode('<br />', $errors),
			'BRYXFR_POSTTOOLKIT_MODELS_PREVIEW'		=> $preview,
			'BRYXFR_POSTTOOLKIT_MODELS_HEADING'		=> $this->language->lang($model_id ? 'ACP_BRYXFR_POSTTOOLKIT_MODELS_EDIT' : 'ACP_BRYXFR_POSTTOOLKIT_MODELS_ADD'),
			'BRYXFR_POSTTOOLKIT_MODELS_TITLE'		=> $model['model_title'],
			'BRYXFR_POSTTOOLKIT_MODELS_CONTENT'		=> $model['model_content'],
			'BRYXFR_POSTTOOLKIT_MODELS_PM'			=> (int) $model['model_pm'],
			'BRYXFR_POSTTOOLKIT_MODELS_TITLE_MAX'	=> catalog::TITLE_LENGTH,
			'U_ACTION'								=> $this->u_action . '&amp;action=' . ($model_id ? 'edit&amp;id=' . (int) $model_id : 'add'),
			'U_BACK'								=> $this->u_action,
		));
	}

	/**
	 * Checks a posted template.
	 *
	 * @param array	$model
	 * @param int	$model_id
	 * @param bool	$founder
	 * @return array Error messages
	 */
	protected function validate(array $model, $model_id, $founder)
	{
		$errors = array();

		if ($model['model_title'] === '' || $model['model_content'] === '')
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_EMPTY');
		}

		if (utf8_strlen($model['model_title']) > catalog::TITLE_LENGTH)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_TITLE_TOO_LONG', catalog::TITLE_LENGTH);
		}

		if (utf8_strlen($model['model_content']) > self::CONTENT_LENGTH)
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_CONTENT_TOO_LONG', self::CONTENT_LENGTH);
		}

		if (!isset(catalog::LEVELS[$model['model_level']]) || ($model['model_level'] === catalog::FOUNDERS && !$founder))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_FOUNDERS_ONLY');
		}

		if ($model['model_title'] !== '' && $this->catalog->title_exists($model['model_title'], $model_id))
		{
			$errors[] = $this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_TITLE_EXISTS');
		}

		return $errors;
	}

	/**
	 * Text of a template shown as in a post: variables and fields get example values; a field used as the address of
	 * a link or an image gets an example address.
	 *
	 * @param string $content	Text as it is saved
	 * @return string
	 */
	protected function preview($content)
	{
		global $phpbb_container;

		if ($content === '')
		{
			return '';
		}

		$samples = $phpbb_container->get('bryxfr.posttoolkit.models.variables')->samples();
		$url = 'https://example.com/';
		$field = '\{\{([^{}\r\n]{1,60})\}\}';

		preg_match_all('#\[(?:url|img)(?:=(?:&quot;|&\#039;)?|\])' . $field . '#iu', $content, $links);
		$addresses = array_flip(array_map('trim', $links[1]));
		$fields = array();
		$language = $this->language;

		$content = preg_replace_callback('#' . $field . '#u', function ($match) use (&$fields, $addresses, $url, $language) {
			$name = trim($match[1]);

			if (!isset($fields[$name]) && count($fields) < 20)
			{
				$number = count($fields) + 1;
				$fields[$name] = isset($addresses[$name]) ? $url . $number : $language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_SAMPLE', $number);
			}

			return isset($fields[$name]) ? $fields[$name] : $match[0];
		}, $content);

		$content = utf8_decode_ncr(strtr($content, $samples));
		$uid = $bitfield = '';
		$flags = 0;
		$links = (bool) $this->config['allow_post_links'];

		// The length counts when a message is sent, with what its author adds
		$this->config['min_post_chars'] = $this->config['max_post_chars'] = 0;

		generate_text_for_storage($content, $uid, $bitfield, $flags, (bool) $this->config['allow_bbcode'], $links, (bool) $this->config['allow_smilies'], true, true, true, $links);

		return generate_text_for_display($content, $uid, $bitfield, $flags);
	}

	/**
	 * Deletes a template after confirmation.
	 *
	 * @param int $model_id
	 * @return void
	 */
	protected function delete($model_id)
	{
		$model = $this->catalog->get($model_id);
		if ($model === null)
		{
			trigger_error($this->language->lang('BRYXFR_POSTTOOLKIT_MODELS_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (!$this->is_founder() && (int) $model['model_level'] === catalog::FOUNDERS)
		{
			trigger_error($this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_FOUNDERS_ONLY') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if (!confirm_box(true))
		{
			confirm_box(false, $this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_DELETE_CONFIRM', $model['model_title']), build_hidden_fields(array(
				'action'	=> 'delete',
				'id'		=> (int) $model_id,
			)));

			redirect($this->u_action);
		}

		$this->catalog->delete($model_id);
		$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_BRYXFR_POSTTOOLKIT_MODELS_DELETED', false, array($model['model_title']));
		trigger_error($this->language->lang('ACP_BRYXFR_POSTTOOLKIT_MODELS_DELETED') . adm_back_link($this->u_action));
	}

	/**
	 * Whether the current user is a founder, the only one who may handle templates kept for founders.
	 *
	 * @return bool
	 */
	protected function is_founder()
	{
		return (int) $this->user->data['user_type'] === USER_FOUNDER;
	}
}
