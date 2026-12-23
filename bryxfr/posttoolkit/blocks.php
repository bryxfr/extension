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

			$xml = in_array($name, self::WHOLE, true)
				? Utils::removeTag($xml, $tag)
				: preg_replace('#<' . $tag . '(?: [^>]*)?>(?:<s>[^<]*</s>)?|(?:<e>[^<]*</e>)?</' . $tag . '>#', '', $xml);
		}

		return $xml;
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
			$block = preg_replace('#<([sei])>[^<]*</\1>|</?(?:LINK_TEXT|MENTION)[^>]*>|<br/>#', '', $document->saveXML($element));
			$blocks[] = preg_replace(array('#\s*(<[^>]*>)\s*#', '#\s+#'), array('$1', ' '), $block);
		}

		return $blocks;
	}
}
