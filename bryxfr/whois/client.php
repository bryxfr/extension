<?php
/**
 *
 * Whois. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\whois;

/**
 * HTTPS client of the RDAP servers: JSON answers only, HTTPS only (redirects included), short timeouts and a
 * bounded answer size.
 */
class client
{
	/** Time allowed for a whole request, in seconds. */
	public const TIMEOUT = 10;

	/** Most redirects followed. */
	public const MAX_REDIRECTS = 3;

	/** Largest answer read, in bytes. */
	public const MAX_SIZE = 1048576;

	/**
	 * Reads a JSON document.
	 *
	 * @param string $url HTTPS address
	 * @return array|null Decoded document, null when the server has no such object (404)
	 * @throws \RuntimeException When the request fails or the answer is not JSON
	 */
	public function get_json($url)
	{
		if (strpos($url, 'https://') !== 0)
		{
			throw new \RuntimeException('Only HTTPS addresses are queried.');
		}

		$body = '';
		$handle = curl_init($url);

		curl_setopt_array($handle, array(
			CURLOPT_PROTOCOLS		=> CURLPROTO_HTTPS,
			CURLOPT_REDIR_PROTOCOLS	=> CURLPROTO_HTTPS,
			CURLOPT_FOLLOWLOCATION	=> true,
			CURLOPT_MAXREDIRS		=> self::MAX_REDIRECTS,
			CURLOPT_CONNECTTIMEOUT	=> 5,
			CURLOPT_TIMEOUT			=> self::TIMEOUT,
			CURLOPT_SSL_VERIFYPEER	=> true,
			CURLOPT_SSL_VERIFYHOST	=> 2,
			CURLOPT_HTTPHEADER		=> array('Accept: application/rdap+json, application/json'),
			CURLOPT_USERAGENT		=> 'phpBB bryxfr/whois',
			CURLOPT_WRITEFUNCTION	=> function ($handle, $chunk) use (&$body) {
				$body .= $chunk;

				// Returning a different length stops the transfer.
				return strlen($body) > self::MAX_SIZE ? 0 : strlen($chunk);
			},
		));

		$done = curl_exec($handle);
		$status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
		$error = curl_error($handle);
		curl_close($handle);

		if ($done === false)
		{
			throw new \RuntimeException($error !== '' ? $error : 'Request failed.');
		}

		// Unknown name, or host name that the registry does not take (400 from .org, .info or .dev)
		if ($status === 404 || $status === 400)
		{
			return null;
		}

		if ($status < 200 || $status >= 300)
		{
			throw new \RuntimeException('HTTP status ' . $status . '.');
		}

		$data = json_decode($body, true);

		if (!is_array($data))
		{
			throw new \RuntimeException('The answer is not JSON.');
		}

		return $data;
	}
}
