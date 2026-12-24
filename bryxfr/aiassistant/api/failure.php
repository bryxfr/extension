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
 * Request that got no answer from the API.
 */
class failure extends \RuntimeException
{
	/** Reasons, also the end of their language keys. TIMEOUT: the request was sent, NETWORK: it was not */
	const KEY = 'KEY';
	const CREDIT = 'CREDIT';
	const MODEL = 'MODEL';
	const OUTDATED = 'OUTDATED';
	const RATE = 'RATE';
	const BUSY = 'BUSY';
	const TIMEOUT = 'TIMEOUT';
	const NETWORK = 'NETWORK';
	const REQUEST = 'REQUEST';
	const ANSWER = 'ANSWER';

	/** @var string */
	protected $reason;

	/** @var int */
	protected $wait;

	/**
	 * Constructor
	 *
	 * @param string	$reason		One of the constants above
	 * @param string	$message	Message of the API or of cURL, in English, empty when the reason says it all
	 * @param int		$wait		Seconds to wait before another request, when the API says so
	 */
	public function __construct($reason, $message, $wait = 0)
	{
		parent::__construct($message);

		$this->reason = $reason;
		$this->wait = $wait;
	}

	/**
	 * Reason of the failure.
	 *
	 * @return string
	 */
	public function get_reason()
	{
		return $this->reason;
	}

	/**
	 * Seconds to wait before another request, 0 when the API does not say.
	 *
	 * @return int
	 */
	public function get_wait()
	{
		return $this->wait;
	}

	/**
	 * Whether the same request can succeed later.
	 *
	 * @return bool
	 */
	public function is_temporary()
	{
		return $this->reason !== self::REQUEST;
	}

	/**
	 * Whether an administrator has to act: no other request can succeed before.
	 *
	 * @return bool
	 */
	public function needs_administrator()
	{
		return in_array($this->reason, array(self::KEY, self::CREDIT, self::MODEL), true);
	}

	/**
	 * Whether the API may have written, and billed, an answer that never arrived.
	 *
	 * @return bool
	 */
	public function may_be_billed()
	{
		return in_array($this->reason, array(self::TIMEOUT, self::ANSWER), true);
	}
}
