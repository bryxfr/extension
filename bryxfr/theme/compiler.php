<?php
/**
 *
 * Theme Editor. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\theme;

/**
 * Turns the settings of a theme into a style sheet, a script and a folder of templates, and writes those of the theme in use.
 */
class compiler
{
	/** @var int Highest logo shown in the header, in pixels; a higher logo is scaled down */
	const LOGO_MAX_HEIGHT = 100;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var files */
	protected $files;

	/** @var themes */
	protected $themes;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config	$config
	 * @param files					$files
	 * @param themes				$themes
	 */
	public function __construct(\phpbb\config\config $config, files $files, themes $themes)
	{
		$this->config = $config;
		$this->files = $files;
		$this->themes = $themes;
	}

	/**
	 * Style sheet of a theme: CSS custom properties for every chosen colour, rules over those of prosilver,
	 * then the enabled style sheets of the theme, by name.
	 *
	 * @param array $settings Cleaned settings
	 * @return string
	 */
	public function css(array $settings)
	{
		$colours = catalogue::colours();
		$variables = $rules = array();

		foreach ($settings['colours'] as $key => $value)
		{
			$field = $colours[$key];
			$variables[] = '--bryxfr-theme-' . str_replace('_', '-', $key) . ': ' . $value . ';';
			$rules[] = $field[2] . ' { ' . $field[3] . ': ' . $value . ';' . (isset($field[4]) ? ' background-image: none;' : '') . ' }';
		}

		if ($settings['font'] !== '')
		{
			$rules[] = 'body, h1, h2, h3, h4, .content, .postbody, input, select, textarea, button { font-family: ' . catalogue::fonts()[$settings['font']] . '; }';
		}

		foreach ($settings['sizes'] as $key => $value)
		{
			$rules[] = catalogue::sizes()[$key][3] . ' { font-size: ' . (int) $value . 'px; }';
		}

		if (isset($settings['images']['logo']))
		{
			$logo = $settings['images']['logo'];
			$height = min($logo['height'], self::LOGO_MAX_HEIGHT);
			$width = (int) round($logo['width'] * $height / $logo['height']);
			$rules[] = '.site_logo { background-image: url("' . $this->files->url($logo['file']) . '"); background-size: contain; background-position: left center; width: ' . $width . 'px; height: ' . $height . 'px; }';
		}

		if (isset($settings['images']['background']))
		{
			$rules[] = 'html, body { background-image: url("' . $this->files->url($settings['images']['background']['file']) . '"); background-size: cover; background-position: center; background-attachment: fixed; }';
		}

		$css = '';
		if ($variables)
		{
			$css .= ":root {\n\t" . implode("\n\t", $variables) . "\n}\n";
		}

		if ($rules)
		{
			$css .= implode("\n", $rules) . "\n";
		}

		foreach (catalogue::enabled_code($settings, 'stylesheets') as $name => $code)
		{
			$css .= '/* ' . $name . " */\n" . $code . "\n";
		}

		return $css;
	}

	/**
	 * Script of a theme: its enabled scripts, by name. A semicolon ends each one, so that the next one
	 * cannot run into it.
	 *
	 * @param array $settings Cleaned settings
	 * @return string
	 */
	public function js(array $settings)
	{
		$js = '';

		foreach (catalogue::enabled_code($settings, 'scripts') as $name => $code)
		{
			$js .= '/* ' . $name . " */\n" . $code . "\n;\n";
		}

		return $js;
	}

	/**
	 * Writes the folder of the enabled templates of a theme, unless it already exists.
	 *
	 * @param array $settings Cleaned settings
	 * @return string Folder name, empty when the theme replaces no template
	 */
	public function templates(array $settings)
	{
		return $this->files->write_templates(catalogue::enabled_code($settings, 'templates'));
	}

	/**
	 * Writes the style sheet, the script and the templates of the theme in use, and records their names.
	 *
	 * @return void
	 */
	public function build()
	{
		$theme = $this->themes->get((int) $this->config['bryxfr_theme_active']);
		$settings = $theme ? $theme['settings'] : catalogue::blank();

		$this->config->set('bryxfr_theme_css', $this->files->write_build($this->css($settings), 'css'));
		$this->config->set('bryxfr_theme_js', $this->files->write_build($this->js($settings), 'js'));
		$this->config->set('bryxfr_theme_icon', isset($settings['images']['icon']) ? $settings['images']['icon']['file'] : '');
		$this->config->set('bryxfr_theme_templates', $this->templates($settings));

		$this->clean_templates();
	}

	/**
	 * Deletes the folders of templates other than the one of the theme in use. Those of the drafts previewed
	 * are written again on the next page that shows them.
	 *
	 * @return void
	 */
	public function clean_templates()
	{
		$this->files->clean_templates((string) $this->config['bryxfr_theme_templates']);
	}

	/**
	 * Code put inside a <style> or <script> element: the end of the element cannot be written in it.
	 *
	 * @param string $code
	 * @return string
	 */
	public static function inline($code)
	{
		return str_replace('</', '<\/', $code);
	}
}
