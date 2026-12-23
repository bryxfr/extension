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
use bryxfr\aiassistant\content\finder;
use bryxfr\aiassistant\content\formatter;
use bryxfr\aiassistant\content\reader;
use bryxfr\aiassistant\jobs;
use bryxfr\aiassistant\settings;

/**
 * Answer in a topic of the members: when one of them calls the assistant, when the topic is new or when nobody has answered
 * it, as the administrator chose. It relies on the rules of the forum and on public topics close to the question.
 */
class question extends discussion
{
	const MAX_TOKENS = 6000;
	const TIMEOUT = 60;

	/** Keys of the jobs nobody asked for: topic without a reply, new topic if it is a question, any new topic */
	const UNASKED = 'unasked';
	const NEW_QUESTION = 'question';
	const NEW_TOPIC = 'topic';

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
		$messages = $topic ? $this->messages($topic, $job) : array();

		if (!$messages)
		{
			return null;
		}

		// Another member was faster: the assistant is no longer needed.
		if (in_array($job['job_key'], array(self::UNASKED, self::NEW_QUESTION), true) && (int) $topic['topic_last_poster_id'] !== (int) $topic['topic_poster'])
		{
			return null;
		}

		$title = $this->reader->title($topic['topic_title']);

		return array(
			'system'		=> $this->prompt->for_board('You answer in a topic of a forum. Rely first on the rules of the forum and on the similar topics given in the request, when they help, and give the links of those you use. Keep your answer as short as the topic allows.' . $this->chosen_topics($job['job_key'])),
			'messages'		=> array(array(
				'role'		=> 'user',
				'content'	=> $this->prompt->join(array(
					$this->prompt->forum($this->reader->forum_texts($topic)),
					$this->similar_topics((int) $topic['topic_id'], $title),
					$this->topic($title, $messages, jobs::messages($job)),
					$this->order($job['job_key']),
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
		return !in_array($this->answers->mode($forum_id), array(answers::NEVER, answers::MESSAGES), true);
	}

	/**
	 * What the assistant has to do in the topic.
	 *
	 * @param string $key Key of the job
	 * @return string
	 */
	protected function order($key)
	{
		$if_useful = ' If it asks a question and you can really help, write your answer. Otherwise write only ' . prompt::NO_ANSWER . '.';

		switch ($key)
		{
			case self::UNASKED:
				return 'Nobody has answered this topic yet, and nobody called you.' . $if_useful;

			case self::NEW_QUESTION:
				return 'A member has just opened this topic, and nobody called you.' . $if_useful;

			case self::NEW_TOPIC:
				return 'A member has just opened this topic. Write the first reply: answer the question if there is one, or else say something useful about the subject.';
		}

		return 'Members called you in the messages marked with calls_you="yes", and wait for your answer. Write it.';
	}

	/**
	 * Kinds of topics the administrator chose, when nobody called the assistant.
	 *
	 * @param string $key Key of the job
	 * @return string
	 */
	protected function chosen_topics($key)
	{
		$topics = $key !== '' ? trim($this->settings->topics()) : '';

		return $topics === '' ? '' : "\n\nThe administrator of the board only wants you to answer these kinds of topics:\n" . $topics . "\nWhen the topic is not one of them, write only " . prompt::NO_ANSWER . ', whatever the request says.';
	}

	/**
	 * Messages of the topic between tags.
	 *
	 * @param string	$title
	 * @param array		$messages
	 * @param int[]		$calls		Messages that wait for the answer
	 * @return string
	 */
	protected function topic($title, array $messages, array $calls)
	{
		$parts = array($this->prompt->wrap('topic_title', $title));

		foreach ($messages as $message)
		{
			$attributes = array('from' => $message['is_assistant'] ? 'you' : 'member ' . $message['author']);

			if (in_array($message['post_id'], $calls, true))
			{
				$attributes['calls_you'] = 'yes';
			}

			$parts[] = $this->prompt->wrap('message', $message['text'], $attributes);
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
