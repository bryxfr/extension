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
 * Reads the useful parts of an RDAP domain or IP network object. Values are plain text, not escaped.
 */
class summary
{
	/** Most contacts kept. */
	public const MAX_CONTACTS = 20;

	/** Events shown, in this order. */
	public const EVENTS = array('registration', 'expiration', 'last changed', 'transfer');

	/**
	 * Summary of a record.
	 *
	 * @param array							$record		RDAP object
	 * @param \phpbb\language\language	$language
	 * @return array name, fields (key => value), events (action => date), nameservers, contacts (roles, name,
	 *               organisation, email, phone)
	 */
	public function read(array $record, \phpbb\language\language $language)
	{
		$fields = array();

		if (($record['objectClassName'] ?? '') === 'ip network')
		{
			$name = $this->text($record['name'] ?? $record['handle'] ?? '');
			$fields = array(
				'HANDLE'	=> $this->text($record['handle'] ?? ''),
				'RANGE'		=> trim($this->text($record['startAddress'] ?? '') . ' - ' . $this->text($record['endAddress'] ?? ''), ' -'),
				'CIDR'		=> implode(', ', $this->cidrs($record)),
				'TYPE'		=> $this->text($record['type'] ?? ''),
				'COUNTRY'	=> $this->text($record['country'] ?? ''),
				'PARENT'	=> $this->text($record['parentHandle'] ?? ''),
			);
		}
		else
		{
			$name = $this->text($record['unicodeName'] ?? $record['ldhName'] ?? $record['handle'] ?? '');
			$fields = array(
				'HANDLE'	=> $this->text($record['handle'] ?? ''),
				'DNSSEC'	=> isset($record['secureDNS']['delegationSigned']) ? $language->lang($record['secureDNS']['delegationSigned'] ? 'YES' : 'NO') : '',
			);
		}

		$fields['STATUS'] = implode(', ', $this->texts($record['status'] ?? array()));

		return array(
			'name'			=> $name,
			'fields'		=> array_filter($fields, 'strlen'),
			'events'		=> $this->events($record['events'] ?? array()),
			'nameservers'	=> $this->nameservers($record['nameservers'] ?? array()),
			'contacts'		=> $this->contacts($record['entities'] ?? array()),
		);
	}

	/**
	 * Plain text summary, to be copied.
	 *
	 * @param string						$query		Query as looked up
	 * @param array							$summary	Result of read()
	 * @param string						$source		RDAP address of the record
	 * @param \phpbb\language\language	$language
	 * @return string
	 */
	public function text_summary($query, array $summary, $source, \phpbb\language\language $language)
	{
		$lines = array(
			array($language->lang('BRYXFR_WHOIS_TEXT_QUERY'), $query),
			array($language->lang('BRYXFR_WHOIS_TEXT_NAME'), $summary['name']),
		);

		foreach ($summary['fields'] as $key => $value)
		{
			$lines[] = array($language->lang('BRYXFR_WHOIS_FIELD_' . $key), $value);
		}

		foreach ($summary['events'] as $action => $date)
		{
			$lines[] = array($language->lang('BRYXFR_WHOIS_EVENT_' . strtoupper(str_replace(' ', '_', $action))), $date);
		}

		if ($summary['nameservers'])
		{
			$lines[] = array($language->lang('BRYXFR_WHOIS_NAMESERVERS'), implode(', ', $summary['nameservers']));
		}

		foreach ($summary['contacts'] as $contact)
		{
			$lines[] = array(
				$contact['roles'] ? ucfirst(implode(', ', $contact['roles'])) : $language->lang('BRYXFR_WHOIS_CONTACT'),
				implode(' / ', array_filter(array($contact['name'], $contact['organisation'], $contact['email'], $contact['phone']), 'strlen')),
			);
		}

		$lines[] = array($language->lang('BRYXFR_WHOIS_TEXT_SOURCE'), $source);

		return implode("\n", array_map(function (array $line) use ($language) {
			return $line[0] . $language->lang('COLON') . ' ' . $line[1];
		}, $lines));
	}

	/**
	 * Dates of the main events.
	 *
	 * @param mixed $events
	 * @return array Action => date (Y-m-d H:i UTC)
	 */
	protected function events($events)
	{
		$found = array();

		foreach ((array) $events as $event)
		{
			$action = strtolower($this->text($event['eventAction'] ?? ''));
			$time = strtotime($this->text($event['eventDate'] ?? ''));

			if (in_array($action, self::EVENTS, true) && $time !== false && !isset($found[$action]))
			{
				$found[$action] = gmdate('Y-m-d H:i', $time) . ' UTC';
			}
		}

		uksort($found, function ($a, $b) {
			return array_search($a, self::EVENTS, true) - array_search($b, self::EVENTS, true);
		});

		return $found;
	}

	/**
	 * Names of the name servers.
	 *
	 * @param mixed $nameservers
	 * @return array
	 */
	protected function nameservers($nameservers)
	{
		$names = array();

		foreach ((array) $nameservers as $nameserver)
		{
			$name = strtolower($this->text($nameserver['ldhName'] ?? ''));

			if ($name !== '')
			{
				$names[] = $name;
			}
		}

		return array_values(array_unique($names));
	}

	/**
	 * Networks of an IP record in CIDR notation.
	 *
	 * @param array $record
	 * @return array
	 */
	protected function cidrs(array $record)
	{
		$cidrs = array();

		foreach ((array) ($record['cidr0_cidrs'] ?? array()) as $cidr)
		{
			$prefix = $this->text($cidr['v4prefix'] ?? $cidr['v6prefix'] ?? '');

			if ($prefix !== '' && isset($cidr['length']))
			{
				$cidrs[] = $prefix . '/' . (int) $cidr['length'];
			}
		}

		return $cidrs;
	}

	/**
	 * Contacts of the record and of its entities, without the redacted or empty ones.
	 *
	 * @param mixed	$entities
	 * @param int	$depth
	 * @return array
	 */
	protected function contacts($entities, $depth = 0)
	{
		$contacts = array();

		foreach ((array) $entities as $entity)
		{
			if (!is_array($entity) || count($contacts) >= self::MAX_CONTACTS)
			{
				continue;
			}

			$card = $this->vcard($entity['vcardArray'] ?? array());
			$contact = array(
				'roles'			=> $this->texts($entity['roles'] ?? array()),
				'name'			=> $card['fn'],
				'organisation'	=> $card['org'],
				'email'			=> $card['email'],
				'phone'			=> $card['tel'],
			);

			if ($contact['name'] !== '' || $contact['organisation'] !== '' || $contact['email'] !== '')
			{
				$contacts[] = $contact;
			}

			if ($depth < 2 && !empty($entity['entities']))
			{
				$contacts = array_merge($contacts, $this->contacts($entity['entities'], $depth + 1));
			}
		}

		return array_slice($contacts, 0, self::MAX_CONTACTS);
	}

	/**
	 * Name, organisation, email and phone of a jCard.
	 *
	 * @param mixed $vcard
	 * @return array
	 */
	protected function vcard($vcard)
	{
		$card = array('fn' => '', 'org' => '', 'email' => '', 'tel' => '');

		if (!is_array($vcard) || !isset($vcard[1]) || !is_array($vcard[1]))
		{
			return $card;
		}

		foreach ($vcard[1] as $property)
		{
			if (!is_array($property) || !isset($property[0], $property[3]) || !is_string($property[0]) || !isset($card[$property[0]]) || $card[$property[0]] !== '')
			{
				continue;
			}

			$value = is_array($property[3]) ? implode(' ', $this->texts($property[3])) : $this->text($property[3]);
			$card[$property[0]] = preg_replace('#^(?:mailto|tel):#i', '', $value);
		}

		return $card;
	}

	/**
	 * Text values of a list.
	 *
	 * @param mixed $values
	 * @return array
	 */
	protected function texts($values)
	{
		return array_values(array_filter(array_map(array($this, 'text'), (array) $values), 'strlen'));
	}

	/**
	 * One line of text, without control characters, at most 255 characters.
	 *
	 * @param mixed $value
	 * @return string
	 */
	protected function text($value)
	{
		if (!is_scalar($value))
		{
			return '';
		}

		return utf8_substr(trim(preg_replace('/[\x00-\x1f\x7f]+/', ' ', (string) $value)), 0, 255);
	}
}
