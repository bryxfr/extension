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

use bryxfr\aiassistant\account;
use bryxfr\aiassistant\api\reply;
use bryxfr\aiassistant\content\formatter;
use bryxfr\aiassistant\content\reader;
use bryxfr\aiassistant\publications;

/**
 * Topic written on a schedule, on the themes chosen by the administrator.
 */
class publication implements task_interface
{
	/** Largest answer, in tokens, reasoning included */
	const MAX_TOKENS = 8000;

	/** Time allowed to answer, in seconds: a web search takes long */
	const TIMEOUT = 100;

	/** Web searches for a topic, when they are allowed */
	const MAX_SEARCHES = 3;

	/** Titles of the forum given to the model, so that it finds another subject */
	const TITLES = 40;

	/** Longest title, in characters */
	const MAX_TITLE = 100;

	/** @var account */
	protected $account;

	/** @var formatter */
	protected $formatter;

	/** @var prompt */
	protected $prompt;

	/** @var publications */
	protected $publications;

	/** @var reader */
	protected $reader;

	/**
	 * Constructor
	 *
	 * @param account		$account
	 * @param formatter		$formatter
	 * @param prompt		$prompt
	 * @param publications	$publications
	 * @param reader		$reader
	 */
	public function __construct(account $account, formatter $formatter, prompt $prompt, publications $publications, reader $reader)
	{
		$this->account = $account;
		$this->formatter = $formatter;
		$this->prompt = $prompt;
		$this->publications = $publications;
		$this->reader = $reader;
	}

	/**
	 * {@inheritdoc}
	 */
	public function prepare(array $job)
	{
		// Nothing without the account that writes the topic
		$publication = $this->account->row() ? $this->publications->get((int) $job['job_key']) : null;
		$forum = $publication ? $this->reader->forum((int) $publication['forum_id']) : null;

		if (!$forum)
		{
			return null;
		}

		$themes = self::themes($publication['publication_themes']);

		return array(
			'system'		=> $this->prompt->for_board('You open a new topic in a forum, to inform its members and to start a discussion between them. Write 150 to 400 words that are worth reading, and end with an open question. Do not write as a member who tells their own story.'),
			'messages'		=> array(array(
				'role'		=> 'user',
				'content'	=> $this->prompt->join(array(
					$this->prompt->forum($this->reader->forum_texts($forum)),
					$this->prompt->wrap('titles_of_the_forum', implode("\n", $this->reader->titles((int) $forum['forum_id'], self::TITLES))),
					$this->prompt->wrap('theme', $themes ? $themes[(int) $publication['publication_count'] % count($themes)] : ''),
					$this->prompt->wrap('instructions', html_entity_decode($publication['publication_instructions'], ENT_QUOTES, 'UTF-8')),
					'Choose a precise subject within the theme, different from those of the titles above.'
						. ($publication['publication_search'] ? ' Search the web for recent and reliable sources first.' : ' You have no access to the web: write nothing that depends on recent events.')
						. ' Write the title alone on the first line, in 80 characters at most and without formatting, then an empty line, then the text of the topic.',
				)),
			)),
			'max_tokens'	=> self::MAX_TOKENS,
			'effort'		=> 'medium',
			'timeout'		=> self::TIMEOUT,
			'searches'		=> $publication['publication_search'] ? self::MAX_SEARCHES : 0,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function finish(array $job, reply $reply)
	{
		$publication = $this->publications->get((int) $job['job_key']);
		$forum = $publication ? $this->reader->forum((int) $publication['forum_id']) : null;

		if (!$forum)
		{
			return '';
		}

		$parts = preg_split('/\R/u', $reply->text(), 2);

		// Marks of Markdown around some words, then around the whole title
		$title = preg_replace('/(\*\*|__|`)(?=\S)(.+?)(?<=\S)\1/u', '$2', $parts[0]);
		$title = trim(preg_replace('/^\s*(?:#{1,6}\s+)?([*_`]*)(.*?)\1\s*$/u', '$2', $title));

		if ($title === '' || !isset($parts[1]) || trim($parts[1]) === '')
		{
			throw $this->prompt->unusable();
		}

		$text = $this->formatter->format($parts[1])
			. $this->formatter->sources($reply->sources(), $this->account->phrase('BRYXFR_AIASSISTANT_SOURCES'))
			. "\n\n[i]" . $this->account->phrase('BRYXFR_AIASSISTANT_TOPIC_NOTE') . '[/i]';

		$post_id = $this->account->publish(
			$forum,
			utf8_substr($title, 0, self::MAX_TITLE),
			$text,
			(int) $publication['publication_mode'] === publications::AT_ONCE
		);
		$this->publications->count((int) $publication['publication_id']);

		return (string) $post_id;
	}

	/**
	 * Themes of a schedule, one per line.
	 *
	 * @param string $text As typed
	 * @return string[]
	 */
	public static function themes($text)
	{
		$lines = array_map('trim', preg_split('/\R/u', html_entity_decode($text, ENT_QUOTES, 'UTF-8')));

		return array_values(array_filter($lines, 'strlen'));
	}
}
