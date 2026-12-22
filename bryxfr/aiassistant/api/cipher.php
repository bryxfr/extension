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
 * Encrypts what the database must not hold in plain text. The secret stays outside the database, so a copy of the
 * database alone does not give the text back.
 */
class cipher
{
	const METHOD = 'aes-256-gcm';

	/** Sizes in bytes */
	const NONCE_SIZE = 12;
	const TAG_SIZE = 16;

	/** Keeps the key made from the secret apart from any other use of this secret */
	const PURPOSE = 'bryxfr/aiassistant api key';

	/**
	 * Encrypts a text.
	 *
	 * @param string $text
	 * @param string $secret
	 * @return string Printable characters
	 */
	public static function encrypt($text, $secret)
	{
		$nonce = random_bytes(self::NONCE_SIZE);
		$tag = '';
		$encrypted = openssl_encrypt($text, self::METHOD, self::key($secret), OPENSSL_RAW_DATA, $nonce, $tag, '', self::TAG_SIZE);

		return base64_encode($nonce . $tag . $encrypted);
	}

	/**
	 * Gives an encrypted text back.
	 *
	 * @param string $encrypted
	 * @param string $secret
	 * @return string Empty when the text was changed or encrypted with another secret
	 */
	public static function decrypt($encrypted, $secret)
	{
		$data = (string) base64_decode($encrypted, true);

		if (strlen($data) <= self::NONCE_SIZE + self::TAG_SIZE)
		{
			return '';
		}

		$nonce = substr($data, 0, self::NONCE_SIZE);
		$tag = substr($data, self::NONCE_SIZE, self::TAG_SIZE);

		return (string) openssl_decrypt(substr($data, self::NONCE_SIZE + self::TAG_SIZE), self::METHOD, self::key($secret), OPENSSL_RAW_DATA, $nonce, $tag);
	}

	/**
	 * Encryption key made from the secret.
	 *
	 * @param string $secret
	 * @return string
	 */
	protected static function key($secret)
	{
		return hash_hmac('sha256', self::PURPOSE, $secret, true);
	}
}
