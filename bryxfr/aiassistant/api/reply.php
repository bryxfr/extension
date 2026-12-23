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
 * Answer of the API to a request.
 */
class reply
{
	/** The whole answer was written */
	const STOP_END = 'end_turn';

	/** The answer was cut at its largest size */
	const STOP_LENGTH = 'max_tokens';

	/** A safety check of Anthropic stopped the answer */
	const STOP_REFUSAL = 'refusal';

	/** A web search takes long: the same conversation has to be sent again with this answer */
	const STOP_PAUSE = 'pause_turn';

	/** @var \stdClass */
	protected $data;

	/**
	 * Constructor
	 *
	 * @param \stdClass $data Decoded answer. Objects stay objects, so that an answer can be sent back unchanged
	 */
	public function __construct(\stdClass $data)
	{
		$this->data = $data;
	}

	/**
	 * Why the answer ends.
	 *
	 * @return string
	 */
	public function stop_reason()
	{
		return isset($this->data->stop_reason) ? (string) $this->data->stop_reason : '';
	}

	/**
	 * Blocks of the answer.
	 *
	 * @return array
	 */
	public function content()
	{
		return isset($this->data->content) && is_array($this->data->content) ? $this->data->content : array();
	}

	/**
	 * Text of the answer: what follows the last web search, the rest being notes of the model to itself.
	 *
	 * @return string
	 */
	public function text()
	{
		$text = '';

		foreach ($this->content() as $block)
		{
			if ($block->type === 'text')
			{
				$text .= $block->text;
			}
			else if (substr($block->type, -12) === '_tool_result')
			{
				$text = '';
			}
		}

		return trim($text);
	}

	/**
	 * Web pages the text relies on.
	 *
	 * @return array Title by address
	 */
	public function sources()
	{
		$sources = array();

		foreach ($this->content() as $block)
		{
			$citations = $block->type === 'text' && !empty($block->citations) ? $block->citations : array();

			foreach ($citations as $citation)
			{
				if (isset($citation->url) && preg_match('#^https?://[^\s\[\]"<>]+$#i', $citation->url))
				{
					$title = isset($citation->title) ? trim($citation->title) : '';
					$sources[$citation->url] = $title !== '' ? $title : $citation->url;
				}
			}
		}

		return $sources;
	}

	/**
	 * Tokens sent.
	 *
	 * @return int
	 */
	public function input_tokens()
	{
		return $this->usage('input_tokens') + $this->usage('cache_creation_input_tokens') + $this->usage('cache_read_input_tokens');
	}

	/**
	 * Tokens written, reasoning included.
	 *
	 * @return int
	 */
	public function output_tokens()
	{
		return $this->usage('output_tokens');
	}

	/**
	 * Web searches made.
	 *
	 * @return int
	 */
	public function searches()
	{
		return isset($this->data->usage->server_tool_use->web_search_requests) ? (int) $this->data->usage->server_tool_use->web_search_requests : 0;
	}

	/**
	 * A counter of the usage of the request.
	 *
	 * @param string $name
	 * @return int
	 */
	protected function usage($name)
	{
		return isset($this->data->usage->$name) ? (int) $this->data->usage->$name : 0;
	}
}
