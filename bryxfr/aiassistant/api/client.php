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

use bryxfr\aiassistant\settings;

/**
 * HTTPS client of the Claude API: one host, no redirect, bounded time and size of the answers.
 *
 * The PHP library of Anthropic needs PHP 8.1 and a later version of Guzzle than the one of phpBB 3.3.
 */
class client
{
	/** Address of the API */
	const HOST = 'https://api.anthropic.com';

	/** Version of the API the requests are written for */
	const VERSION = '2026-10-21';

	/** Time allowed to connect, in seconds */
	const CONNECT_TIMEOUT = 10;

	/** Largest answer read, in bytes */
	const MAX_SIZE = 4194304;

	/** Longest wait accepted from the API, in seconds */
	const MAX_WAIT = 3600;

	/** @var settings */
	protected $settings;

	/**
	 * Constructor
	 *
	 * @param settings $settings
	 */
	public function __construct(settings $settings)
	{
		$this->settings = $settings;
	}

	/**
	 * Sends a conversation and waits for its answer.
	 *
	 * @param array	$request	Body of the request
	 * @param int	$timeout	Time allowed, in seconds
	 * @return reply
	 * @throws failure
	 */
	public function send(array $request, $timeout)
	{
		$body = json_encode($request, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

		return new reply($this->call('/v1/messages', $timeout, $body));
	}

	/**
	 * Checks the key, the access to a model and what this model can do, free of charge.
	 *
	 * @param string $model
	 * @return void
	 * @throws failure
	 */
	public function check($model)
	{
		$data = $this->call('/v1/models/' . rawurlencode($model), 20);

		// The options of the requests came with adaptive thinking: the models before Claude 4.6 refuse them.
		if (isset($data->capabilities->thinking->types->adaptive->supported) && !$data->capabilities->thinking->types->adaptive->supported)
		{
			throw new failure(failure::OUTDATED, 'Claude 4.6 or later is needed.');
		}
	}

	/**
	 * Calls the API.
	 *
	 * @param string		$path
	 * @param int			$timeout	In seconds
	 * @param string|null	$body		JSON sent with POST, null to read with GET
	 * @return \stdClass Decoded answer
	 * @throws failure
	 */
	protected function call($path, $timeout, $body = null)
	{
		$answer = '';
		$wait = 0;
		$handle = curl_init(self::HOST . $path);

		curl_setopt_array($handle, array(
			CURLOPT_PROTOCOLS		=> CURLPROTO_HTTPS,
			CURLOPT_FOLLOWLOCATION	=> false,
			CURLOPT_CONNECTTIMEOUT	=> self::CONNECT_TIMEOUT,
			CURLOPT_TIMEOUT			=> $timeout,
			CURLOPT_SSL_VERIFYPEER	=> true,
			CURLOPT_SSL_VERIFYHOST	=> 2,
			CURLOPT_USERAGENT		=> 'phpBB bryxfr/aiassistant',
			CURLOPT_HTTPHEADER		=> array(
				'Content-Type: application/json',
				'x-api-key: ' . $this->settings->api_key(),
				'anthropic-version: ' . self::VERSION,
				'Expect:',
			),
			CURLOPT_HEADERFUNCTION	=> function ($handle, $header) use (&$wait) {
				if (stripos($header, 'retry-after:') === 0)
				{
					$wait = max(0, min(self::MAX_WAIT, (int) trim(substr($header, 12))));
				}

				return strlen($header);
			},
			CURLOPT_WRITEFUNCTION	=> function ($handle, $chunk) use (&$answer) {
				$answer .= $chunk;

				// Returning a different length stops the transfer.
				return strlen($answer) > self::MAX_SIZE ? 0 : strlen($chunk);
			},
		));

		if ($body !== null)
		{
			curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
		}

		$done = curl_exec($handle);
		$status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
		$error = curl_error($handle);
		$sent = curl_getinfo($handle, CURLINFO_SIZE_UPLOAD) > 0;
		curl_close($handle);

		if ($done === false)
		{
			throw new failure($sent ? failure::TIMEOUT : failure::NETWORK, $error);
		}

		$data = json_decode($answer);

		if ($status !== 200)
		{
			$message = isset($data->error->message) ? (string) $data->error->message : '';

			throw new failure($this->reason($status, $message), trim('HTTP ' . $status . ' ' . $message), $wait);
		}

		if (!($data instanceof \stdClass))
		{
			throw new failure(failure::ANSWER, 'The answer is not a JSON object.');
		}

		return $data;
	}

	/**
	 * Reason of a refused request.
	 *
	 * @param int		$status		HTTP status
	 * @param string	$message	Message of the API
	 * @return string
	 */
	protected function reason($status, $message)
	{
		// An account without credit is also refused with the status of a wrong request.
		if ($status === 400 && stripos($message, 'credit balance') !== false)
		{
			return failure::CREDIT;
		}

		$reasons = array(
			401	=> failure::KEY,
			402	=> failure::CREDIT,
			403	=> failure::KEY,
			404	=> failure::MODEL,
			429	=> failure::RATE,
			504	=> failure::TIMEOUT,
		);

		if (isset($reasons[$status]))
		{
			return $reasons[$status];
		}

		return $status >= 500 ? failure::BUSY : failure::REQUEST;
	}
}
