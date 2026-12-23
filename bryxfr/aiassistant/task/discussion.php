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
use bryxfr\aiassistant\answers;
use bryxfr\aiassistant\api\reply;
use bryxfr\aiassistant\content\formatter;
use bryxfr\aiassistant\content\reader;
use bryxfr\aiassistant\settings;

/**
 * Answer in a forum where the assistant answers every message: a topic is a conversation with it.
 */
class discussion implements task_interface
{
	/** Largest answer, in tokens, reasoning included */
	const MAX_TOKENS = 4000;

	/** Time allowed to answer, in seconds */
	const TIMEOUT = 45;

	/** @var account */
	protected $account;

	/** @var answers */
	protected $answers;

	/** @var formatter */
	protected $formatter;

	/** @var prompt */
	protected $prompt;

	/** @var reader */
	protected $reader;

	/** @var settings */
	protected $settings;

	/**
	 * Constructor
	 *
	 * @param account	$account
	 * @param formatter	$formatter
	 * @param prompt	$prompt
	 * @param reader	$reader
	 * @param settings	$settings
	 */
	public function __construct(account $account, formatter $formatter, prompt $prompt, reader $reader, settings $settings)
	{
		$this->account = $account;
		$this->formatter = $formatter;
		$this->prompt = $prompt;
		$this->reader = $reader;
		$this->settings = $settings;
		$this->answers = new answers($settings, $reader);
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

		return array(
			'system'		=> $this->prompt->for_board('Members talk with you in this forum: each topic is a conversation. Answer the last message, with the start of the topic in mind. When several members write, their messages start with "Member 1:", "Member 2:"... These are not their names: do not use them. Keep your answer as short as the question allows.'),
			'messages'		=> $this->conversation($this->reader->title($topic['topic_title']), $messages),
			'max_tokens'	=> self::MAX_TOKENS,
			'effort'		=> 'low',
			'timeout'		=> self::TIMEOUT,
			'searches'		=> 0,
		);
	}

	/**
	 * {@inheritdoc}
	 */
	public function finish(array $job, reply $reply)
	{
		$topic = $this->open_topic($job);

		if (!$topic)
		{
			return '';
		}

		$text = $this->formatter->format($reply->text());

		return (string) $this->account->reply($topic, $reply->stop_reason() === reply::STOP_LENGTH ? $text . ' […]' : $text);
	}

	/**
	 * Topic of a job, if the assistant may still write in it.
	 *
	 * @param array $job
	 * @return array|null
	 */
	protected function open_topic(array $job)
	{
		$topic = $this->reader->topic((int) $job['topic_id']);

		if (!$topic || (int) $topic['topic_status'] !== ITEM_UNLOCKED || (int) $topic['forum_status'] !== ITEM_UNLOCKED)
		{
			return null;
		}

		return $this->is_allowed((int) $topic['forum_id']) ? $topic : null;
	}

	/**
	 * Whether the assistant writes in a forum.
	 *
	 * @param int $forum_id
	 * @return bool
	 */
	protected function is_allowed($forum_id)
	{
		return $this->answers->mode($forum_id) === answers::MESSAGES;
	}

	/**
	 * Messages of a topic as a conversation, members and assistant in turn.
	 *
	 * @param string	$title
	 * @param array		$messages
	 * @return array
	 */
	protected function conversation($title, array $messages)
	{
		$several = max(array_column($messages, 'author')) > 1;
		$turns = array(
			array('role' => 'user', 'content' => 'Title of the topic: ' . $title),
		);

		foreach ($messages as $message)
		{
			$role = $message['is_assistant'] ? 'assistant' : 'user';
			$text = ($several && !$message['is_assistant'] ? 'Member ' . $message['author'] . ': ' : '') . $message['text'];
			$last = count($turns) - 1;

			if ($turns[$last]['role'] === $role)
			{
				$turns[$last]['content'] .= "\n\n" . $text;
			}
			else
			{
				$turns[] = array('role' => $role, 'content' => $text);
			}
		}

		return $turns;
	}
}
