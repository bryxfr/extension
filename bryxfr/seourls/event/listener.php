<?php

/**
 * Adresses lisibles (27/11/2026) : liens écrits par phpBB (core.append_sid, pages suivantes), puis redirection 301 de toute
 * autre adresse d'une page publique (ancienne adresse de phpBB, titre faux ou ancien, majuscules, barre finale) vers
 * l'adresse attendue. Forum et sujet vérifiés après le contrôle des droits (aucun titre révélé), jamais pour un envoi de
 * formulaire ni une requête AJAX. Pages privées : adresse lisible dans les liens, adresse de phpBB toujours servie.
 */
namespace bryxfr\seourls\event;

use bryxfr\seourls\htaccess;
use bryxfr\seourls\url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

class listener implements EventSubscriberInterface
{
	/** @var bool Lien en cours de réécriture (append_sid appelé pour l'adresse lisible) */
	protected $busy = false;

	/** @var string|null */
	protected $board;

	/** Configuration: web server rules written in the .htaccess file of the board (ext.php). */
	const RULES = 'bryxfr_seourls_rules';

	protected $names;
	protected $request;
	protected $config;

	/** @var \phpbb\template\template|null */
	protected $template;

	public function __construct(
		\bryxfr\seourls\names $names,
		\phpbb\request\request_interface $request,
		?\phpbb\config\config $config = null,
		?\phpbb\template\template $template = null
	)
	{
		$this->template = $template;
		$this->names = $names;
		$this->request = $request;
		$this->config = $config;
	}

	/**
	 * Readable URLs only when the web server sends them to phpBB (rules written at activation); otherwise phpBB URLs.
	 */
	protected function active(): bool
	{
		return $this->config !== null && !empty($this->config[self::RULES]);
	}

	/** Readable path received (t12-topic-title, login...), or null when a phpBB URL was requested. */
	protected function received(): ?string
	{
		$path = rawurldecode((string) parse_url($this->uri(), PHP_URL_PATH));
		$base = $this->base_path() . '/';
		$tail = strpos($path, $base) === 0 ? substr($path, strlen($base)) : '';

		return $tail !== '' && url::parse($tail) !== null ? $tail : null;
	}

	/** Received URL, as sent by the browser (the web server rewrites it to the phpBB page). */
	protected function uri(): string
	{
		return htmlspecialchars_decode((string) $this->request->server('REQUEST_URI', '/'), ENT_COMPAT);
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.common'								=> 'common',
			// Après l'écouteur de la plateforme (accueil du forum hébergé), qui ne touche qu'à index.php.
			'core.append_sid'							=> array('append_sid', -1000),
			'core.pagination_generate_page_link'		=> 'pagination',
			'core.make_jumpbox_modify_tpl_ary'			=> 'jumpbox',
			'core.memberlist_modify_template_vars'		=> 'memberlist_sort',
			'core.modify_username_string'				=> 'username_string',
			'core.viewforum_modify_topics_data'			=> 'viewforum_topics',
			'core.search_modify_rowset'					=> 'search_rowset',
			'core.viewtopic_modify_post_data'			=> 'viewtopic_posts',
			'core.viewforum_get_topic_data'				=> 'viewforum_check',
			'core.viewtopic_assign_template_vars_before'	=> 'viewtopic_check',
			'core.page_header'							=> 'group_check',
			'core.page_header_after'					=> 'plupload_url',
		);
	}

	/** Lien d'une page réécrite : adresse lisible, puis sid et paramètres ajoutés par append_sid() lui-même. */
	public function append_sid($event): void
	{
		if (!$this->active())
		{
			return;
		}

		if ($this->busy || $event['append_sid_overwrite'] || $event['is_route'] || !is_string($event['url']))
		{
			return;
		}
		$parts = url::split($event['url'], $event['params'], $this->board());
		$pretty = $parts === null ? null : url::build($parts['script'], $parts['params'], array($this->names, 'get'));

		if ($pretty === null)
		{
			return;
		}
		$rest = url::query($pretty['rest'], (bool) $event['is_amp']);
		$this->busy = true;

		try
		{
			$anchor = $parts['anchor'] !== '' ? $parts['anchor'] : ($pretty['anchor'] ?? '');
			$event['append_sid_overwrite'] = append_sid($parts['prefix'] . $pretty['path'] . $anchor, $rest === '' ? false : $rest,
				$event['is_amp'], $event['session_id']);
		}
		finally
		{
			$this->busy = false;
		}
	}

	/**
	 * Attachment upload address (plupload::configure(), posting.php and ucp_pm_compose.php): ./post or ./privmsg made
	 * absolute. Plupload reads a relative address from a page without a file extension (/post) as a folder and sent
	 * the files to /post/post (404, no attachment uploaded).
	 */
	public function plupload_url(): void
	{
		if ($this->template === null || !$this->active())
		{
			return;
		}
		$url = $this->template->retrieve_var('S_PLUPLOAD_URL');

		if (!is_string($url) || strpos($url, './') !== 0)
		{
			return;
		}
		$this->template->assign_var('S_PLUPLOAD_URL', $this->base_path() . '/' . substr($url, 2));
	}

	/**
	 * Liens de tri de la liste des membres (et d'un groupe) : phpBB ajoute « &amp;sk=… » à l'adresse de tri, devenue
	 * lisible sans paramètre (/memberlist, /g7-nom) ; le premier séparateur devient « ? », sans quoi la page était introuvable.
	 */
	public function memberlist_sort($event): void
	{
		$base = (string) $event['sort_url'];

		if (!$this->active() || $base === '' || strpos($base, '?') !== false)
		{
			return;
		}
		$vars = $event['template_vars'];

		foreach ($vars as $name => $value)
		{
			if (is_string($value) && strpos($value, $base . '&amp;') === 0)
			{
				$vars[$name] = $base . '?' . substr($value, strlen($base) + 5);
			}
		}
		$event['template_vars'] = $vars;
	}

	/** Pages suivantes d'un forum, d'un sujet ou d'un groupe : décalage dans le chemin (/f3p25-forum-name). */
	public function pagination($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$base = $event['base_url'];

		if (!is_string($base) || $event['start_name'] !== 'start' || $event['generate_page_link_override'])
		{
			return;
		}
		$pieces = explode('?', $base, 2);

		if (!preg_match('~\A((?:\.{1,2}/)*|' . preg_quote(rtrim($this->board(), '/') . '/', '~') . ')([ftg][0-9]+)(-[a-z0-9-]+)?\z~D', $pieces[0], $match))
		{
			return;
		}
		$start = ((int) $event['on_page'] - 1) * (int) $event['per_page'];
		$event['generate_page_link_override'] = $match[1] . $match[2] . ($start > 0 ? 'p' . $start : '') . ($match[3] ?? '')
			. (isset($pieces[1]) && $pieces[1] !== '' ? '?' . $pieces[1] : '');
	}

	/**
	 * Liens du menu « Aller à » : phpBB ajoute f= à l'adresse de viewforum.php sans repasser par append_sid()
	 * (path_helper::append_url_params()) ; lien déjà complet (sid compris) réécrit tel quel.
	 */
	public function jumpbox($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$rows = $event['tpl_ary'];

		foreach ($rows as &$row)
		{
			if (isset($row['LINK']) && is_string($row['LINK']))
			{
				$row['LINK'] = $this->rewrite($row['LINK']);
			}
		}
		unset($row);
		$event['tpl_ary'] = $rows;
	}

	/** Pseudos liés (qui est en ligne, statistiques, messages…) : profil en /u5. */
	public function username_string($event): void
	{
		if (!$this->active())
		{
			return;
		}

		if (in_array($event['mode'], array('full', 'no_profile', 'profile'), true) && is_string($event['username_string']))
		{
			$event['username_string'] = url::profile_links($event['username_string']);
		}
	}

	/** Adresse déjà complète (paramètres séparés par &amp;) en adresse lisible, ou inchangée. */
	protected function rewrite(string $url): string
	{
		$parts = url::split(str_replace('&amp;', '&', $url), false, $this->board());
		$pretty = $parts === null ? null : url::build($parts['script'], $parts['params'], array($this->names, 'get'));

		if ($pretty === null)
		{
			return $url;
		}
		$query = url::query($pretty['rest'], true);

		return $parts['prefix'] . $pretty['path'] . ($query !== '' ? '?' . $query : '') . $parts['anchor'];
	}

	public function viewforum_topics($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$this->names->register_topics((array) $event['rowset']);
	}

	public function search_rowset($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$this->names->register_topics((array) $event['rowset']);
	}

	public function viewtopic_topic($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$this->names->register_topics(array($event['topic_data']));
	}

	public function viewtopic_posts($event): void
	{
		if (!$this->active())
		{
			return;
		}

		$this->names->register_posts((array) $event['post_list'], (int) $event['topic_id'], (int) $event['start']);
	}

	/**
	 * Pages sans titre à lire : adresse lisible mal écrite (/Login/, /U5/) vers son adresse exacte ; ancienne adresse de
	 * phpBB des pages publiques (profil, équipe, membres, qui est en ligne, recherche, contact, connexion, inscription, conditions, confidentialité) vers l'adresse lisible.
	 */
	public function common(): void
	{
		if (!$this->active())
		{
			return;
		}

		$script = $this->script();

		if ($script === '' || in_array($script, array('viewforum.php', 'viewtopic.php'), true) || !$this->redirectable())
		{
			return;
		}
		$get = $this->get();
		$mode = is_string($get['mode'] ?? null) ? $get['mode'] : '';

		if ($script === 'memberlist.php' && $mode === 'group')
		{
			return;
		}

		if ($this->received() === null && !($script === 'viewonline.php' || $script === 'search.php'
			|| ($script === 'memberlist.php' && in_array($mode, array('', 'viewprofile', 'team', 'contactadmin'), true))
			|| ($script === 'ucp.php' && !isset($get['i']) && in_array($mode, array('login', 'register', 'terms', 'privacy'), true))))
		{
			return;
		}
		$this->check($script, $get);
	}

	/** Forum lisible : adresse attendue après le contrôle des droits, décalage validé par phpBB. */
	public function viewforum_check($event): void
	{
		if (!$this->active())
		{
			return;
		}

		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();
		$get['f'] = (string) (int) $event['forum_id'];
		unset($get['start']);
		// Décalage déjà ramené dans les bornes par viewforum.php ($start, portée globale de la page).
		$start = $this->aligned(isset($GLOBALS['start']) ? (int) $GLOBALS['start'] : 0, 'topics_per_page');

		if ($start > 0)
		{
			$get['start'] = (string) $start;
		}
		$this->check('viewforum.php', $get);
	}

	/** Sujet lisible ; un message demandé (/p45, viewtopic.php?p=45) mène à sa page, ancre #p45. */
	public function viewtopic_check($event): void
	{
		if (!$this->active())
		{
			return;
		}

		// Titre du sujet enregistré seulement après le contrôle des droits (f_read) de viewtopic.php.
		$this->viewtopic_topic($event);

		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();
		// « Afficher ce message » d'un membre ignoré : phpBB ne le montre que si p est son numéro. Pas de redirection.
		if ($this->ignored_message($get))
		{
			return;
		}
		$anchor = isset($get['p']) && (int) $event['post_id'] > 0 ? '#p' . (int) $event['post_id'] : '';
		// view=next|previous déjà appliqué par viewtopic.php (sujet voisin) : jamais renvoyé, sinon il s'appliquerait encore.
		unset($get['f'], $get['p'], $get['start']);
		if (in_array($get['view'] ?? '', array('next', 'previous'), true))
		{
			unset($get['view']);
		}
		$get['t'] = (string) (int) $event['topic_id'];

		$start = $this->aligned((int) $event['start'], 'posts_per_page');

		if ($start > 0)
		{
			$get['start'] = (string) $start;
		}
		$this->check('viewtopic.php', $get, $anchor);
	}

	/** Groupe visible de tous : titre vérifié (les groupes cachés et inexistants gardent l'adresse demandée). */
	public function group_check(): void
	{
		if (!$this->active())
		{
			return;
		}

		if ($this->script() !== 'memberlist.php')
		{
			return;
		}
		$group = $this->group_form();

		// Groupe choisi dans le formulaire du profil (envoyé en POST) : adresse lisible du groupe (303).
		if ($group !== null)
		{
			$pretty = url::build('memberlist.php', array(array('mode', 'group'), array('g', (string) $group)), array($this->names, 'get'));

			if (function_exists('garbage_collection'))
			{
				garbage_collection();
			}
			header('Location: ' . $this->base_path() . '/' . $pretty['path'], true, 303);
			exit_handler();
		}

		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();

		if (($get['mode'] ?? '') !== 'group' || !is_string($get['g'] ?? null) || !$this->names->group_public((int) $get['g']))
		{
			return;
		}
		$this->check('memberlist.php', $get);
	}

	/** view=show avec un numéro de message : l'adresse demandée est gardée (message d'un membre ignoré). */
	protected function ignored_message(array $get): bool
	{
		return ($get['view'] ?? '') === 'show' && isset($get['p']) && (int) $get['p'] > 0;
	}

	/** Décalage ramené au début de sa page (pas de pages en double, /t5p7 vers /t5) ; par page lu dans la config de la page. */
	protected function aligned(int $start, string $per_page): int
	{
		$per_page = isset($GLOBALS['config'][$per_page]) ? (int) $GLOBALS['config'][$per_page] : 0;

		return $per_page > 0 ? intdiv($start, $per_page) * $per_page : $start;
	}

	/** Redirection 301 vers l'adresse lisible attendue, sauf si c'est déjà l'adresse reçue. */
	protected function check(string $script, array $get, string $anchor = ''): void
	{
		$params = array();

		foreach ($get as $name => $value)
		{
			$params[] = array((string) $name, is_array($value) ? $value : (string) $value);
		}
		$pretty = url::build($script, $params, array($this->names, 'get'));

		if ($pretty === null || ($this->received() === $pretty['path'] && !$this->repeated()))
		{
			return;
		}
		$query = array();

		foreach ($pretty['rest'] as $pair)
		{
			$query[] = is_array($pair[1]) ? http_build_query(array($pair[0] => $pair[1]), '', '&', PHP_QUERY_RFC3986)
				: rawurlencode($pair[0]) . ($pair[1] === null ? '' : '=' . rawurlencode($pair[1]));
		}

		if (function_exists('garbage_collection'))
		{
			garbage_collection();
		}
		header('Location: ' . $this->base_path() . '/' . $pretty['path'] . ($query ? '?' . implode('&', $query) : '') . $anchor, true, 301);
		exit_handler();
	}

	/** Adresse lisible reçue avec un paramètre déjà donné par son chemin (/u2?mode=viewprofile&u=2) : à nettoyer. */
	protected function repeated(): bool
	{
		$query = array();
		parse_str((string) parse_url($this->uri(), PHP_URL_QUERY), $query);
		$tail = url::parse((string) $this->received());

		return $tail !== null && array_intersect_key($query, $tail['params']) !== array();
	}

	/** Groupe choisi dans le formulaire de la page du profil (envoyé à memberlist.php?mode=group) : son numéro, ou null. */
	protected function group_form(): ?int
	{
		if ($this->request->server('REQUEST_METHOD', 'GET') !== 'POST' || $this->request->is_ajax())
		{
			return null;
		}
		$get = $this->get();
		$post = $this->request->get_super_global(\phpbb\request\request_interface::POST);

		if (($get['mode'] ?? '') !== 'group' || isset($get['g']) || !isset($post['g']) || !is_string($post['g'])
			|| array_diff(array_keys($post), array('g', 'submit', 'sid')) !== array())
		{
			return null;
		}
		$group = (int) $post['g'];

		return $group > 0 && $this->names->group_public($group) ? $group : null;
	}

	/**
	 * Seules les pages lues (GET, HEAD) hors AJAX sont redirigées, sauf celles atteintes par une redirection de
	 * l'extension désactivée (htaccess::KEPT_PARAM) : un navigateur l'a peut-être gardée en cache, retour en boucle.
	 */
	protected function redirectable(): bool
	{
		return in_array($this->request->server('REQUEST_METHOD', 'GET'), array('GET', 'HEAD'), true) && !$this->request->is_ajax()
			&& !$this->request->is_set_post('submit')
			&& !$this->request->is_set(htaccess::KEPT_PARAM, \phpbb\request\request_interface::GET);
	}

	/** Paramètres reçus tels quels. */
	protected function get(): array
	{
		return $this->request->get_super_global(\phpbb\request\request_interface::GET);
	}

	/** Page de phpBB servie (download/file.php ou nom du fichier). */
	protected function script(): string
	{
		$name = str_replace('\\', '/', (string) $this->request->server('SCRIPT_NAME'));

		if (substr($name, -18) === '/download/file.php')
		{
			return 'download/file.php';
		}
		$name = basename($name);

		return in_array($name, url::scripts(), true) ? $name : '';
	}

	/** Racine du forum dans l'adresse (/nomforum, ou vide à la racine d'un domaine), d'après la page servie. */
	protected function base_path(): string
	{
		$name = str_replace('\\', '/', (string) $this->request->server('SCRIPT_NAME'));
		$script = '/' . $this->script();

		return substr($name, -strlen($script)) === $script ? substr($name, 0, -strlen($script)) : rtrim(dirname($name), '/');
	}

	protected function board(): string
	{
		return $this->board = $this->board ?? (generate_board_url());
	}
}
