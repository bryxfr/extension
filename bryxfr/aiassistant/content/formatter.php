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

	/** Marks of the brackets of the BBCodes written by this class, and of the addresses kept aside, until the end of a line */
	const OPEN = "\x0e";
	const CLOSE = "\x0f";
	const ADDRESS = "\x04";

	/** Marks of the characters that are not formatting between backticks */
	const LITERALS = array('*' => "\x05", '_' => "\x06");

	/** Links of Markdown, whose address and title may hold parentheses, and addresses alone */
	const LINKS = '#\[([^\[\]\n]+)\]\(\s*<?(https?://(?:[^\s()<>\[\]]++|\([^\s()<>\[\]]*+\))++)>?(?:[^()\n]++|\([^()\n]*+\))*+\)|(https?://[^\s<>\[\]"]+)#u';

	/** Sign that could be read as the start of a mention: the name of a member may start with any character */
	const MENTION = '(?<![\p{L}\p{N}_])@(?=\S)';

	/** BBCodes written by this class */
	const BBCODES = 'b|i|code|list|quote|url|\*';

	/** Web pages listed at most */
	const MAX_SOURCES = 8;

	/** @var array Code blocks kept aside while the text around them is read */
	protected $codes = array();

	/** @var array Addresses kept aside while the text around them is changed */
	protected $addresses = array();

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

		// The lists of phpBB start at 1: when something stands between the steps, their numbers are written as text.
		$is_split = $blocks && max(array_column($blocks, 'number')) > 1;
		$output = array();

		foreach ($blocks as $block)
		{
			$output[] = $is_split && $block['type'] === 'list=1' ? $this->write_steps($block) : $this->write_block($block);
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
	 * Text whose codes show no BBCode that phpBB reads.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function break_codes($text)
	{
		return preg_replace_callback('#(?<=\[code\]).*?(?=\[/code\])#s', function ($match) {
			return preg_replace('#\[(?=/?[a-z*])#i', '[' . self::BREAK, $match[0]);
		}, $text);
	}

	/**
	 * Text without the BBCodes written by this class. Without its code, a name would become a mention.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function strip($text)
	{
		$text = preg_replace('#\[/?(?:' . self::BBCODES . ')(?:=[^\]]*)?\]#', '', $text);

		return preg_replace('/' . self::MENTION . '/u', '@' . self::BREAK, $text);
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
		$number = 0;

		if (preg_match('/^\s*(?:[-*_]\s*){3,}$/', $line))
		{
			return;
		}

		if (preg_match('/^\x02(\d+)\x03$/', trim($line), $match))
		{
			$type = 'code';
			$text = $match[1];
		}
		else if (preg_match('/^\s*#{1,6}\s+(.+?)(?:\s+#+)?\s*$/u', $line, $match))
		{
			$type = 'title';
			$text = $match[1];
		}
		else if (preg_match('/^\s*[-*+•]\s+(.+)$/u', $line, $match))
		{
			$type = 'list';
			$text = $match[1];
		}
		else if (preg_match('/^\s*(\d{1,3})[.)]\s+(.+)$/u', $line, $match))
		{
			$type = 'list=1';
			$number = (int) $match[1];
			$text = $match[2];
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

		$blocks[] = array('type' => $type, 'lines' => array($text), 'number' => $number);
	}

	/**
	 * Steps of a list that something interrupts, with their numbers.
	 *
	 * @param array $block
	 * @return string
	 */
	protected function write_steps(array $block)
	{
		$lines = array();

		foreach ($block['lines'] as $index => $line)
		{
			$lines[] = ($block['number'] + $index) . '. ' . $this->write_line($line);
		}

		return implode("\n", $lines);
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

		if ($block['type'] === 'title')
		{
			return '[b]' . $this->write_line($block['lines'][0], false) . '[/b]';
		}

		$lines = array_map(array($this, 'write_line'), $block['lines']);

		switch ($block['type'])
		{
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
	 * What the model wrote is only made harmless once the line is complete: a bracket and the name of a BBCode can come
	 * from two parts of the line that nothing separates any more.
	 *
	 * @param string	$line
	 * @param bool		$with_bbcodes	Whether the line keeps its links, bold and italic
	 * @return string
	 */
	protected function write_line($line, $with_bbcodes = true)
	{
		$this->addresses = array();

		$line = preg_replace_callback('/`([^`\n]+)`/u', function ($match) {
			return strpos($match[1], '://') === false ? strtr($match[1], self::LITERALS) : $match[1];
		}, $line);
		$line = preg_replace_callback(self::LINKS, array($this, 'write_link'), $line);
		$line = preg_replace('/(\*\*|__)(?=\S)(.+?)(?<=\S)\1/u', $this->tag('b') . '$2' . $this->tag('/b'), $line);
		$line = preg_replace('/(?<![\p{L}\p{N}*])\*(?=[^\s*])([^*\n]+?)(?<=[^\s*])\*(?![\p{L}\p{N}*])/u', $this->tag('i') . '$1' . $this->tag('/i'), $line);

		if (!$with_bbcodes)
		{
			$line = preg_replace('/' . self::OPEN . '[^' . self::CLOSE . ']*' . self::CLOSE . '/', '', $line);
		}

		$line = $this->escape(strtr($line, array_flip(self::LITERALS)));
		$line = strtr($line, array(self::OPEN => '[', self::CLOSE => ']'));

		return preg_replace_callback('/' . self::ADDRESS . '(\d+)' . self::ADDRESS . '/', function ($match) {
			return $this->addresses[(int) $match[1]];
		}, $line);
	}

	/**
	 * A link: it can be clicked when it leads to this board.
	 *
	 * @param array $match Whole link, label and address of a Markdown link, or address alone
	 * @return string
	 */
	protected function write_link(array $match)
	{
		$label = $match[1];
		$url = isset($match[3]) ? $match[3] : $match[2];
		$after = '';

		if ($label === '' && preg_match('/(?:[.,;:!?)*]|__)+$/', $url, $end))
		{
			$after = $end[0];
			$url = substr($url, 0, -strlen($after));
		}

		$is_board = strpos($url, generate_board_url() . '/') === 0;

		if ($label !== '')
		{
			return $is_board ? $this->tag('url=' . $this->keep_address($url)) . $label . $this->tag('/url') : $label;
		}

		$address = $this->keep_address($url);

		return ($is_board ? $this->tag('url') . $address . $this->tag('/url') : $address) . $after;
	}

	/**
	 * BBCode of this class, with the marks of its brackets.
	 *
	 * @param string $tag
	 * @return string
	 */
	protected function tag($tag)
	{
		return self::OPEN . $tag . self::CLOSE;
	}

	/**
	 * Puts an address aside, so that what follows does not change it. phpBB may end an address before its last character:
	 * its @ is written in the other way that addresses have.
	 *
	 * @param string $url
	 * @return string Mark left in its place
	 */
	protected function keep_address($url)
	{
		$this->addresses[] = preg_replace('/' . self::MENTION . '/u', '%40', $url);

		return self::ADDRESS . (count($this->addresses) - 1) . self::ADDRESS;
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

		return preg_replace('/' . self::MENTION . '/u', '@' . self::BREAK, $text);
	}
}
