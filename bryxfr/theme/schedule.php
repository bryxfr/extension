<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme;

/**
 * Dates between which a theme takes the place of the usual one, which is the theme put in use by
 * hand. The theme to show is worked out from the dates each time, and never stored: the usual theme
 * comes back by itself, whatever happened in between. The dates are kept as they were typed, in the
 * time of the board, so that they stay right when the clocks change.
 */
class schedule
{
	/** @var string Entry of the config_text table */
	const CONFIG = 'bryxfr_theme_schedule';

	/** @var int Most scheduled periods */
	const PERIODS_MAX = 50;

	/** @var string Format of the dates, the one of the date fields of the browsers */
	const FORMAT = 'Y-m-d\TH:i';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var array|null Scheduled periods, read once per request */
	protected $entries;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config	$config
	 * @param \phpbb\config\db_text	$config_text
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\config\db_text $config_text)
	{
		$this->config = $config;
		$this->config_text = $config_text;
	}

	/**
	 * Scheduled periods: theme, start and end in the time of the board (an empty end never comes), and
	 * whether they come back every year.
	 *
	 * @return array ID => period
	 */
	public function entries()
	{
		if ($this->entries === null)
		{
			$entries = json_decode((string) $this->config_text->get(self::CONFIG), true);
			$this->entries = is_array($entries) ? $entries : array();
		}

		return $this->entries;
	}

	/**
	 * Theme shown now, and until when.
	 *
	 * @param int|null $now
	 * @return array theme	ID of the theme
	 *				 entry	ID of the period that shows it, 0 for the usual theme
	 *				 end	End of this period, 0 for the usual theme
	 *				 next	Next time when a period starts or ends, 0 for none
	 */
	public function status($now = null)
	{
		$now = $now === null ? time() : $now;
		$this->settle($now);

		return $this->at($now);
	}

	/**
	 * Themes that the board will show, one after the other, if nothing changes until then.
	 *
	 * @param int $from
	 * @param int $to
	 * @return array List of theme, start and end
	 */
	public function forecast($from, $to)
	{
		$parts = array();

		while ($from < $to)
		{
			$status = $this->at($from);
			$end = $status['next'] ? min($status['next'], $to) : $to;
			$last = count($parts) - 1;

			if ($last >= 0 && $parts[$last]['theme'] === $status['theme'])
			{
				$parts[$last]['end'] = $end;
			}
			else
			{
				$parts[] = array('theme' => $status['theme'], 'start' => $from, 'end' => $end);
			}
			$from = $end;
		}

		return $parts;
	}

	/**
	 * Theme shown at a time, as status() gives it. Nothing is saved: a period without end that would have started
	 * by then counts as the usual theme.
	 *
	 * @param int $now
	 * @return array
	 */
	protected function at($now)
	{
		$status = array('theme' => (int) $this->config['bryxfr_theme_active'], 'entry' => 0, 'end' => 0, 'next' => 0);
		$started = $settled = 0;

		foreach ($this->entries() as $id => $entry)
		{
			$dates = $this->dates($entry, $now);
			if ($dates === null)
			{
				continue;
			}

			if (!$dates[1] && $dates[0] <= $now)
			{
				if (!$status['entry'] && $dates[0] >= $settled)
				{
					$status['theme'] = (int) $entry['theme'];
				}
				$settled = max($settled, $dates[0]);
				continue;
			}

			list($start, $end) = $dates;
			$change = $start <= $now ? $end : $start;
			$status['next'] = $status['next'] ? min($status['next'], $change) : $change;

			// The period that started last goes first; of two that started together, the shorter one
			if ($start <= $now && (!$status['entry'] || $start > $started || ($start === $started && $end < $status['end'])))
			{
				$started = $start;
				$status = array('theme' => (int) $entry['theme'], 'entry' => $id, 'end' => $end, 'next' => $status['next']);
			}
		}

		return $status;
	}

	/**
	 * Current or next dates of a period.
	 *
	 * @param array	$entry
	 * @param int	$now
	 * @return array|null Start and end (0 for none), or null when the period is over
	 */
	public function dates(array $entry, $now)
	{
		$years = $entry['yearly'] ? max(0, (int) gmdate('Y', $now) - (int) $entry['start'] - 2) : 0;

		do
		{
			$start = $this->timestamp($entry['start'], $years);
			$end = $entry['end'] !== '' ? $this->timestamp($entry['end'], $years) : 0;

			if (!$end || $end > $now)
			{
				return array($start, $end);
			}
			$years++;
		}
		while ($entry['yearly']);

		return null;
	}

	/**
	 * Adds a period, or changes one.
	 *
	 * @param int		$id		0 for a new one
	 * @param int		$theme
	 * @param string	$start	As the browser sends it; empty for now
	 * @param string	$end	Empty for none: the theme then becomes the usual one
	 * @param bool		$yearly
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	public function save($id, $theme, $start, $end, $yearly)
	{
		$now = time();

		if ($start === '' && $end === '')
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_NO_DATE');
		}

		if (($start !== '' && !$this->is_date($start)) || ($end !== '' && !$this->is_date($end)))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_DATE_INVALID');
		}

		if ($yearly && $end === '')
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_YEARLY_END');
		}

		$entry = array(
			'theme'		=> (int) $theme,
			'start'		=> $start !== '' ? $start : $this->local($now),
			'end'		=> $end,
			'yearly'	=> (bool) $yearly,
		);

		if ($end !== '' && $this->timestamp($end) <= $this->timestamp($entry['start']))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_ORDER');
		}

		if ($yearly && $this->timestamp($end) > $this->timestamp($entry['start'], 1))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_YEARLY_LONG');
		}

		if ($this->dates($entry, $now) === null)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_OVER_REFUSED');
		}

		$entries = $this->entries();
		if ($id && !isset($entries[$id]))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_NOT_FOUND');
		}

		if (!$id && count($entries) >= self::PERIODS_MAX)
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_LIMIT');
		}

		$entries[$id ?: ($entries ? max(array_keys($entries)) : 0) + 1] = $entry;
		$this->store($entries);
	}

	/**
	 * Deletes a period.
	 *
	 * @param int $id
	 * @return void
	 */
	public function delete($id)
	{
		$this->store(array_diff_key($this->entries(), array($id => 0)));
	}

	/**
	 * Deletes the periods of a theme.
	 *
	 * @param int $theme
	 * @return void
	 */
	public function delete_theme($theme)
	{
		$this->store(array_filter($this->entries(), function ($entry) use ($theme)
		{
			return (int) $entry['theme'] !== (int) $theme;
		}));
	}

	/**
	 * Time zone of the board.
	 *
	 * @return \DateTimeZone
	 */
	public function timezone()
	{
		try
		{
			return new \DateTimeZone($this->config['board_timezone']);
		}
		catch (\Exception $e)
		{
			return new \DateTimeZone('UTC');
		}
	}

	/**
	 * Date in the time of the board, as the fields of the form have it.
	 *
	 * @param int $timestamp
	 * @return string
	 */
	public function local($timestamp)
	{
		$date = new \DateTime('@' . $timestamp);

		return $date->setTimezone($this->timezone())->format(self::FORMAT);
	}

	/**
	 * Timestamp of a date typed in a date field, in the time of the board.
	 *
	 * @param string $date
	 * @return int
	 * @throws \InvalidArgumentException
	 */
	public function parse($date)
	{
		if (!$this->is_date($date))
		{
			throw new \InvalidArgumentException('ACP_BRYXFR_THEME_SCHEDULE_DATE_INVALID');
		}

		return $this->timestamp($date);
	}

	/**
	 * A period without end that has started makes its theme the usual one, and is done with.
	 *
	 * @param int $now
	 * @return void
	 */
	protected function settle($now)
	{
		$entries = $this->entries();
		$latest = 0;

		foreach ($entries as $id => $entry)
		{
			$start = $entry['end'] === '' ? $this->timestamp($entry['start']) : 0;
			if (!$start || $start > $now)
			{
				continue;
			}

			if ($start >= $latest)
			{
				$latest = $start;
				$theme = (int) $entry['theme'];
			}
			unset($entries[$id]);
		}

		if ($latest)
		{
			$this->config->set('bryxfr_theme_active', $theme);
			$this->store($entries);
		}
	}

	/**
	 * Whether a text is a date of the form.
	 *
	 * @param string $date
	 * @return bool
	 */
	protected function is_date($date)
	{
		$parsed = \DateTime::createFromFormat('!' . self::FORMAT, $date, new \DateTimeZone('UTC'));

		return $parsed && $parsed->format(self::FORMAT) === $date && (int) $date >= 2000 && (int) $date <= 2100;
	}

	/**
	 * Timestamp of a date of the board, some years later. The 29th of February becomes the 1st of March
	 * in the years that do not have it.
	 *
	 * @param string	$date
	 * @param int		$years
	 * @return int
	 */
	protected function timestamp($date, $years = 0)
	{
		$date = new \DateTime(((int) $date + $years) . substr($date, 4), $this->timezone());

		return $date->getTimestamp();
	}

	/**
	 * Saves the periods.
	 *
	 * @param array $entries
	 * @return void
	 */
	protected function store(array $entries)
	{
		$this->entries = $entries;
		$this->config_text->set(self::CONFIG, json_encode($entries));
	}
}
