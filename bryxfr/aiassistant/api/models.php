<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\api;

/**
 * Models offered in the settings. The administrator may also type the name and the prices of another one.
 */
class models
{
	/** Value of the setting when the administrator types the model */
	const CUSTOM = 'custom';

	/** Price of a web search, in dollars */
	const SEARCH_PRICE = 0.01;

	/** Models by id, with their prices in dollars per million tokens, read on 22 December 2026 */
	const LIST = array(
		'claude-haiku-5-5'	=> array('name' => 'Claude Haiku 5.5', 'input' => 0.1, 'output' => 0.5),
		'claude-sonnet-5-6'	=> array('name' => 'Claude Sonnet 5.6', 'input' => 2.0, 'output' => 10.0),
		'claude-opus-5-6'	=> array('name' => 'Claude Opus 5.6', 'input' => 4.0, 'output' => 20.0),
	);

	/**
	 * Cost of a request, in millionths of a dollar: a price per million tokens is also a price in millionths per token.
	 *
	 * @param array	$model		Model of settings::model()
	 * @param int	$input		Tokens sent
	 * @param int	$output		Tokens written, reasoning included
	 * @param int	$searches	Web searches
	 * @return int
	 */
	public static function cost(array $model, $input, $output, $searches = 0)
	{
		return (int) ceil($input * $model['input'] + $output * $model['output'] + $searches * self::SEARCH_PRICE * 1000000);
	}
}
