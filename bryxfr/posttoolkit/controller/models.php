<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\controller;

use bryxfr\posttoolkit\models\catalog;
use bryxfr\posttoolkit\models\variables;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Gives the text of a template when it is inserted, after checking the same rights as the editor.
 */
class models extends base
{
	/** @var catalog */
	protected $catalog;

	/** @var variables */
	protected $variables;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/**
	 * Constructor
	 *
	 * @param catalog							$catalog
	 * @param variables							$variables
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\language\language			$language
	 * @param \phpbb\request\request_interface	$request
	 */
	public function __construct(catalog $catalog, variables $variables, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\language\language $language, \phpbb\request\request_interface $request)
	{
		$this->catalog = $catalog;
		$this->variables = $variables;
		$this->auth = $auth;
		$this->config = $config;
		$this->language = $language;
		$this->request = $request;
	}

	/**
	 * Text of a template, with its variables replaced, once the rights of the member are checked again.
	 *
	 * @param int $model_id
	 * @return JsonResponse
	 */
	public function content($model_id)
	{
		$this->language->add_lang('models', 'bryxfr/posttoolkit');

		$forum_id = $this->request->variable('f', 0);

		if (!$this->config['bryxfr_posttoolkit_models_enabled'] || !self::allowed($this->auth, $forum_id))
		{
			return $this->error('NOT_AUTHORISED', 403);
		}

		$visible = $this->catalog->visible($forum_id);
		$model = isset($visible[(int) $model_id]) ? $this->catalog->get($model_id) : null;

		if ($model === null)
		{
			return $this->error('BRYXFR_POSTTOOLKIT_MODELS_NOT_FOUND', 404);
		}

		$values = $this->variables->values($forum_id, $this->request->variable('t', 0), $this->request->variable('p', 0), $this->request->variable('u', 0));

		$escaped = str_replace(array('\\', '&quot;'), array('\\\\', '\\&quot;'), $values);

		// A title or a name in the attribute of a BBCode, as in [spoiler="About {TOPIC_TITLE}"] or [spoiler={TOPIC_TITLE}],
		// cannot end it
		$pattern = '#(=&quot;)((?:(?!&quot;).)*&quot;)(?=[\]\s])|(\[[a-z][a-z0-9_-]*=)([^\]\'"=&]*\{[A-Z_]+\}[^\]\'"=&]*)(?=\])|\{[A-Z_]+\}#is';
		$text = preg_replace_callback($pattern, function ($match) use ($values, $escaped) {
			if (!empty($match[1]))
			{
				return $match[1] . strtr($match[2], $escaped);
			}

			if (empty($match[3]))
			{
				return strtr($match[0], $values);
			}

			$value = strtr($match[4], $values);

			return $match[3] . (preg_match('#[\]\s\\\\\']|&quot;#', $value) ? '&quot;' . strtr($match[4], $escaped) . '&quot;' : $value);
		}, $model['model_content']);

		return new JsonResponse(array(
			'title'		=> self::typed($model['model_title']),
			'content'	=> self::typed($text),
		));
	}

	/**
	 * A saved text as it was typed, with its emojis, which phpBB saves as entities.
	 *
	 * @param string $text
	 * @return string
	 */
	protected static function typed($text)
	{
		return htmlspecialchars_decode(utf8_decode_ncr($text), ENT_COMPAT);
	}

	/**
	 * Whether the current user may insert templates in this forum, or in private messages for forum 0.
	 *
	 * @param \phpbb\auth\auth	$auth
	 * @param int				$forum_id
	 * @return bool
	 */
	public static function allowed(\phpbb\auth\auth $auth, $forum_id)
	{
		if ($forum_id)
		{
			return $auth->acl_get('f_read', (int) $forum_id) && $auth->acl_get('f_bryxfr_posttoolkit_models', (int) $forum_id);
		}

		return $auth->acl_get('u_sendpm') && $auth->acl_get('u_bryxfr_posttoolkit_models_pm');
	}
}
