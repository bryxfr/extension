<?php
/**
 *
 * Board Reset. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\boardreset;

/**
 * Pages shown during the reset. The template and language systems of phpBB need a board: Twig is used alone here.
 *
 * The template is loaded at once, as the last page is shown when this extension has already been moved.
 */
class page
{
	/** @var string */
	protected $path;

	/** @var string */
	protected $php_ext;

	/** @var \Twig\TemplateWrapper */
	protected $template;

	/** @var array */
	protected $lang = array();

	/**
	 * @param string $path		Folder of the extension
	 * @param string $php_ext
	 */
	public function __construct($path, $php_ext)
	{
		$this->path = $path;
		$this->php_ext = $php_ext;

		$twig = new \Twig\Environment(new \Twig\Loader\FilesystemLoader($path . 'adm/style'), array('autoescape' => 'html'));
		$this->template = $twig->load('boardreset_run.html');
	}

	/**
	 * Load the texts of a language, English when the extension does not have it.
	 *
	 * @param string $language
	 * @return void
	 */
	public function load($language)
	{
		$lang = array();
		$folder = $this->path . 'language/' . basename((string) $language);

		include((is_dir($folder) ? $folder : $this->path . 'language/en') . '/boardreset_run.' . $this->php_ext);

		$this->lang = $lang;
	}

	/**
	 * Show the step that comes next, then go to it.
	 *
	 * @param string $key
	 * @param string $url
	 * @param int	 $delay		Seconds
	 * @param array	 $arguments	Arguments of the language key
	 * @return void
	 */
	public function show_step($key, $url, $delay = 1, array $arguments = array())
	{
		$this->show(array(
			'step'	=> $this->lang($key, ...$arguments),
			'next'	=> $url,
			'delay'	=> $delay,
		));
	}

	/**
	 * Show an error.
	 *
	 * @param array	 $message	Language key and its arguments
	 * @param string $state		Language key telling the state of the board
	 * @param int	 $status	HTTP status
	 * @param string $url		Address that tries again
	 * @return void
	 */
	public function show_error(array $message, $state, $status, $url = '')
	{
		$this->show(array(
			'error'	=> $this->lang(...$message),
			'state'	=> $state !== '' ? $this->lang($state) : '',
			'retry'	=> $url,
		), $status);
	}

	/**
	 * Show the end of the reset.
	 *
	 * @param job $job
	 * @return void
	 */
	public function show_end(job $job)
	{
		$this->show(array(
			'paths'	=> array('store/' . $job->get('backup'), $job->relative_path('files/'), $job->relative_path('README.txt')),
			'kept'	=> $job->get('kept', array()),
		));
	}

	/**
	 * Text of the file explaining how to restore the backup.
	 *
	 * @param job $job
	 * @return string
	 */
	public function get_notice(job $job)
	{
		return $this->lang('BRYXFR_BOARDRESET_NOTICE', $job->relative_path('files/'), $job->get('backup'), implode("\n", array_map(function ($part) {
			return $part['table'] . "\t" . $part['rows'];
		}, $job->get('parts')))) . "\n";
	}

	/**
	 * Show a page.
	 *
	 * @param array $variables	Variables of the template
	 * @param int	$status		HTTP status
	 * @return void
	 */
	protected function show(array $variables, $status = 200)
	{
		http_response_code($status);
		header('Content-Type: text/html; charset=UTF-8');
		header('Cache-Control: private, no-store');
		header('Referrer-Policy: no-referrer');
		header('X-Robots-Tag: noindex');

		$this->template->display(array_merge(array(
			'lang'	=> $this->lang,
			'board'	=> '../../../index.' . $this->php_ext,
		), $variables));
	}

	/**
	 * Text of a language key. The template escapes it.
	 *
	 * @param string $key
	 * @param mixed  ...$arguments
	 * @return string
	 */
	protected function lang($key, ...$arguments)
	{
		$text = isset($this->lang[$key]) ? $this->lang[$key] : $key;

		return $arguments ? vsprintf($text, $arguments) : $text;
	}
}
