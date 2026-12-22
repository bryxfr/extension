<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\history;

/**
 * Word by word comparison of two texts, as HTML with <del> and <ins>.
 *
 * The common start and end are set aside first, so that a small edit of a long post stays cheap. When the changed
 * part is still too long for a word comparison, it is compared line by line, then shown as replaced as a whole.
 */
class diff
{
	/** @var int Largest comparison table, in cells */
	const MAX_CELLS = 250000;

	/**
	 * Compares two texts.
	 *
	 * @param string $old Plain text (not escaped)
	 * @param string $new Plain text (not escaped)
	 * @return string HTML
	 */
	public function render($old, $new)
	{
		foreach (array('/(\s+)/u', '/(\n)/u') as $pattern)
		{
			$html = $this->compare(preg_split($pattern, $old, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY), preg_split($pattern, $new, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY));

			if ($html !== null)
			{
				return $html;
			}
		}

		return $this->wrap('del', $old) . $this->wrap('ins', $new);
	}

	/**
	 * Compares two lists of tokens.
	 *
	 * @param array $old
	 * @param array $new
	 * @return string|null HTML, null when the changed part is too long
	 */
	protected function compare(array $old, array $new)
	{
		$start = 0;
		while ($start < count($old) && $start < count($new) && $old[$start] === $new[$start])
		{
			$start++;
		}

		$end = 0;
		while ($end < count($old) - $start && $end < count($new) - $start && $old[count($old) - 1 - $end] === $new[count($new) - 1 - $end])
		{
			$end++;
		}

		$old_middle = array_slice($old, $start, count($old) - $start - $end);
		$new_middle = array_slice($new, $start, count($new) - $start - $end);

		if ((count($old_middle) + 1) * (count($new_middle) + 1) > self::MAX_CELLS)
		{
			return null;
		}

		return $this->escape(implode('', array_slice($old, 0, $start)))
			. $this->changes($old_middle, $new_middle)
			. $this->escape(implode('', array_slice($old, count($old) - $end)));
	}

	/**
	 * Longest common subsequence of two token lists, written as unchanged, deleted and inserted runs.
	 *
	 * @param array $old
	 * @param array $new
	 * @return string HTML
	 */
	protected function changes(array $old, array $new)
	{
		$n = count($old);
		$m = count($new);

		// lengths[i][j]: length of the common subsequence of old[i..] and new[j..].
		$lengths = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
		for ($i = $n - 1; $i >= 0; $i--)
		{
			for ($j = $m - 1; $j >= 0; $j--)
			{
				$lengths[$i][$j] = ($old[$i] === $new[$j]) ? $lengths[$i + 1][$j + 1] + 1 : max($lengths[$i + 1][$j], $lengths[$i][$j + 1]);
			}
		}

		$runs = array();
		$i = $j = 0;
		while ($i < $n || $j < $m)
		{
			if ($i < $n && $j < $m && $old[$i] === $new[$j])
			{
				$runs[] = array('same', $old[$i]);
				$i++;
				$j++;
			}
			else if ($i < $n && ($j === $m || $lengths[$i + 1][$j] >= $lengths[$i][$j + 1]))
			{
				$runs[] = array('del', $old[$i]);
				$i++;
			}
			else
			{
				$runs[] = array('ins', $new[$j]);
				$j++;
			}
		}

		return $this->join_runs($runs);
	}

	/**
	 * Joins consecutive tokens of the same kind into one HTML run.
	 *
	 * @param array $runs List of (kind, token)
	 * @return string
	 */
	protected function join_runs(array $runs)
	{
		$html = '';
		$kind = null;
		$text = '';

		foreach ($runs as list($run_kind, $token))
		{
			if ($run_kind !== $kind)
			{
				$html .= $this->wrap($kind, $text);
				$kind = $run_kind;
				$text = '';
			}

			$text .= $token;
		}

		return $html . $this->wrap($kind, $text);
	}

	/**
	 * Escaped text, in <del> or <ins> when it changed.
	 *
	 * @param string|null	$kind	same, del or ins
	 * @param string		$text
	 * @return string
	 */
	protected function wrap($kind, $text)
	{
		if ($text === '')
		{
			return '';
		}

		return ($kind === 'del' || $kind === 'ins') ? '<' . $kind . '>' . $this->escape($text) . '</' . $kind . '>' : $this->escape($text);
	}

	/**
	 * Escapes text for HTML.
	 *
	 * @param string $text
	 * @return string
	 */
	protected function escape($text)
	{
		return utf8_htmlspecialchars($text);
	}
}
