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
use bryxfr\aiassistant\content\finder;
use bryxfr\aiassistant\content\formatter;
use bryxfr\aiassistant\content\reader;
use bryxfr\aiassistant\settings;

/**
 * Answer to a question in the forums chosen by the administrator: when a member calls the assistant, or when nobody has
 * answered a topic. It relies on the rules of the forum and on public topics close to the question.
 */
class question extends discussion
{
	const MAX_TOKENS = 6000;
	const TIMEOUT = 60;

	/** Key of the jobs nobody asked for */
	const UNASKED = 'unasked';

	/** @var finder */
	protected $finder;

	/**
	 * Constructor
	 *
	 * @param account	$account
	 * @param formatter	$formatter
	 * @param prompt	$prompt
	 * @param reader	$reader
	 * @param settings	$settings
	 * @param finder	$finder
	 */
	public function __construct(account $account, formatter $formatter, prompt $prompt, reader $reader, settings $settings, finder $finder)
	{
		parent::__construct($account, $formatter, $prompt, $reader, $settings);

		$this->finder = $finder;
	}

	/**
	 * {@inheritdoc}
	 */
	public function prepare(array $job)
	{
		$topic = $this->open_topic($job);
		$messages = $topic ? $this->reader->messages($topic) : array();

		if (!$messages || end($messages)['is_assistant'])
		{
			return null;
		}

		$unasked = $job['job_key'] === self::UNASKED;

		if ($unasked && (int) $topic['topic_last_post_id'] !== (int) $topic['topic_first_post_id'])
		{
			return null;
		}

		$title = $this->reader->title($topic['topic_title']);

		return array(
			'system'		=> $this->prompt->for_board('You answer a question in a forum. Rely first on the rules of the forum and on the similar topics given in the request, when they help, and give the links of those you use. Keep your answer as short as the question allows.'),
			'messages'		=> array(array(
				'role'		=> 'user',
				'content'	=> $this->prompt->join(array(
					$this->prompt->forum($this->reader->forum_texts($topic)),
					$this->similar_topics((int) $topic['topic_id'], $title),
					$this->topic($title, $messages),
					$unasked
						? 'Nobody has answered this topic yet, and nobody called you. If it is a question and you can really help, write your answer. Otherwise write only ' . prompt::NO_ANSWER . '.'
						: 'A member called you in the last message. Write your answer to it.',
				)),
			)),
			'max_tokens'	=> static::MAX_TOKENS,
			'effort'		=> 'medium',
			'timeout'		=> static::TIMEOUT,
			'searches'		=> 0,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function finish(array $job, reply $reply)
	{
		$topic = $this->open_topic($job);

		if (!$topic || strpos($reply->text(), prompt::NO_ANSWER) === 0)
		{
			return '';
		}

		$text = $this->formatter->format($reply->text()) . "\n\n[i]" . $this->account->phrase('BRYXFR_AIASSISTANT_ANSWER_NOTE') . '[/i]';

		return (string) $this->account->reply($topic, $text);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function is_allowed($forum_id)
	{
		return in_array($forum_id, $this->settings->answer_forums(), true) && in_array($forum_id, $this->reader->public_forums(), true);
	}

	/**
	 * Messages of the topic between tags.
	 *
	 * @param string	$title
	 * @param array		$messages
	 * @return string
	 */
	protected function topic($title, array $messages)
	{
		$parts = array($this->prompt->wrap('topic_title', $title));

		foreach ($messages as $message)
		{
			$parts[] = $this->prompt->wrap('message', $message['text'], array(
				'from'	=> $message['is_assistant'] ? 'you' : 'member ' . $message['author'],
			));
		}

		return $this->prompt->join($parts);
	}

	/**
	 * Similar topics between tags.
	 *
	 * @param int		$topic_id
	 * @param string	$title
	 * @return string
	 */
	protected function similar_topics($topic_id, $title)
	{
		$parts = array();

		foreach ($this->finder->similar($topic_id, $title) as $topic)
		{
			$parts[] = $this->prompt->wrap('similar_topic', $topic['title'] . "\n" . $topic['excerpt'], array('link' => $topic['url']));
		}

		return $this->prompt->join($parts);
	}
}
