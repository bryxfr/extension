<?php
/**
 *
 * Member Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\membertoolkit\acp;

use bryxfr\membertoolkit\avatars\resizer;
use bryxfr\membertoolkit\features;

/**
 * Settings of the avatar resizing and of the avatars in the lists
 */
class avatars_page extends settings_page
{
	const INTRO = 'ACP_BRYXFR_MTK_AVATARS_EXPLAIN';

	/**
	 * {@inheritdoc}
	 */
	protected function settings()
	{
		return array(
			'legend_resize'							=> 'ACP_BRYXFR_MTK_RESIZE',
			features::RESIZE						=> $this->yes_no(resizer::is_available() ? 'ACP_BRYXFR_MTK_RESIZE_ENABLED' : 'ACP_BRYXFR_MTK_RESIZE_ENABLED_NO_GD'),
			features::RESIZE . '_strip'				=> $this->yes_no('ACP_BRYXFR_MTK_RESIZE_STRIP'),
			features::RESIZE . '_max_upload'		=> $this->number('ACP_BRYXFR_MTK_RESIZE_MAX_UPLOAD', 0, resizer::MAX_UPLOAD_KIB, ' ' . $this->language->lang('KIB')),
			features::RESIZE . '_quality'			=> $this->number('ACP_BRYXFR_MTK_RESIZE_QUALITY', resizer::MIN_QUALITY, resizer::MAX_QUALITY, ' &percnt;'),
			features::RESIZE . '_max_megapixels'	=> $this->number('ACP_BRYXFR_MTK_RESIZE_MAX_MEGAPIXELS', resizer::MIN_MEGAPIXELS, resizer::MAX_MEGAPIXELS),

			'legend_thumbnails'						=> 'ACP_BRYXFR_MTK_THUMBNAILS',
			features::THUMBNAILS					=> $this->yes_no('ACP_BRYXFR_MTK_THUMBNAILS_ENABLED'),
		);
	}
}
