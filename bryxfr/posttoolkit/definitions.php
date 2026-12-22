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

/**
 * The BBCodes of the box, written for the text formatter of phpBB.
 *
 * Attributes only take values from fixed lists, colours or plain text: no free style, no address, no script.
 * Texts shown by the templates come from the language files through L_ parameters of the renderer.
 */
class definitions
{
	/** @var array Toolbar groups, in their order */
	const GROUPS = array('text', 'layout', 'blocks');

	/**
	 * Every BBCode: usage, template, toolbar group, text inserted by the toolbar, and whether its content is
	 * left as it is (no BBCode, smiley or link inside).
	 *
	 * @return array
	 */
	public static function all()
	{
		return array(
			's'			=> array('text', '[s]{TEXT}[/s]', '<s>{TEXT}</s>', array('[s]', '[/s]')),
			'strike'	=> array('', '[strike]{TEXT}[/strike]', '<s>{TEXT}</s>', array()),
			'sub'		=> array('text', '[sub]{TEXT}[/sub]', '<sub>{TEXT}</sub>', array('[sub]', '[/sub]')),
			'sup'		=> array('text', '[sup]{TEXT}[/sup]', '<sup>{TEXT}</sup>', array('[sup]', '[/sup]')),
			'highlight'	=> array('text', '[highlight]{TEXT}[/highlight]', '<mark class="ptk-mark">{TEXT}</mark>', array('[highlight]', '[/highlight]')),
			'bgcolor'	=> array('text', '[bgcolor={COLOR}]{TEXT}[/bgcolor]', '<span class="ptk-bgcolor" style="background-color:{COLOR}">{TEXT}</span>', array('[bgcolor=#ffff66]', '[/bgcolor]')),
			'font'		=> array('text', '[font={CHOICE=Arial,Arial Black,Comic Sans MS,Courier New,Georgia,Impact,Tahoma,Times New Roman,Trebuchet MS,Verdana}]{TEXT}[/font]', '<span style="font-family:{CHOICE}">{TEXT}</span>', array('[font=Georgia]', '[/font]')),
			'fx'		=> array('text', '[fx={CHOICE=glow,shadow,outline,blur,fade,fliph,flipv}]{TEXT}[/fx]', '<span class="ptk-fx ptk-fx-{CHOICE}">{TEXT}</span>', array('[fx=glow]', '[/fx]')),
			'icode'		=> array('text', '[icode]{TEXT}[/icode]', '<code class="ptk-icode">{TEXT}</code>', array('[icode]', '[/icode]'), true),
			'kbd'		=> array('text', '[kbd]{TEXT}[/kbd]', '<kbd class="ptk-kbd">{TEXT}</kbd>', array('[kbd]', '[/kbd]'), true),
			'abbr'		=> array('text', '[abbr={TEXT1}]{TEXT2}[/abbr]', '<abbr class="ptk-abbr" title="{TEXT1}">{TEXT2}</abbr>', array('[abbr=]', '[/abbr]')),

			'h1'		=> array('layout', '[h1]{TEXT}[/h1]', '<h3 class="ptk-h ptk-h1">{TEXT}</h3>', array('[h1]', '[/h1]')),
			'h2'		=> array('layout', '[h2]{TEXT}[/h2]', '<h4 class="ptk-h ptk-h2">{TEXT}</h4>', array('[h2]', '[/h2]')),
			'h3'		=> array('layout', '[h3]{TEXT}[/h3]', '<h5 class="ptk-h ptk-h3">{TEXT}</h5>', array('[h3]', '[/h3]')),
			'align'		=> array('layout', '[align={CHOICE=left,center,right,justify}]{TEXT}[/align]', '<div style="text-align:{CHOICE}">{TEXT}</div>', array('[align=center]', '[/align]')),
			'float'		=> array('layout', '[float={CHOICE=left,right}]{TEXT}[/float]', '<div class="ptk-float ptk-float-{CHOICE}">{TEXT}</div>', array('[float=left]', '[/float]')),
			'indent'	=> array('layout', '[indent]{TEXT}[/indent]', '<div class="ptk-indent">{TEXT}</div>', array('[indent]', '[/indent]')),
			'dir'		=> array('layout', '[dir={CHOICE=ltr,rtl}]{TEXT}[/dir]', '<div dir="{CHOICE}">{TEXT}</div>', array('[dir=rtl]', '[/dir]')),
			'scroll'	=> array('layout', '[scroll={CHOICE=left,up}]{TEXT}[/scroll]', '<div class="ptk-scroll ptk-scroll-{CHOICE}"><div class="ptk-scroll-inner">{TEXT}</div></div>', array('[scroll=left]', '[/scroll]')),
			'hr'		=> array('layout', '[hr]', '<hr class="ptk-hr"/>', array('[hr]', '')),

			'box'		=> array('blocks', '[box={CHOICE=info,success,warning,error}]{TEXT}[/box]', '<div class="ptk-box ptk-box-{CHOICE}">{TEXT}</div>', array('[box=info]', '[/box]')),
			'spoiler'	=> array('blocks', '[spoiler={TEXT1?}]{TEXT2}[/spoiler]', '<details class="ptk-spoiler"><summary><xsl:choose><xsl:when test="@spoiler">{TEXT1}</xsl:when><xsl:otherwise><xsl:value-of select="$L_BRYXFR_POSTTOOLKIT_SPOILER"/></xsl:otherwise></xsl:choose></summary><div class="ptk-spoiler-content">{TEXT2}</div></details>', array('[spoiler]', '[/spoiler]')),
			'hidden'	=> array('blocks', '[hidden]{TEXT}[/hidden]', '<xsl:choose><xsl:when test="$S_REGISTERED_USER and not($S_IS_BOT)"><div class="ptk-hidden"><div class="ptk-title"><xsl:value-of select="$L_BRYXFR_POSTTOOLKIT_HIDDEN"/></div>{TEXT}</div></xsl:when><xsl:otherwise><div class="ptk-hidden ptk-hidden-locked"><xsl:value-of select="$L_BRYXFR_POSTTOOLKIT_HIDDEN_LOCKED"/></div></xsl:otherwise></xsl:choose>', array('[hidden]', '[/hidden]')),
			'offtopic'	=> array('blocks', '[offtopic]{TEXT}[/offtopic]', '<div class="ptk-offtopic"><div class="ptk-title"><xsl:value-of select="$L_BRYXFR_POSTTOOLKIT_OFFTOPIC"/></div>{TEXT}</div>', array('[offtopic]', '[/offtopic]')),
			'mod'		=> array('blocks', '[mod={TEXT1?}]{TEXT2}[/mod]', '<div class="ptk-mod"><div class="ptk-title"><xsl:value-of select="$L_BRYXFR_POSTTOOLKIT_MOD"/><xsl:if test="@mod"> – {TEXT1}</xsl:if></div>{TEXT2}</div>', array('[mod]', '[/mod]')),
			'table'		=> array('blocks', '[table]{TEXT}[/table]', '<div class="ptk-table-wrap"><table class="ptk-table">{TEXT}</table></div>', array("[table]\n[tr][th] [/th][th] [/th][/tr]\n[tr][td] [/td][td] [/td][/tr]\n[/table]", '')),
			'tr'		=> array('', '[tr]{TEXT}[/tr]', '<tr>{TEXT}</tr>', array()),
			'th'		=> array('', '[th]{TEXT}[/th]', '<th>{TEXT}</th>', array()),
			'td'		=> array('', '[td]{TEXT}[/td]', '<td>{TEXT}</td>', array()),
			'noparse'	=> array('blocks', '[noparse]{TEXT}[/noparse]', '{TEXT}', array('[noparse]', '[/noparse]'), true),
		);
	}

	/**
	 * BBCodes shown in the ACP and the toolbar: the table parts follow [table], [strike] follows [s].
	 *
	 * @return array
	 */
	public static function main()
	{
		return array_filter(self::all(), function ($definition) {
			return $definition[0] !== '';
		});
	}

	/**
	 * BBCodes that go with another one and share its settings.
	 *
	 * @param string $name
	 * @return string
	 */
	public static function owner($name)
	{
		if ($name === 'strike')
		{
			return 's';
		}

		return in_array($name, array('tr', 'th', 'td'), true) ? 'table' : $name;
	}
}
