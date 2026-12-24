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
 * One use of the assistant: what is sent to the model, and what becomes of its answer.
 */
interface task_interface
{
	/**
	 * Request of a job, written with the board as it is now.
	 *
	 * @param array $job Row of the job, and other_answers: messages published by the other jobs of its topic, when its process
	 *					was lost
	 * @return array|null system, messages, max_tokens, effort, timeout and searches; null when there is nothing to write any more
	 */
	public function prepare(array $job);

	/**
	 * Uses the answer.
	 *
	 * @param array	$job
	 * @param reply	$reply
	 * @return string Result kept with the job
	 * @throws \RuntimeException When the answer cannot be used
	 */
	public function finish(array $job, reply $reply);
}
