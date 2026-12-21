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
use bryxfr\theme\files;
use bryxfr\theme\prosilver;

/**
 * Images tab: every image of prosilver shown by its style sheets or templates, the page
 * background and the icon of the browser tab, replaced by a file, an image made with the image
 * editor of the browser or an https address.
 */
class images extends base
{
	/** @var string Resource of the tab */
	const RESOURCE = 'images';

	/** @var array Images added to those of prosilver */
	const SLOTS = array(builder::BACKGROUND, builder::ICON);

	/**
	 * {@inheritdoc}
	 */
	protected function tab()
	{
		return 'images';
	}

	/**
	 * {@inheritdoc}
	 */
	protected function handle()
	{
		$this->module->page_title = 'ACP_BRYXFR_THEME_TAB_IMAGES';
		$name = $this->request->variable('image', '');
		$operation = $this->request->variable('operation', '');
		$error = '';

		if ($name !== '' && !isset($this->catalogue()[$name]))
		{
			trigger_error($this->language->lang('ACP_BRYXFR_THEME_IMAGE_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
		}

		if ($operation !== '')
		{
			try
			{
				$this->operate($operation, $name);
			}
			catch (\InvalidArgumentException $e)
			{
				$error = $this->error_message($e);
			}
			catch (\RuntimeException $e)
			{
				$error = $this->error_message($e);
			}
		}

		add_form_key(self::FORM_KEY);
		$data = $this->store->get($this->theme['id'], self::RESOURCE);

		$this->template->assign_vars(array(
			'BRYXFR_THEME_ERROR'		=> $error,
			'BRYXFR_THEME_REVISION'		=> $data['revision'],
			'S_BRYXFR_THEME_DRAFT'		=> $data['draft'] !== null,
			'BRYXFR_THEME_MAX_SIZE'		=> get_formatted_filesize(files::IMAGE_MAX_BYTES),
		));

		if ($name === '')
		{
			$this->show_list($data);
		}
		else
		{
			$this->show_image($data, $name);
		}

		$this->assign_preview();
	}

	/**
	 * Images that can be replaced: name => path of the original, or an empty path.
	 *
	 * @return array
	 */
	protected function catalogue()
	{
		return array_fill_keys(self::SLOTS, '') + $this->prosilver->images();
	}

	/**
	 * Saves a new image in the draft or publishes it, publishes or discards the draft of all the
	 * images, recolours a group, or puts an original image back.
	 *
	 * @param string $operation
	 * @param string $name		Image of the page, empty on the list
	 * @return void
	 * @throws \InvalidArgumentException|\RuntimeException
	 */
	protected function operate($operation, $name)
	{
		$on_image = array('draft', 'publish', 'restore');
		$on_list = array('publish_draft', 'discard', 'group');

		if (!in_array($operation, $name !== '' ? $on_image : $on_list, true))
		{
			throw new \InvalidArgumentException('NO_ACTION');
		}

		$revision = $this->request->variable('revision', 0);
		if (in_array($operation, array('discard', 'restore'), true))
		{
			if (!$this->confirmed('ACP_BRYXFR_THEME_CONFIRM_' . strtoupper($operation), array('operation' => $operation, 'image' => $name, 'revision' => $revision)))
			{
				return;
			}
		}
		else
		{
			$this->check_form();
		}

		$data = $this->store->get($this->theme['id'], self::RESOURCE);
		if ($data['revision'] !== $revision)
		{
			throw new \RuntimeException('ACP_BRYXFR_THEME_CHANGED');
		}

		$images = $data['draft'] !== null ? $data['draft'] : (array) $data['active'];

		switch ($operation)
		{
			case 'draft':
			case 'publish':
				$images[$name] = $this->received($name);
				$data['draft'] = $images;

				if ($operation === 'publish')
				{
					$data['active'] = $images ?: null;
					$data['draft'] = null;
				}
			break;

			case 'restore':
				// The original image comes back in the published theme and in the draft
				unset($data['active'][$name]);
				$data['active'] = $data['active'] ?: null;
				if ($data['draft'] !== null)
				{
					unset($data['draft'][$name]);
				}
			break;

			case 'publish_draft':
				if ($data['draft'] === null)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_NO_DRAFT');
				}
				$data['active'] = $data['draft'] ?: null;
				$data['draft'] = null;
			break;

			case 'discard':
				$data['draft'] = null;
			break;

			case 'group':
				$sent = $this->request->variable('image_data', array('' => ''));
				if (!$sent)
				{
					throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_MISSING');
				}

				foreach ($sent as $image => $content)
				{
					if (!isset($this->prosilver->images()[$image]))
					{
						throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_NOT_FOUND');
					}
					$images[$image] = $this->files->store_data($content);
				}
				$data['draft'] = $images;
			break;
		}

		$this->store->save($this->theme['id'], self::RESOURCE, $data, $revision);
		$this->changed($operation === 'publish_draft' ? 'publish' : ($operation === 'group' ? 'draft' : $operation), $name);
		$this->done($operation === 'publish_draft' ? 'publish' : ($operation === 'group' ? 'draft' : $operation), $operation === 'draft' ? '&amp;image=' . rawurlencode($name) : '');
	}

	/**
	 * The new image of the form: made by the image editor, uploaded or given by its address.
	 *
	 * @param string $name
	 * @return array
	 * @throws \InvalidArgumentException
	 */
	protected function received($name)
	{
		$max_side = $name === builder::ICON ? files::ICON_MAX_SIDE : files::IMAGE_MAX_SIDE;
		$edited = $this->request->variable('image_edited', '');
		$upload = $this->request->file('image_file');
		$url = $this->request->variable('image_url', '');

		if ($edited !== '')
		{
			return $this->files->store_data($edited, $max_side);
		}

		if (!empty($upload['name']))
		{
			return $this->files->store_upload($upload, $max_side);
		}

		if (trim($url) !== '')
		{
			return array('url' => builder::check_url($url));
		}

		throw new \InvalidArgumentException('ACP_BRYXFR_THEME_IMAGE_MISSING');
	}

	/**
	 * Images by group, with their state.
	 *
	 * @param array $data
	 * @return void
	 */
	protected function show_list(array $data)
	{
		$this->module->tpl_name = 'acp_bryxfr_theme_images';
		$current = $data['draft'] !== null ? $data['draft'] : (array) $data['active'];

		foreach ($this->catalogue() as $name => $path)
		{
			$image = isset($current[$name]) ? $current[$name] : null;
			$size = $path !== '' ? prosilver::image_size($path) : null;
			$published = isset($data['active'][$name]) ? $data['active'][$name] : null;

			$this->template->assign_block_vars('bryxfr_images', array(
				'NAME'		=> $name,
				'LABEL'		=> $path === '' ? $this->language->lang('ACP_BRYXFR_THEME_IMAGE_' . strtoupper(substr($name, 1))) : $name,
				'GROUP'		=> $path === '' ? 'extra' : prosilver::image_group($name),
				'ORIGINAL'	=> $path !== '' ? $this->root_path . prosilver::THEME . $name : '',
				'CURRENT'	=> $image !== null ? utf8_htmlspecialchars($this->builder->image_url($image)) : '',
				'SIZE'		=> $size ? $size[0] . ' × ' . $size[1] : '',
				'WIDTH'		=> $size ? $size[0] : 0,
				'HEIGHT'	=> $size ? $size[1] : 0,
				'S_DRAFT'	=> $data['draft'] !== null && $image !== $published,
				'U_EDIT'	=> $this->u_action . '&amp;image=' . rawurlencode($name),
			));
		}

		foreach (array('extra', 'general', 'forums', 'topics') as $group)
		{
			$this->template->assign_block_vars('bryxfr_image_groups', array(
				'KEY'			=> $group,
				'LABEL'			=> $this->language->lang('ACP_BRYXFR_THEME_IMAGES_' . strtoupper($group)),
				'S_RECOLOUR'	=> in_array($group, array('forums', 'topics'), true),
			));
		}
	}

	/**
	 * Form of one image.
	 *
	 * @param array		$data
	 * @param string	$name
	 * @return void
	 */
	protected function show_image(array $data, $name)
	{
		$this->module->tpl_name = 'acp_bryxfr_theme_image';
		$path = $this->catalogue()[$name];
		$current = $data['draft'] !== null ? $data['draft'] : (array) $data['active'];
		$image = isset($current[$name]) ? $current[$name] : null;
		$size = $path !== '' ? prosilver::image_size($path) : null;
		$targets = array();

		foreach ($this->prosilver->all_image_rules() as $rule)
		{
			if ($rule['image'] === $name)
			{
				$targets[] = array('selector' => $rule['selector'], 'media' => $rule['media']);
			}
		}

		$this->template->assign_vars(array(
			'BRYXFR_THEME_IMAGE'			=> $name,
			'BRYXFR_THEME_IMAGE_LABEL'		=> $path === '' ? $this->language->lang('ACP_BRYXFR_THEME_IMAGE_' . strtoupper(substr($name, 1))) : $name,
			'BRYXFR_THEME_IMAGE_ORIGINAL'	=> $path !== '' ? $this->root_path . prosilver::THEME . $name : '',
			'BRYXFR_THEME_IMAGE_CURRENT'	=> $image !== null ? utf8_htmlspecialchars($this->builder->image_url($image)) : '',
			'BRYXFR_THEME_IMAGE_URL'		=> isset($image['url']) ? utf8_htmlspecialchars($image['url']) : '',
			'BRYXFR_THEME_IMAGE_WIDTH'		=> $size ? $size[0] : 0,
			'BRYXFR_THEME_IMAGE_HEIGHT'		=> $size ? $size[1] : 0,
			'BRYXFR_THEME_IMAGE_SIZE'		=> isset($image['width'], $image['height']) ? $image['width'] . ' × ' . $image['height'] : '',
			'BRYXFR_THEME_IMAGE_TARGETS'	=> utf8_htmlspecialchars(json_encode($targets)),
			'S_BRYXFR_THEME_IMAGE_FREE'		=> $path === '' || $name === builder::LOGO,
			'S_BRYXFR_THEME_IMAGE_CUSTOM'	=> $image !== null,
			'S_BRYXFR_THEME_IMAGE_PUBLISHED'	=> isset($data['active'][$name]),
			'U_BRYXFR_THEME_IMAGES'			=> $this->u_action,
		));
	}
}
