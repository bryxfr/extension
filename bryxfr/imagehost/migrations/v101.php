<?php
/**
 *
 * Image Hosting. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\imagehost\migrations;

/**
 * Image Hosting 1.0.1: conversion to WebP and the number of images per day.
 */
class v101 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_imagehost_daily_limit']);
	}

	public static function depends_on()
	{
		return array('\bryxfr\imagehost\migrations\v100');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_imagehost_webp', 1)),
			array('config.add', array('bryxfr_imagehost_daily_limit', 100)),
		);
	}
}
