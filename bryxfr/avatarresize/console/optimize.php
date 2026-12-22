<?php
/**
 *
 * Avatar Resize. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\avatarresize\console;

use bryxfr\avatarresize\event\listener;
use bryxfr\avatarresize\resizer;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Avatars uploaded before the extension was enabled, cleaned of their metadata.
 *
 * Their dimensions are stored by phpBB with each user and group, so they are neither scaled nor turned: an avatar
 * still turned by its EXIF orientation keeps it. Each avatar is encoded again when it saves at least
 * resizer::MIN_GAIN percent, otherwise only its metadata is removed. Without --apply, nothing is written.
 */
class optimize extends \phpbb\console\command\command
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var string */
	protected $root_path;

	/**
	 * Constructor
	 *
	 * @param \phpbb\user			$user
	 * @param \phpbb\config\config	$config
	 * @param string				$root_path	phpBB root path
	 */
	public function __construct(\phpbb\user $user, \phpbb\config\config $config, $root_path)
	{
		$this->config = $config;
		$this->root_path = $root_path;

		$user->add_lang_ext('bryxfr/avatarresize', 'avatarresize');
		parent::__construct($user);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function configure()
	{
		$this
			->setName('bryxfr:avatarresize:optimize')
			->setDescription($this->user->lang('BRYXFR_AVATARRESIZE_CLI_DESCRIPTION'))
			->addOption('apply', null, InputOption::VALUE_NONE, $this->user->lang('BRYXFR_AVATARRESIZE_CLI_APPLY'))
		;
	}

	/**
	 * {@inheritdoc}
	 */
	protected function execute(InputInterface $input, OutputInterface $output)
	{
		$io = new SymfonyStyle($input, $output);
		$apply = (bool) $input->getOption('apply');
		$folder = $this->root_path . rtrim((string) $this->config['avatar_path'], '/');
		$prefix = (string) $this->config['avatar_salt'] . '_';

		if (!resizer::is_available())
		{
			$io->error($this->user->lang('BRYXFR_AVATARRESIZE_CLI_NO_GD'));

			return 1;
		}

		if (!is_dir($folder))
		{
			$io->error($this->user->lang('BRYXFR_AVATARRESIZE_CLI_NO_FOLDER', $folder));

			return 1;
		}

		$resizer = new resizer(
			max(listener::MIN_QUALITY, min(listener::MAX_QUALITY, (int) $this->config[listener::CONFIG_PREFIX . 'quality'])),
			max(listener::MIN_MEGAPIXELS, min(listener::MAX_MEGAPIXELS, (int) $this->config[listener::CONFIG_PREFIX . 'max_megapixels'])) * 1000000
		);

		$count = $changed = $failed = $before = $after = 0;

		foreach (new \DirectoryIterator($folder) as $file)
		{
			// Uploaded avatars of users ({salt}_{id}.{ext}) and groups ({salt}_g{id}.{ext}).
			$name = $file->getFilename();

			if (!$file->isFile() || strpos($name, $prefix) !== 0 || !preg_match('/\A[0-9a-f]+_g?[0-9]+\.(?:gif|jpe?g|png|webp)\z/i', $name))
			{
				continue;
			}

			$count++;
			$path = $file->getPathname();
			$size = (int) $file->getSize();
			$work = $apply ? $path : @tempnam(sys_get_temp_dir(), 'bryxfr_avatarresize_');

			if ($work === false || (!$apply && !@copy($path, $work)))
			{
				$failed++;
				continue;
			}

			$result = $resizer->process($work, 0, 0, true, false);
			clearstatcache(true, $work);

			if ($result === resizer::DONE)
			{
				$changed++;
				$before += $size;
				$after += (int) @filesize($work);
			}
			else if ($result === resizer::REFUSED || $result === resizer::SKIPPED)
			{
				$failed++;
				$io->writeln($this->user->lang('BRYXFR_AVATARRESIZE_CLI_SKIPPED', $name), OutputInterface::VERBOSITY_VERBOSE);
			}

			if (!$apply)
			{
				@unlink($work);
			}
		}

		$summary = $this->user->lang('BRYXFR_AVATARRESIZE_CLI_SUMMARY', $count, $changed, $failed, get_formatted_filesize($before - $after));
		$io->success($apply ? $summary : $summary . ' ' . $this->user->lang('BRYXFR_AVATARRESIZE_CLI_DRY_RUN'));

		return 0;
	}
}
