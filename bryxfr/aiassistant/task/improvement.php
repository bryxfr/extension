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

	/**
	 * Parts of the texts that stay on the board: hidden contents, notes of moderators and e-mail addresses.
	 *
	 * The first two end where phpBB ends them: at its exact closing tag, but for those that a code in it shows as text, or
	 * at the end of the text. The number of a BBCode, as in [hidden:1], is also the one of its closing tag.
	 */
	const KEPT = array(
		'hidden'	=> '~\[(hidden|mod)(:\d*+|)(?![\w-])[^\]]*+\](?:[^\[]++|\[(code|icode|kbd|noparse)(:\d*+|)(?![\w-])[^\]]*+\].*?(?:\[/\3\4\]|\z)|(?R)|\[(?!/\1\2\]))*+(?:\[/\1\2\]|\z)~is',
		'address'	=> '/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u',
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
		$marks = $this->marks($data);

		return array(
			'system'		=> $this->prompt->for_administrator('The text keeps the BBCodes of phpBB it has, such as [b]...[/b], [list][*]...[/list] or [url=...]...[/url]. You may use these ones where they help. Never use Markdown or HTML. Write only the new text, between <new_text> and </new_text>, in the language of the current text, or in the language of the instructions when there is no text. Copy the marks such as {address-1} or {hidden-1} as they are, where they are.'),
			'messages'		=> array(array(
				'role'		=> 'user',
				'content'	=> $this->prompt->join(array(
					$this->prompt->wrap('text_name', strtr($data['group'] . ': ' . $data['label'], $marks)),
					$this->prompt->wrap('current_text', strtr($data['text'], $marks)),
					$this->prompt->wrap('instructions', strtr($data['instructions'], $marks)),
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
			throw $this->prompt->unusable();
		}

		$marks = array_flip($this->marks(json_decode($job['job_data'], true)));

		// JSON keeps the characters that the tables of phpBB cannot hold.
		return json_encode(trim(strtr($match[1], $marks)));
	}

	/**
	 * Marks that stand for the parts of a request that stay on the board.
	 *
	 * @param array $data Data of the job
	 * @return string[] Mark of each part
	 */
	protected function marks(array $data)
	{
		$marks = array();

		foreach (self::KEPT as $name => $pattern)
		{
			$parts = array();

			// One text at a time: a hidden content that is not closed ends with its text
			foreach (array($data['text'], $data['instructions'], $data['label']) as $text)
			{
				// Nothing leaves the board of a text too complex for the pattern
				$parts = array_merge($parts, preg_match_all($pattern, $text, $matches) === false ? array($text) : $matches[0]);
			}

			foreach (array_values(array_unique($parts)) as $index => $part)
			{
				$marks[$part] = '{' . $name . '-' . ($index + 1) . '}';
			}
		}

		return $marks;
	}
}
