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

use Symfony\Component\HttpFoundation\IpUtils;

/**
 * RDAP lookup of a domain name or a public IP address: input check, RDAP server from the IANA bootstrap files,
 * cached results and lookup limits.
 */
class lookup
{
	/** Prefix of the configuration keys. */
	public const CONFIG_PREFIX = 'bryxfr_whois_';

	/** Prefix of the cache entries. */
	public const CACHE_PREFIX = '_bryxfr_whois_';

	/** IANA bootstrap files, by kind of query. */
	public const BOOTSTRAP = array(
		'domain'	=> 'https://data.iana.org/rdap/dns.json',
		'ipv4'		=> 'https://data.iana.org/rdap/ipv4.json',
		'ipv6'		=> 'https://data.iana.org/rdap/ipv6.json',
	);

	/** Lifetime of a bootstrap file in the cache, in seconds (one day). */
	public const BOOTSTRAP_TTL = 86400;

	/** Lifetime of a result in the cache, in seconds (six hours). */
	public const RESULT_TTL = 21600;

	/**
	 * Ranges without owner that the filters of PHP let through: shared by providers, examples, tests, multicast. Some
	 * versions of PHP refuse the examples of IPv6, others do not.
	 */
	public const SPECIAL_RANGES = array(
		'ipv4'	=> array('100.64.0.0/10', '192.0.0.0/24', '192.0.2.0/24', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4'),
		'ipv6'	=> array('64:ff9b::/96', '100::/64', '2001:10::/28', '2001:db8::/32', '3fff::/20', 'ff00::/8'),
	);

	/** Parent domains tried when a registry does not know a host name (www.example.com, then example.com). */
	public const MAX_PARENTS = 2;

	/** @var client */
	protected $client;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/**
	 * Constructor
	 *
	 * @param client								$client
	 * @param \phpbb\cache\driver\driver_interface	$cache
	 * @param \phpbb\config\config					$config
	 */
	public function __construct(client $client, \phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config)
	{
		$this->client = $client;
		$this->cache = $cache;
		$this->config = $config;
	}

	/**
	 * Whether a user may look up addresses: administrators, moderators and users with u_bryxfr_whois.
	 *
	 * @param \phpbb\auth\auth $auth
	 * @return bool
	 */
	public static function allowed(\phpbb\auth\auth $auth)
	{
		return $auth->acl_get('a_') || $auth->acl_getf_global('m_') || $auth->acl_get('u_bryxfr_whois');
	}

	/**
	 * Checks and normalises a query.
	 *
	 * @param string $input Domain name or IP address as typed
	 * @return array type (domain, ipv4 or ipv6) and value; or error, a language key
	 */
	public function parse($input)
	{
		$input = strtolower(trim($input));
		$input = preg_replace('#^[a-z][a-z0-9+.-]*://|[/?\#].*$#', '', $input);

		// Port of a web address; an IPv6 address without brackets has several colons
		$input = rtrim(preg_replace('#^(\[[^\]]*\]|[^:]*):\d*$#', '$1', $input), '.');

		if ($input === '')
		{
			return array('error' => 'BRYXFR_WHOIS_EMPTY');
		}

		$ip = trim($input, '[]');
		if (filter_var($ip, FILTER_VALIDATE_IP))
		{
			// An IPv4 address can be written as an IPv6 one
			$ip = preg_replace('/^::ffff:(?=[\d.]+$)/', '', inet_ntop(inet_pton($ip)));
			$type = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? 'ipv4' : 'ipv6';

			if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) || IpUtils::checkIp($ip, self::SPECIAL_RANGES[$type]))
			{
				return array('error' => 'BRYXFR_WHOIS_PRIVATE');
			}

			return array(
				'type'	=> $type,
				'value'	=> $ip,
			);
		}

		if (preg_match('/[^\x20-\x7e]/', $input) && function_exists('idn_to_ascii'))
		{
			$ascii = idn_to_ascii($input, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
			$input = ($ascii !== false) ? $ascii : $input;
		}

		$label = '[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?';
		if (strlen($input) > 253 || !preg_match('/^(?:' . $label . '\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]$/', $input))
		{
			return array('error' => 'BRYXFR_WHOIS_INVALID');
		}

		return array(
			'type'	=> 'domain',
			'value'	=> $input,
		);
	}

	/**
	 * Lookup limit reached by the user or the board, if any. Results already in the cache are not limited.
	 *
	 * @param array	$query		Parsed query
	 * @param int	$user_id
	 * @return string|null Language key of the limit reached
	 */
	public function limit_reached(array $query, $user_id)
	{
		if ($this->cache->get($this->result_key($query)) !== false)
		{
			return null;
		}

		$hour = (int) (time() / 3600);
		$counters = array(
			'BRYXFR_WHOIS_USER_LIMIT'	=> array('rate_u' . (int) $user_id . '_' . $hour, (int) $this->config[self::CONFIG_PREFIX . 'user_limit']),
			'BRYXFR_WHOIS_BOARD_LIMIT'	=> array('rate_board_' . $hour, (int) $this->config[self::CONFIG_PREFIX . 'board_limit']),
		);

		// Lookups asked at the same moment are counted one after the other
		$lock = new \phpbb\lock\flock($this->cache->cache_dir . 'data' . self::CACHE_PREFIX . 'rate_count');

		if ($this->cache->cache_dir !== '')
		{
			$lock->acquire();
		}

		$reached = null;

		foreach ($counters as $error => list($key, $limit))
		{
			if ($reached === null && (int) $this->cache->get(self::CACHE_PREFIX . $key) >= $limit)
			{
				$reached = $error;
			}
		}

		if ($reached === null)
		{
			foreach ($counters as list($key))
			{
				$this->cache->put(self::CACHE_PREFIX . $key, (int) $this->cache->get(self::CACHE_PREFIX . $key) + 1, 3600);
			}
		}

		$lock->release();

		return $reached;
	}

	/**
	 * RDAP record of a query, from the cache or from the registry.
	 *
	 * @param array $query Parsed query
	 * @return array record (the RDAP object, null if unknown), source (RDAP address) and time
	 * @throws \RuntimeException When no registry can answer
	 */
	public function find(array $query)
	{
		$key = $this->result_key($query);
		$result = $this->cache->get($key);

		if ($result === false)
		{
			$result = $this->query_registry($query);
			$this->cache->put($key, $result, self::RESULT_TTL);
		}

		return $result;
	}

	/**
	 * Asks the registry of a query; a host name unknown to its registry is tried again with its parent domains.
	 *
	 * @param array $query
	 * @return array
	 */
	protected function query_registry(array $query)
	{
		$base = $this->service($query);

		if ($base === null)
		{
			throw new \RuntimeException('BRYXFR_WHOIS_NO_SERVICE');
		}

		$names = array($query['value']);
		if ($query['type'] === 'domain')
		{
			$labels = explode('.', $query['value']);

			// The shortest parents: the registered domain is one of them, however long the host name is
			for ($i = max(1, count($labels) - 1 - self::MAX_PARENTS); count($labels) - $i >= 2; $i++)
			{
				$names[] = implode('.', array_slice($labels, $i));
			}
		}

		$record = null;
		foreach ($names as $name)
		{
			$url = $base . ($query['type'] === 'domain' ? 'domain/' : 'ip/') . rawurlencode($name);
			$record = $this->client->get_json($url);

			if ($record !== null)
			{
				break;
			}
		}

		return array(
			'record'	=> $record,
			'source'	=> $url,
			'time'		=> time(),
		);
	}

	/**
	 * Base address of the RDAP server for a query, from the IANA bootstrap file.
	 *
	 * @param array $query
	 * @return string|null Address ending with a slash
	 */
	protected function service(array $query)
	{
		$services = $this->bootstrap($query['type']);
		$best = null;
		$best_length = -1;

		foreach ($services as $service)
		{
			if (!is_array($service) || count($service) < 2 || !is_array($service[0]) || !is_array($service[1]))
			{
				continue;
			}

			list($keys, $urls) = $service;

			foreach ($keys as $key)
			{
				$length = $this->match_length($query, strtolower($key));

				if ($length > $best_length)
				{
					$https = array_values(preg_grep('#^https://#i', $urls));

					if ($https)
					{
						$best = rtrim($https[0], '/') . '/';
						$best_length = $length;
					}
				}
			}
		}

		return $best;
	}

	/**
	 * How closely a bootstrap entry matches a query: the length of the matching suffix or network prefix.
	 *
	 * @param array		$query
	 * @param string	$key	Top level domain, or network in CIDR notation
	 * @return int -1 when the entry does not match
	 */
	protected function match_length(array $query, $key)
	{
		if ($query['type'] === 'domain')
		{
			$suffix = '.' . $key;

			return substr('.' . $query['value'], -strlen($suffix)) === $suffix ? strlen($key) : -1;
		}

		list($network, $bits) = array_pad(explode('/', $key, 2), 2, null);
		$address = inet_pton($query['value']);
		$network = @inet_pton($network);

		if ($network === false || strlen($network) !== strlen($address))
		{
			return -1;
		}

		$bits = ($bits === null) ? strlen($address) * 8 : (int) $bits;
		$bytes = intdiv($bits, 8);
		$rest = $bits % 8;

		if (substr($address, 0, $bytes) !== substr($network, 0, $bytes))
		{
			return -1;
		}

		if ($rest)
		{
			$mask = (0xff << (8 - $rest)) & 0xff;

			if ((ord($address[$bytes]) & $mask) !== (ord($network[$bytes]) & $mask))
			{
				return -1;
			}
		}

		return $bits;
	}

	/**
	 * Services of an IANA bootstrap file, kept in the cache for a day.
	 *
	 * @param string $type domain, ipv4 or ipv6
	 * @return array
	 */
	protected function bootstrap($type)
	{
		$key = self::CACHE_PREFIX . 'bootstrap_' . $type;
		$services = $this->cache->get($key);

		if ($services === false)
		{
			$data = $this->client->get_json(self::BOOTSTRAP[$type]);
			$services = (isset($data['services']) && is_array($data['services'])) ? $data['services'] : array();
			$this->cache->put($key, $services, self::BOOTSTRAP_TTL);
		}

		return $services;
	}

	/**
	 * Cache entry of a result.
	 *
	 * @param array $query
	 * @return string
	 */
	protected function result_key(array $query)
	{
		return self::CACHE_PREFIX . 'result_' . hash('sha256', $query['type'] . ':' . $query['value']);
	}
}
