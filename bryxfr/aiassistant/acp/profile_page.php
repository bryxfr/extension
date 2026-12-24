<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\acp;

use bryxfr\aiassistant\pictures;
use bryxfr\aiassistant\profile;
use bryxfr\aiassistant\settings;

/**
 * Profile of the assistant: name, colour, rank, avatar, signature and the profile fields of the board.
 */
class profile_page extends page
{
	/** Fields of the pictures */
	const AVATAR = 'avatar';
	const RANK_IMAGE = 'rank_image';

	/** Colour shown in its field while the name has none */
	const NO_COLOUR = '105289';

	/** @var string */
	public $tpl_name = 'acp_bryxfr_aiassistant_profile';

	/** @var \bryxfr\aiassistant\account */
	protected $account;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\profilefields\manager */
	protected $fields;

	/** @var pictures */
	protected $pictures;

	/** @var profile */
	protected $profile;

	/**
	 * {@inheritdoc}
	 */
	protected function show()
	{
		$this->account = $this->container->get('bryxfr.aiassistant.account');

		if (!$this->account->row())
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_NO_PROFILE');

			return;
		}

		$this->config = $this->container->get('config');
		$this->fields = $this->container->get('profilefields.manager');
		$this->pictures = $this->container->get('bryxfr.aiassistant.pictures');
		$this->profile = $this->container->get('bryxfr.aiassistant.profile');

		// Messages of phpBB about the names, the signatures and the profile fields
		$this->user->add_lang(array('posting', 'ucp'));

		$values = $this->request->is_set_post('save') ? $this->sent_values() : $this->saved_values();

		if ($this->is_sent('save'))
		{
			$this->save($values);
		}

		$this->show_form($values);
		$this->show_preview();
	}

	/**
	 * Values of the account.
	 *
	 * @return array name, colour (empty for the one of its group), rank and signature, escaped
	 */
	protected function saved_values()
	{
		$row = $this->account->row();

		return array(
			'name'		=> $row['username'],
			'colour'	=> $row['user_colour'] !== $this->profile->group_colour() ? $row['user_colour'] : '',
			'rank'		=> $this->profile->rank()['rank_title'],
			'signature'	=> $this->profile->signature(),
		);
	}

	/**
	 * Values of the form.
	 *
	 * @return array Same keys as the values of the account
	 */
	protected function sent_values()
	{
		return array(
			'name'		=> trim($this->request->variable('assistant_name', '', true)),
			'colour'	=> $this->request->variable('group_colour', false) ? '' : strtolower(ltrim($this->request->variable('name_colour', ''), '#')),
			'rank'		=> trim($this->request->variable('rank_title', '', true)),
			'signature'	=> trim($this->request->variable('signature', '', true)),
		);
	}

	/**
	 * Checks the form, then saves it. Nothing is saved when something is refused.
	 *
	 * @param array $values
	 * @return void
	 */
	protected function save(array $values)
	{
		$problem = $this->profile->name_problem($values['name']);

		if ($problem !== '')
		{
			$this->errors[] = $this->language->lang($problem);
		}

		if ($values['colour'] !== '' && !preg_match('/^[0-9a-f]{6}$/D', $values['colour']))
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_COLOUR_INVALID');
		}

		// phpBB keeps the title escaped, with the codes of its emojis
		if (settings::is_too_long($values['rank'], profile::MAX_RANK) || utf8_strlen(utf8_encode_ucr($values['rank'])) > profile::RANK_COLUMN)
		{
			$this->errors[] = $this->language->lang('ACP_BRYXFR_AIASSISTANT_RANK_TOO_LONG', profile::MAX_RANK);
		}

		$signature = $this->config['allow_sig'] ? $this->profile->parse_signature($values['signature'], $this->errors) : array();
		$fields = $field_errors = array();
		$this->fields->submit_cp_field('profile', $this->user->get_iso_lang_id(), $fields, $field_errors);
		$this->errors = array_merge($this->errors, $field_errors);

		// The files come last: once moved, they replace the former ones.
		$rank_image = $this->errors ? '' : $this->sent_rank_image();
		$avatar = $this->errors || !$this->pictures->is_sent(self::AVATAR) ? null : $this->pictures->store_avatar(self::AVATAR, $this->account->id(), $this->errors);

		if ($this->errors)
		{
			$this->forget($rank_image);

			return;
		}

		$this->profile->rename($values['name']);
		$this->profile->set_colour($values['colour'] !== '' ? $values['colour'] : $this->profile->group_colour());
		$this->profile->set_rank($values['rank'], $rank_image);

		if ($signature)
		{
			$this->profile->update($signature);
		}

		if ($avatar)
		{
			$this->profile->set_avatar($avatar);
		}
		else if ($this->request->variable('delete_avatar', false))
		{
			$this->profile->delete_avatar();
		}

		$this->fields->update_profile_field_data($this->account->id(), $fields);
		$this->log('LOG_BRYXFR_AIASSISTANT_PROFILE', array($values['name']));

		trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
	}

	/**
	 * Image of the rank after the form: the new one, the current one, or none.
	 *
	 * @return string Name of its file
	 */
	protected function sent_rank_image()
	{
		if ($this->pictures->is_sent(self::RANK_IMAGE))
		{
			return $this->pictures->store_rank(self::RANK_IMAGE, $this->errors);
		}

		return $this->request->variable('delete_rank_image', false) ? '' : $this->profile->rank()['rank_image'];
	}

	/**
	 * Deletes the new image of the rank when the form is refused.
	 *
	 * @param string $rank_image
	 * @return void
	 */
	protected function forget($rank_image)
	{
		if ($rank_image !== $this->profile->rank()['rank_image'])
		{
			$this->pictures->delete_rank($rank_image);
		}
	}

	/**
	 * Fills the form.
	 *
	 * @param array $values
	 * @return void
	 */
	protected function show_form(array $values)
	{
		$user_id = $this->account->id();
		$group_colour = $this->profile->group_colour();

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_COLOUR'			=> $values['colour'] !== '' ? $values['colour'] : ($group_colour !== '' ? $group_colour : self::NO_COLOUR),
			'BRYXFR_AIASSISTANT_EXTENSIONS'		=> '.' . implode(',.', pictures::EXTENSIONS),
			'BRYXFR_AIASSISTANT_MAX_NAME'		=> (int) $this->config['max_name_chars'],
			'BRYXFR_AIASSISTANT_MAX_RANK'		=> profile::MAX_RANK,
			'BRYXFR_AIASSISTANT_MAX_SIGNATURE'	=> (int) $this->config['max_sig_chars'],
			'BRYXFR_AIASSISTANT_NAME'			=> $values['name'],
			'BRYXFR_AIASSISTANT_RANK'			=> $values['rank'],
			'BRYXFR_AIASSISTANT_SIGNATURE'		=> $values['signature'],
			'S_BRYXFR_AIASSISTANT_AVATARS'		=> $this->profile->shows_avatars(),
			'S_BRYXFR_AIASSISTANT_GROUP_COLOUR'	=> $values['colour'] === '',
			'S_BRYXFR_AIASSISTANT_PROFILE'		=> true,
			'S_BRYXFR_AIASSISTANT_SIGNATURES'	=> (bool) $this->config['allow_sig'],
			'U_BRYXFR_AIASSISTANT_ACCOUNT'		=> append_sid('index.' . $this->container->getParameter('core.php_ext'), 'i=users&amp;mode=overview&amp;u=' . $user_id),
			'U_BRYXFR_AIASSISTANT_PROFILE'		=> append_sid($this->container->getParameter('core.root_path') . 'memberlist.' . $this->container->getParameter('core.php_ext'), 'mode=viewprofile&amp;u=' . $user_id),
		));

		// Profile fields of the board, with the values of the assistant
		$this->user->get_profile_fields($user_id);
		$this->fields->generate_profile_fields('profile', $this->user->get_iso_lang_id());
	}

	/**
	 * Shows the assistant as the members see it now.
	 *
	 * @return void
	 */
	protected function show_preview()
	{
		$row = $this->account->row();
		$rank = $this->profile->rank();

		$this->template->assign_vars(array(
			'BRYXFR_AIASSISTANT_CURRENT_AVATAR'	=> $row['user_avatar'] !== '' ? phpbb_get_user_avatar($row, 'USER_AVATAR', true) : '',
			'BRYXFR_AIASSISTANT_CURRENT_COLOUR'	=> $row['user_colour'],
			'BRYXFR_AIASSISTANT_CURRENT_NAME'	=> $row['username'],
			'BRYXFR_AIASSISTANT_CURRENT_RANK'	=> $rank['rank_title'],
			'U_BRYXFR_AIASSISTANT_RANK_IMAGE'	=> $this->pictures->rank_url($rank['rank_image']),
		));
	}
}
