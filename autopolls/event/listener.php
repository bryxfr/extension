<?php

namespace bryxfr\autopolls\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Sondage automatique des nouveaux sujets des forums choisis.
 *
 * Permissions (issue #6) : le sondage est une propriété du forum, réglée par un administrateur (a_board) ; il est créé
 * pour tout nouveau sujet de ces forums, que l'auteur ait ou non la permission f_poll. f_poll ne régit que les sondages
 * manuels, dont la saisie est retirée dans ces forums (protect_poll_request()). Le vote (f_vote), le changement de vote
 * (f_votechg et l'option du modèle) et la modération restent ceux de phpBB. À l'édition du premier message, le sondage
 * enregistré, automatique ou manuel antérieur à l'activation, est remis tel quel : votes conservés, aucun ajout,
 * changement ni suppression par la requête.
 *
 * Les clés de configuration hs_feature_autopolls_* et hs_autopolls_forum_options sont gardées : elles sont partagées
 * avec le module autopolls de la plateforme bryxfr/phpbb, et les renommer obligerait à une migration sur chaque forum.
 */
class listener implements EventSubscriberInterface
{
	public const FORUM_OPTIONS = 'hs_autopolls_forum_options';
	protected $config;
	protected $config_text;
	protected $db;
	protected $root_path;
	protected $php_ext;
	protected $request;

	public function __construct(\phpbb\config\config $config, \phpbb\config\db_text $config_text, \phpbb\db\driver\driver_interface $db, $root_path, $php_ext, \phpbb\request\request_interface $request)
	{
		$this->config = $config;
		$this->config_text = $config_text;
		$this->db = $db;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
		$this->request = $request;
	}

	/** Choix d'un texte : un par ligne, lignes vides ignorées. */
	public static function lines(string $text): array
	{
		return array_values(array_filter(array_map('trim', preg_split('/\R/u', trim($text))), static function (string $line): bool
		{
			return $line !== '';
		}));
	}

	public static function forum_options(\phpbb\config\db_text $config_text): array
	{
		return (array) json_decode((string) $config_text->get(self::FORUM_OPTIONS), true);
	}

	protected function options(int $forum_id): array
	{
		$options = self::forum_options($this->config_text);
		return self::lines((string) ($options[$forum_id] ?? $this->config_text->get('hs_feature_autopolls_options')));
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.posting_modify_post_data' => 'protect_poll_request',
			'core.posting_modify_submission_errors' => 'validate_automatic_poll',
			'core.modify_submit_post_data' => 'protect_automatic_poll',
			'core.posting_modify_template_vars' => 'hide_poll_editor',
		);
	}

	public function protect_poll_request($event)
	{
		if (empty($this->config['hs_feature_autopolls_enabled'])
			|| !$this->is_enabled_for_forum((int) $event['forum_id'])
			|| !in_array($event['mode'], array('post', 'edit'), true))
		{
			return;
		}

		// posting.php can delete a poll and its votes before submit_post() runs.
		// Discard poll input before that deletion and native poll validation.
		foreach (array('poll_delete', 'poll_title', 'poll_option_text', 'poll_length', 'poll_max_options', 'poll_vote_change') as $field)
		{
			$this->request->overwrite($field, null, \phpbb\request\request_interface::POST);
			$this->request->overwrite($field, null, \phpbb\request\request_interface::REQUEST);
		}
	}

	public function hide_poll_editor($event)
	{
		if (empty($this->config['hs_feature_autopolls_enabled']) || !$this->is_enabled_for_forum((int) $event['forum_id']))
		{
			return;
		}

		if ($event['mode'] === 'post' || $event['mode'] === 'edit')
		{
			$page_data = $event['page_data'];
			$page_data['S_SHOW_POLL_BOX'] = false;
			$page_data['S_POLL_DELETE'] = false;
			if ($event['mode'] === 'post')
			{
				global $language;
				if ($language instanceof \phpbb\language\language)
				{
					$language->add_lang('acp_autopolls', 'bryxfr/autopolls');
				}
				$page_data['AUTOPOLLS_CHOICES'] = array_map(static function (string $choice): string
				{
					return html_entity_decode($choice, ENT_QUOTES, 'UTF-8');
				}, $this->options((int) $event['forum_id']));
			}
			$event['page_data'] = $page_data;
		}
	}

	public function protect_automatic_poll($event)
	{
		if (empty($this->config['hs_feature_autopolls_enabled']))
		{
			return;
		}

		$data = $event['data'];
		if (!$this->is_enabled_for_forum((int) $data['forum_id']))
		{
			return;
		}

		if ($event['mode'] === 'edit')
		{
			$poll = $this->get_stored_poll($data);
			// Restore the persisted poll (or enforce the absence of one) so a
			// forged request cannot add, change or delete poll data.
			$event['poll'] = $poll !== null ? $poll : array();
			return;
		}

		if ($event['mode'] !== 'post')
		{
			return;
		}

		[$poll, $warnings] = $this->build_poll((int) $data['forum_id'], (string) $event['subject'], $data);
		// Sondage refusé par phpBB : la publication est déjà bloquée par validate_automatic_poll() ; jamais de
		// données invalides enregistrées.
		if ($poll === null || $warnings)
		{
			return;
		}
		$event['poll'] = $poll;
	}

	/**
	 * Nouveau sujet d'un forum à sondage automatique : un sondage que phpBB refuserait (titre, nombre de choix…)
	 * bloque la publication avec un message explicite, au lieu d'un sujet publié silencieusement sans sondage.
	 */
	public function validate_automatic_poll($event)
	{
		if (empty($this->config['hs_feature_autopolls_enabled']) || $event['mode'] !== 'post'
			|| !$this->is_enabled_for_forum((int) $event['forum_id']))
		{
			return;
		}

		$post_data = $event['post_data'];
		[$poll, $warnings] = $this->build_poll((int) $event['forum_id'], (string) ($post_data['post_subject'] ?? ''), $post_data);
		if ($poll === null || !$warnings)
		{
			return;
		}

		global $language;
		if ($language instanceof \phpbb\language\language)
		{
			$language->add_lang('acp_autopolls', 'bryxfr/autopolls');
		}

		$error = $event['error'];
		$error[] = ($language instanceof \phpbb\language\language) ? $language->lang('AUTOPOLLS_POLL_REFUSED') : 'AUTOPOLLS_POLL_REFUSED';
		$event['error'] = array_merge($error, $warnings);
	}

	/**
	 * Sondage automatique d'un forum, analysé par phpBB (parse_poll) : array(sondage, messages de refus), ou
	 * array(null, array()) si le forum n'a pas au moins deux choix.
	 */
	protected function build_poll(int $forum_id, string $subject, array $data): array
	{
		$options = $this->options($forum_id);
		if (count($options) < 2)
		{
			return array(null, array());
		}

		if (!function_exists('truncate_string'))
		{
			include_once $this->root_path . 'includes/functions_content.' . $this->php_ext;
		}

		return self::parse_poll($options, self::poll_title($subject), max(0, (int) ($this->config['hs_feature_autopolls_poll_length'] ?? 0)),
			max(1, min(count($options), (int) ($this->config['hs_feature_autopolls_poll_max_options'] ?? 1))),
			!empty($this->config['hs_feature_autopolls_poll_vote_change']), $this->root_path, $this->php_ext, $data);
	}

	/**
	 * Sondage analysé par phpBB (parse_message::parse_poll), règle unique de la publication et de l'ACP (modèle global
	 * et modèles par forum) : array(sondage, messages de refus de phpBB).
	 */
	public static function parse_poll(array $options, string $title, int $length, int $max_options, bool $vote_change, string $root_path,
		string $php_ext, array $data = array()): array
	{
		if (!class_exists('parse_message'))
		{
			include_once $root_path . 'includes/message_parser.' . $php_ext;
		}

		$parser = new \parse_message(implode("\n", $options));
		$parser->bbcode_uid = $data['bbcode_uid'] ?? '';
		$parser->bbcode_bitfield = $data['bbcode_bitfield'] ?? '';

		$poll = array(
			'poll_title' => $title,
			'poll_length' => $length,
			'poll_max_options' => $max_options,
			'poll_option_text' => implode("\n", $options),
			'poll_start' => 0,
			'poll_last_vote' => 0,
			'poll_vote_change' => $vote_change,
			'enable_bbcode' => false,
			'enable_urls' => false,
			'enable_smilies' => false,
			'img_status' => false,
		);
		$parser->parse_poll($poll);

		return array($poll, (array) $parser->warn_msg);
	}

	/**
	 * Question du sondage : titre du sujet coupé à 100 caractères, la limite
	 * de phpBB (parse_poll), comptée sur le texte échappé comme dans phpBB.
	 */
	public static function poll_title(string $subject): string
	{
		$title = $subject;
		for ($max = 100; $max > 0 && utf8_strlen($title) > 100; $max--)
		{
			$title = truncate_string($subject, $max, 255, false, '');
		}
		return $title;
	}

	protected function get_stored_poll(array $data)
	{
		if (empty($data['topic_id']) || empty($data['post_id']) || empty($data['topic_first_post_id'])
			|| (int) $data['post_id'] !== (int) $data['topic_first_post_id'])
		{
			return null;
		}

		$sql = 'SELECT poll_title, poll_start, poll_length, poll_max_options, poll_vote_change
			FROM ' . TOPICS_TABLE . '
			WHERE topic_id = ' . (int) $data['topic_id'];
		$result = $this->db->sql_query($sql);
		$topic = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$topic || $topic['poll_title'] === '')
		{
			return null;
		}

		$options = array();
		$sql = 'SELECT poll_option_text
			FROM ' . POLL_OPTIONS_TABLE . '
			WHERE topic_id = ' . (int) $data['topic_id'] . '
			ORDER BY poll_option_id ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$options[] = $row['poll_option_text'];
		}
		$this->db->sql_freeresult($result);

		return array(
			'poll_title' => $topic['poll_title'],
			'poll_start' => (int) $topic['poll_start'],
			'poll_length' => $topic['poll_length'] ? (int) $topic['poll_length'] / 86400 : 0,
			'poll_max_options' => (int) $topic['poll_max_options'],
			'poll_vote_change' => !empty($topic['poll_vote_change']),
			'poll_options' => $options,
		);
	}

	protected function is_enabled_for_forum($forum_id)
	{
		$configured = $this->config['hs_feature_autopolls_forum_ids'] ?? '';
		$forum_ids = array_values(array_filter(array_map('intval', explode(',', $configured))));
		return $forum_ids && in_array($forum_id, $forum_ids, true);
	}
}
