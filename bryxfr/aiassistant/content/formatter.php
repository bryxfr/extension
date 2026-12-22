<?php
/**
 *
 * AI Assistant. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\aiassistant\content;

/**
 * Turns an answer of the model, written in Markdown, into the BBCodes of phpBB.
 *
 * The answer is treated like the text of a stranger: BBCodes written by the model stay plain text, names are not turned
 * into mentions, and only links to this board, or to the web pages of a search, can be clicked.
 */
class formatter
{
	/** Invisible character that stops phpBB from reading what follows as a BBCode or a mention */
	const BREAK = "\u{2060}";

	/** BBCodes written by this class */
	const BBCODES = 'b|i|code|list|quote|url|\*';

	/** Web pages listed at most */
	const MAX_SOURCES = 8;

	/** @var array Code blocks kept aside while the text around them is read */
	protected $codes = array();

	/**
	 * Text with BBCodes.
	 *
	 * @param string $markdown
	 * @return string
	 */
	public function format($markdown)
	{
		$this->codes = array();

		$text = str_replace(array("\r\n", "\r"), "\n", $markdown);
		$text = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', $text);
		$text = preg_replace_callback('/^[ \t]*```[^\n]*\n(.*?)(?:\n[ \t]*```[ \t]*$|\z)/ms', array($this, 'keep_code'), $text);

		$blocks = array();

		foreach (explode("\n", $text) as $line)
		{
			$this->read_line($line, $blocks);
		}

		$output = array();
		foreach ($blocks as $block)
		{
			$output[] = $this->write_block($block);
		}

		return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $output)));
	}

	/**
	 * List of the web pages a text relies on.
	 *
	 * @param array		$sources	Title by address
	 * @param string	$title		Title of the list
	 * @return string Empty without any page
	 */
	public function sources(array $sources, $title)
	{
		if (!$sources)
		{
			return '';
		}

		$list = '';
		foreach (array_slice($sources, 0, self::MAX_SOURCES, true) as $url => $label)
		{
			$list .= "\n[*][url=" . $url . ']' . $this->escape(preg_replace('/\s+/u', ' ', $label)) . '[/url]';
		}

		return "\n\n[b]" . $title . "[/b]\n[list]" . $list . "\n[/list]";
	}

	/**
	 * Text without the BBCodes written by this class.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function strip($text)
	{
		return preg_replace('#\[/?(?:' . self::BBCODES . ')(?:=[^\]]*)?\]#', '', $text);
	}

	/**
	 * Puts a code block aside.
	 *
	 * @param array $match
	 * @return string Mark left in its place
	 */
	protected function keep_code(array $match)
	{
		$this->codes[] = preg_replace('#\[(?=/code\])#i', '[' . self::BREAK, $match[1]);

		return "\x02" . (count($this->codes) - 1) . "\x03";
	}

	/**
	 * Adds a line to the blocks: lists and quotes gather several lines.
	 *
	 * @param string	$line
	 * @param array		$blocks
	 * @return void
	 */
	protected function read_line($line, array &$blocks)
	{
		$type = 'text';
		$text = $line;

		if (preg_match('/^\s*(?:[-*_]\s*){3,}$/', $line))
		{
			return;
		}

		if (preg_match('/^\x02(\d+)\x03$/', trim($line), $match))
		{
			$type = 'code';
			$text = $match[1];
		}
		else if (preg_match('/^\s*#{1,6}\s+(.+?)\s*#*\s*$/u', $line, $match))
		{
			$type = 'title';
			$text = $match[1];
		}
		else if (preg_match('/^\s*[-*+•]\s+(.+)$/u', $line, $match))
		{
			$type = 'list';
			$text = $match[1];
		}
		else if (preg_match('/^\s*\d{1,3}[.)]\s+(.+)$/u', $line, $match))
		{
			$type = 'list=1';
			$text = $match[1];
		}
		else if (preg_match('/^\s*>\s?(.*)$/u', $line, $match))
		{
			$type = 'quote';
			$text = $match[1];
		}

		$last = count($blocks) - 1;

		if ($last >= 0 && $blocks[$last]['type'] === $type && in_array($type, array('list', 'list=1', 'quote'), true))
		{
			$blocks[$last]['lines'][] = $text;

			return;
		}

		$blocks[] = array('type' => $type, 'lines' => array($text));
	}

	/**
	 * Text of a block.
	 *
	 * @param array $block
	 * @return string
	 */
	protected function write_block(array $block)
	{
		if ($block['type'] === 'code')
		{
			return '[code]' . $this->codes[(int) $block['lines'][0]] . '[/code]';
		}

		$lines = array_map(array($this, 'write_line'), $block['lines']);

		switch ($block['type'])
		{
			case 'title':
				return '[b]' . self::strip($lines[0]) . '[/b]';

			case 'quote':
				return '[quote]' . implode("\n", $lines) . '[/quote]';

			case 'list':
			case 'list=1':
				return '[' . $block['type'] . "]\n[*]" . implode("\n[*]", $lines) . "\n[/list]";
		}

		return $lines[0];
	}

	/**
	 * Links, bold and italic of a line.
	 *
	 * @param string $line
	 * @return string
	 */
	protected function write_line($line)
	{
		$pattern = '#(\[[^\[\]\n]+\]\(\s*<?https?://[^\s()<>]+>?[^()\n]*\)|https?://[^\s<>\[\]"]+)#u';
		$output = '';

		foreach (preg_split($pattern, $line, -1, PREG_SPLIT_DELIM_CAPTURE) as $index => $part)
		{
			$output .= $index % 2 ? $this->write_link($part) : $this->escape($part);
		}

		$output = preg_replace('/`([^`\n]+)`/u', '$1', $output);
		$output = preg_replace('/(\*\*|__)(?=\S)(.+?)(?<=\S)\1/u', '[b]$2[/b]', $output);
		$output = preg_replace('/(?<![\p{L}\p{N}*])\*(?=[^\s*])([^*\n]+?)(?<=[^\s*])\*(?![\p{L}\p{N}*])/u', '[i]$1[/i]', $output);

		return $output;
	}

	/**
	 * A link: it can be clicked when it leads to this board.
	 *
	 * @param string $link Address, or Markdown link
	 * @return string
	 */
	protected function write_link($link)
	{
		$label = '';
		$url = $link;

		if (preg_match('#^\[([^\[\]]+)\]\(\s*<?(https?://[^\s()<>]+)#u', $link, $match))
		{
			list(, $label, $url) = $match;
		}

		$after = '';
		if ($label === '' && preg_match('/[.,;:!?)]+$/', $url, $match))
		{
			$after = $match[0];
			$url = substr($url, 0, -strlen($after));
		}

		if (strpos($url, generate_board_url() . '/') !== 0)
		{
			return ($label === '' ? $url : $this->escape($label)) . $after;
		}

		return $label === '' ? '[url]' . $url . '[/url]' . $after : '[url=' . $url . ']' . $this->escape($label) . '[/url]';
	}

	/**
	 * Text whose brackets and names phpBB does not read as BBCodes or mentions.
	 *
	 * @param string $text
	 * @return string
	 */
	protected function escape($text)
	{
		$text = preg_replace('#\[(?=/?[a-z*])#i', '[' . self::BREAK, $text);

		return preg_replace('/(?<![\p{L}\p{N}_])@(?=[\p{L}\p{N}_"])/u', '@' . self::BREAK, $text);
	}
}
