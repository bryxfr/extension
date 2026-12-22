<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use bryxfr\membertoolkit\avatars\resizer;
use bryxfr\membertoolkit\features;

/**
 * What the features share: texts needed on every page, permission and settings.
 */
class common_listener implements EventSubscriberInterface
{
	/** @var \phpbb\language\language */
	protected $language;

	/**
	 * Constructor
	 *
	 * @param \phpbb\language\language $language
	 */
	public function __construct(\phpbb\language\language $language)
	{
		$this->language = $language;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup'					=> 'load_language',
			'core.permissions'					=> 'add_permission',
			'core.acp_board_config_edit_add'	=> 'add_acp_settings',
		);
	}

	/**
	 * Level names and notification texts, needed on every page for the notifications list.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function load_language($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = array(
			'ext_name'	=> 'bryxfr/membertoolkit',
			'lang_set'	=> 'common',
		);
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	 * Permission to react, in the Misc tab of the user permissions.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['u_bryxfr_membertoolkit_react'] = array('lang' => 'ACL_U_BRYXFR_MEMBERTOOLKIT_REACT', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/**
	 * ACP › Board configuration: avatars on the page Avatar settings, badges and reactions on the page Board features.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_acp_settings($event)
	{
		if ($event['mode'] === 'avatar')
		{
			$settings = $this->avatar_settings();
		}
		else if ($event['mode'] === 'features')
		{
			$settings = $this->board_settings();
		}
		else
		{
			return;
		}

		$this->language->add_lang('acp_membertoolkit', 'bryxfr/membertoolkit');

		$display_vars = $event['display_vars'];
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], $settings, array('before' => 'legend2'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * Settings of the avatar resizing and of the avatars in the lists.
	 *
	 * @return array
	 */
	protected function avatar_settings()
	{
		return array(
			'legend_bryxfr_mtk_resize'				=> 'ACP_BRYXFR_MTK_RESIZE',
			features::RESIZE						=> $this->yes_no(resizer::is_available() ? 'RESIZE_ENABLED' : 'RESIZE_ENABLED_NO_GD'),
			features::RESIZE . '_strip'				=> $this->yes_no('RESIZE_STRIP'),
			features::RESIZE . '_max_upload'		=> $this->number('RESIZE_MAX_UPLOAD', 0, resizer::MAX_UPLOAD_KIB, ' ' . $this->language->lang('KIB')),
			features::RESIZE . '_quality'			=> $this->number('RESIZE_QUALITY', resizer::MIN_QUALITY, resizer::MAX_QUALITY, ' &percnt;'),
			features::RESIZE . '_max_megapixels'	=> $this->number('RESIZE_MAX_MEGAPIXELS', resizer::MIN_MEGAPIXELS, resizer::MAX_MEGAPIXELS),

			'legend_bryxfr_mtk_thumbnails'			=> 'ACP_BRYXFR_MTK_THUMBNAILS',
			features::THUMBNAILS					=> $this->yes_no('THUMBNAILS_ENABLED'),
		);
	}

	/**
	 * Settings of the levels and badges and of the reactions.
	 *
	 * @return array
	 */
	protected function board_settings()
	{
		return array(
			'legend_bryxfr_mtk_badges'				=> 'ACP_BRYXFR_MTK_BADGES',
			features::BADGES						=> $this->yes_no('BADGES_ENABLED'),
			features::BADGES . '_post_level'		=> $this->yes_no('BADGES_POST_LEVEL'),
			features::BADGES . '_topic_points'		=> $this->number('BADGES_TOPIC_POINTS', 0, 100),
			features::BADGES . '_reaction_points'	=> $this->number('BADGES_REACTION_POINTS', 0, 100),

			'legend_bryxfr_mtk_reactions'			=> 'ACP_BRYXFR_MTK_REACTIONS',
			features::REACTIONS						=> $this->yes_no('REACTIONS_ENABLED'),
			features::REACTIONS . '_top_posts'		=> $this->number('REACTIONS_TOP_POSTS', 0, 100000),
			features::REACTIONS . '_top_count'		=> $this->number('REACTIONS_TOP_COUNT', 1, 10),
			features::REACTIONS . '_rate'			=> $this->number('REACTIONS_RATE', 0, 1000),
		);
	}

	/**
	 * Yes or no setting, with its explanation.
	 *
	 * @param string $key Language key, without its prefix
	 * @return array
	 */
	protected function yes_no($key)
	{
		return array('lang' => 'ACP_BRYXFR_MTK_' . $key, 'validate' => 'bool', 'type' => 'radio:yes_no', 'explain' => true);
	}

	/**
	 * Whole number setting, with its explanation.
	 *
	 * @param string	$key	Language key, without its prefix
	 * @param int		$min	Smallest value
	 * @param int		$max	Largest value
	 * @param string	$append	HTML shown after the field
	 * @return array
	 */
	protected function number($key, $min, $max, $append = '')
	{
		$bounds = ':' . (int) $min . ':' . (int) $max;

		return array('lang' => 'ACP_BRYXFR_MTK_' . $key, 'validate' => 'int' . $bounds, 'type' => 'number' . $bounds, 'explain' => true, 'append' => $append);
	}
}
