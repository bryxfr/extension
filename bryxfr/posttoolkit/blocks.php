<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit;

use s9e\TextFormatter\Utils;

/**
 * Blocks of the BBCodes in a parsed text (text formatter XML).
 */
class blocks
{
	/** @var array BBCodes taken out with their content: a line, and the words that their author kept out of sight */
	const WHOLE = array('hidden', 'hr', 'spoiler');

	/** @var array BBCodes whose content is left as it is written */
	const AS_WRITTEN = array('icode', 'kbd', 'noparse');

	/**
	 * Text without some BBCodes. Their words stay in it, except those of the BBCodes taken out whole.
	 *
	 * @param string	$xml
	 * @param array		$names
	 * @return string
	 */
	public static function without($xml, array $names)
	{
		foreach ($names as $name)
		{
			$tag = strtoupper($name);

			if (in_array($name, self::WHOLE, true))
			{
				$xml = Utils::removeTag($xml, $tag);
				continue;
			}

			// Out of its block, a content shown as written would become BBCodes
			if (in_array($name, self::AS_WRITTEN, true))
			{
				$xml = preg_replace_callback('#<' . $tag . '>(?:<s>[^<]*</s>)?\K.*?(?=(?:<e>[^<]*</e>)?</' . $tag . '>)#s', function ($match) {
					return self::plain($match[0]);
				}, $xml) ?? $xml;
			}

			// The cells of a table stay apart
			$separator = in_array($name, array('th', 'td'), true) ? ' ' : '';
			$xml = preg_replace(array('#<' . $tag . '(?: [^>]*)?>(?:<s>[^<]*</s>)?#', '#(?:<e>[^<]*</e>)?</' . $tag . '>#'), array($separator, ''), $xml);
		}

		return $xml;
	}

	/**
	 * Text that phpBB does not read as BBCodes: an invisible word joiner follows the brackets that would open or close one.
	 *
	 * @param string $xml
	 * @return string
	 */
	public static function plain($xml)
	{
		return preg_replace('#\[(?=/?[a-z*])#i', "[\u{2060}", $xml);
	}

	/**
	 * Whether a tag of a BBCode stayed in a text as words, outside of the BBCodes whose content is left as it is written. A
	 * closing tag only counts with a block of this BBCode, which then ended before its author wanted.
	 *
	 * @param string $xml
	 * @param string $name
	 * @return bool
	 */
	public static function is_text($xml, $name)
	{
		$closing = strpos($xml, '<' . strtoupper($name)) !== false ? '/?' : '';
		$tag = '#\[' . $closing . $name . '\b[^\]]*\]#i';

		if (!preg_match($tag, $xml))
		{
			return false;
		}

		$document = new \DOMDocument();
		$document->loadXML($xml, LIBXML_NONET | LIBXML_PARSEHUGE);
		$xpath = new \DOMXPath($document);
		$written = implode(' or ', array_map(function ($code) {
			return 'ancestor::' . strtoupper($code);
		}, array_merge(array('code'), self::AS_WRITTEN)));

		foreach ($xpath->query('//text()[not(parent::s or parent::e or ' . $written . ')]') as $text)
		{
			if (preg_match($tag, $text->nodeValue))
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Blocks of a BBCode in a text, without what an editor may write another way: tags, spaces and new lines, and the text
	 * phpBB shows for a link. Mentions are left out too, as they follow the permission of the member who writes.
	 *
	 * @param string $xml
	 * @param string $name
	 * @return array
	 */
	public static function find($xml, $name)
	{
		$document = new \DOMDocument();
		$document->loadXML($xml, LIBXML_NONET | LIBXML_PARSEHUGE);
		$blocks = array();

		foreach ($document->getElementsByTagName(strtoupper($name)) as $element)
		{
			// The quotation marks of a mention are plain text until the message is saved
			$block = str_replace('<i>"</i>', '"', $document->saveXML($element));
			$block = preg_replace('#<([sei])>[^<]*</\1>|</?(?:LINK_TEXT|MENTION)[^>]*>|<br/>#', '', $block);

			// phpBB numbers the attachments again when one of them is added or deleted
			$block = preg_replace('#(<ATTACHMENT [^>]*?) index="\d+"#', '$1', $block);

			// #f00 becomes #ff0000 in the visual editor, and the second of two spaces a no-break space
			$block = preg_replace('~="#(\w)(\w)(\w)"~', '="#$1$1$2$2$3$3"', $block);
			$blocks[] = preg_replace(array('#\s*(<[^>]*>)\s*#u', '#\s+#u'), array('$1', ' '), $block);
		}

		return $blocks;
	}
}
