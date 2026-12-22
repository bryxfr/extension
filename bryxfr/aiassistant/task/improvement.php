<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\task;

use bryxfr\aiassistant\api\reply;

/**
 * New version of a text of the board, for an administrator who reads it and applies it, or not.
 */
class improvement implements task_interface
{
	/** Largest answer, in tokens, reasoning included */
	const MAX_TOKENS = 8000;

	/** Time allowed to answer, in seconds */
	const TIMEOUT = 90;

	/** What the administrator asks for */
	const GOALS = array(
		'correct'	=> 'Correct the spelling, the grammar and the punctuation. Change nothing else.',
		'clarify'	=> 'Make the text clearer and easier to read: simple words, short sentences, a logical order. Keep every rule and every piece of information.',
		'complete'	=> 'Complete the text with what is usually expected in a text of this kind. Keep what is there.',
		'write'		=> 'Write the text again from the instructions of the administrator. The current text only gives the context.',
	);

	/** @var prompt */
	protected $prompt;

	/**
	 * Constructor
	 *
	 * @param prompt $prompt
	 */
	public function __construct(prompt $prompt)
	{
		$this->prompt = $prompt;
	}

	/**
	 * {@inheritdoc}
	 */
	public function prepare(array $job)
	{
		$data = json_decode($job['job_data'], true);

		return array(
			'system'		=> $this->prompt->for_administrator('The text keeps the BBCodes of phpBB it has, such as [b]...[/b], [list][*]...[/list] or [url=...]...[/url]. You may use these ones where they help. Never use Markdown or HTML. Write only the new text, between <new_text> and </new_text>, in the language of the current text, or in the language of the instructions when there is no text.'),
			'messages'		=> array(array(
				'role'		=> 'user',
				'content'	=> $this->prompt->join(array(
					$this->prompt->wrap('text_name', $data['group'] . ': ' . $data['label']),
					$this->prompt->wrap('current_text', $data['text']),
					$this->prompt->wrap('instructions', $data['instructions']),
					self::GOALS[$data['goal']] . ' The new text has at most ' . (int) $data['limit'] . ' characters.',
				)),
			)),
			'max_tokens'	=> self::MAX_TOKENS,
			'effort'		=> 'medium',
			'timeout'		=> self::TIMEOUT,
			'searches'		=> 0,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function finish(array $job, reply $reply)
	{
		if (!preg_match('#<new_text>(.*)</new_text>#s', $reply->text(), $match) || trim($match[1]) === '')
		{
			throw new \RuntimeException('The answer holds no text.');
		}

		// JSON keeps the characters that the tables of phpBB cannot hold.
		return json_encode(trim($match[1]));
	}
}
