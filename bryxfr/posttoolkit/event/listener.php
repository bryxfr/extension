<?php
/**
 *
 * Post Toolkit. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\posttoolkit\event;

use bryxfr\posttoolkit\definitions;
use bryxfr\posttoolkit\editor;
use bryxfr\posttoolkit\settings;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds the BBCodes to the text formatter, applies the settings when posting, shows the toolbar, and keeps hidden
 * content away from guests and bots.
 */
class listener implements EventSubscriberInterface
{
	/** @var settings */
	protected $settings;

	/** @var editor */
	protected $editor;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var EventDispatcherInterface */
	protected $dispatcher;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var array|null Groups of the current user */
	protected $group_ids;

	/**
	 * Constructor
	 *
	 * @param settings							$settings
	 * @param editor							$editor
	 * @param \phpbb\auth\auth					$auth
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\db\driver\driver_interface	$db
	 * @param EventDispatcherInterface			$dispatcher
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param string							$root_path
	 * @param string							$php_ext
	 */
	public function __construct(settings $settings, editor $editor, \phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\db\driver\driver_interface $db, EventDispatcherInterface $dispatcher, \phpbb\template\template $template, \phpbb\user $user, $root_path, $php_ext)
	{
		$this->settings = $settings;
		$this->editor = $editor;
		$this->auth = $auth;
		$this->config = $config;
		$this->helper = $helper;
		$this->db = $db;
		$this->dispatcher = $dispatcher;
		$this->template = $template;
		$this->user = $user;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Events listened to.
	 *
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup'							=> 'load_language',
			'core.text_formatter_s9e_configure_after'	=> 'add_bbcodes',
			'core.text_formatter_s9e_parser_setup'		=> 'apply_settings',
			'core.posting_modify_template_vars'			=> 'show_toolbar',
			'core.ucp_pm_compose_template'				=> 'show_toolbar',
			'core.decode_message_before'				=> 'strip_hidden_from_text',
			'core.search_native_index_before'			=> 'strip_hidden_from_index',
			'core.viewtopic_modify_post_data'			=> 'strip_hidden_attachments',
		);
	}

	/**
	 * Texts of the BBCodes, used by the renderer on every page that shows posts.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function load_language($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = array(
			'ext_name'	=> 'bryxfr/posttoolkit',
			'lang_set'	=> 'common',
		);
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	 * Adds the BBCodes, except those the board already has under the same name.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function add_bbcodes($event)
	{
		/** @var \s9e\TextFormatter\Configurator $configurator */
		$configurator = $event['configurator'];

		foreach (definitions::all() as $name => $definition)
		{
			$tag = strtoupper($name);
			if (isset($configurator->BBCodes[$tag]) || isset($configurator->tags[$tag]))
			{
				continue;
			}

			$configurator->BBCodes->addCustom($definition[1], $definition[2]);

			if (!empty($definition[4]))
			{
				$configurator->tags[$tag]->rules->ignoreTags();
			}
		}

		// Rows only in tables, cells only in rows, and no stray text between them
		$parents = array('TR' => 'TABLE', 'TH' => 'TR', 'TD' => 'TR');
		foreach ($parents as $tag => $parent)
		{
			if (isset($configurator->tags[$tag]) && isset($configurator->tags[$parent]))
			{
				$configurator->tags[$tag]->rules->requireParent($parent);
				$configurator->tags[$tag]->rules->ignoreSurroundingWhitespace();
			}
		}

		foreach (array('TABLE', 'TR') as $tag)
		{
			if (isset($configurator->tags[$tag]))
			{
				$configurator->tags[$tag]->rules->ignoreText();
			}
		}
	}

	/**
	 * Turns off, for the current user, the BBCodes hidden in the ACP or kept for other groups.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function apply_settings($event)
	{
		$taken = null;

		foreach (array_keys(definitions::all()) as $name)
		{
			if ($this->settings->allowed($name, $this->group_ids()))
			{
				continue;
			}

			// A BBCode of the board with the same name is not ours to turn off
			if ($taken === null)
			{
				$taken = $this->board_bbcodes();
			}

			if (!in_array($name, $taken, true))
			{
				$event['parser']->disable_bbcode($name);
			}
		}
	}

	/**
	 * Toolbar, WYSIWYG editor and live preview in the editor of posts and private messages.
	 *
	 * @return void
	 */
	public function show_toolbar()
	{
		$taken = $this->board_bbcodes();
		$group_ids = $this->group_ids();
		$codes = array();

		foreach (definitions::GROUPS as $group)
		{
			$this->template->assign_block_vars('bryxfr_posttoolkit_groups', array(
				'NAME'	=> $group,
			));

			foreach (definitions::main() as $name => $definition)
			{
				if ($definition[0] === $group && !in_array($name, $taken, true) && $this->settings->allowed($name, $group_ids))
				{
					$this->template->assign_block_vars('bryxfr_posttoolkit_groups.codes', array(
						'NAME'	=> $name,
						'OPEN'	=> $definition[3][0],
						'CLOSE'	=> $definition[3][1],
					));

					$codes[] = array(
						'name'	=> $name,
						'group'	=> $group,
						'label'	=> $this->user->lang('BRYXFR_POSTTOOLKIT_LABEL_' . strtoupper($name)),
						'open'	=> $definition[3][0],
						'close'	=> $definition[3][1],
					);
				}
			}
		}

		$editor = '';
		if ($this->config['bryxfr_posttoolkit_editor'])
		{
			$known = array_diff(array_keys(definitions::all()), $taken);
			$editor = json_encode($this->editor->settings($codes, $known));
		}

		$this->template->assign_vars(array(
			'S_BRYXFR_POSTTOOLKIT'			=> true,
			'S_BRYXFR_POSTTOOLKIT_PREVIEW'	=> (bool) $this->config['bryxfr_posttoolkit_preview'],
			'BRYXFR_POSTTOOLKIT_EDITOR'		=> $editor,
			'U_BRYXFR_POSTTOOLKIT_PREVIEW'	=> $this->helper->route('bryxfr_posttoolkit_preview', array('hash' => generate_link_hash('bryxfr_posttoolkit_preview'))),
		));
	}

	/**
	 * Guests and bots never get hidden content in a text to edit or to quote.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function strip_hidden_from_text($event)
	{
		if (!$this->sees_hidden() && strpos($event['message_text'], '<HIDDEN>') !== false)
		{
			$event['message_text'] = self::strip_hidden($event['message_text']);
		}
	}

	/**
	 * The search index of phpBB never holds words that only appear in hidden content.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function strip_hidden_from_index($event)
	{
		if (strpos($event['message'], '<HIDDEN>') === false)
		{
			return;
		}

		$error = false;
		$search = new \phpbb\search\fulltext_native($error, $this->root_path, $this->php_ext, $this->auth, $this->config, $this->db, $this->user, $this->dispatcher);
		$split = $search->split_message(self::strip_hidden($event['message']));

		$words = $event['words'];
		if ($event['mode'] === 'edit')
		{
			$current = array_keys($event['cur_words']['post']);
			$words['add']['post'] = array_diff($split, $current);
			$words['del']['post'] = array_diff($current, $split);
		}
		else
		{
			$words['add']['post'] = $split;
		}
		$event['words'] = $words;
	}

	/**
	 * For guests and bots, posts whose hidden content holds attachments show none of their attachments.
	 *
	 * @param \phpbb\event\data $event
	 * @return void
	 */
	public function strip_hidden_attachments($event)
	{
		if ($this->sees_hidden() || !$event['attachments'])
		{
			return;
		}

		$attachments = $event['attachments'];
		$rowset = $event['rowset'];

		foreach (array_keys($attachments) as $post_id)
		{
			if (isset($rowset[$post_id]) && preg_match('#<HIDDEN>(?:(?!</HIDDEN>).)*<ATTACHMENT #s', $rowset[$post_id]['post_text']))
			{
				unset($attachments[$post_id]);
				$rowset[$post_id]['post_attachment'] = 0;
			}
		}

		$event['attachments'] = $attachments;
		$event['rowset'] = $rowset;
	}

	/**
	 * Removes hidden content, inner blocks first, from text formatter XML.
	 *
	 * @param string $xml
	 * @return string
	 */
	public static function strip_hidden($xml)
	{
		do
		{
			$xml = preg_replace('#<HIDDEN>(?:(?!<HIDDEN>).)*?</HIDDEN>#s', '', $xml, -1, $count);
		}
		while ($count);

		return $xml;
	}

	/**
	 * Whether the current user may see hidden content: registered members who are not bots.
	 *
	 * @return bool
	 */
	protected function sees_hidden()
	{
		return !empty($this->user->data['is_registered']) && empty($this->user->data['is_bot']);
	}

	/**
	 * Groups of the current user.
	 *
	 * @return array
	 */
	protected function group_ids()
	{
		if ($this->group_ids === null)
		{
			$this->group_ids = array((int) $this->user->data['group_id']);

			if ($this->user->data['user_id'] != ANONYMOUS)
			{
				$sql = 'SELECT group_id
					FROM ' . USER_GROUP_TABLE . '
					WHERE user_id = ' . (int) $this->user->data['user_id'] . '
						AND user_pending = 0';
				$result = $this->db->sql_query($sql);
				while ($row = $this->db->sql_fetchrow($result))
				{
					$this->group_ids[] = (int) $row['group_id'];
				}
				$this->db->sql_freeresult($result);
			}
		}

		return $this->group_ids;
	}

	/**
	 * Names of the custom BBCodes of the board, which take precedence over those of the box.
	 *
	 * @return array
	 */
	protected function board_bbcodes()
	{
		$names = array();

		$sql = 'SELECT bbcode_tag
			FROM ' . BBCODES_TABLE;
		$result = $this->db->sql_query($sql, 3600);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$names[] = strtolower(rtrim($row['bbcode_tag'], '='));
		}
		$this->db->sql_freeresult($result);

		return $names;
	}
}
