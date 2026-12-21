<?php
/**
 *
 * Contact Admin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\contactadmin\event;

use bryxfr\contactadmin\sender;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Replaces the contact page of phpBB with the contact page of the extension.
 */
class listener implements EventSubscriberInterface
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param \phpbb\config\config				$config
	 * @param \phpbb\controller\helper			$helper
	 * @param \phpbb\request\request_interface	$request
	 * @param \phpbb\template\template			$template
	 * @param \phpbb\user						$user
	 * @param string							$php_ext
	 */
	public function __construct(\phpbb\config\config $config, \phpbb\controller\helper $helper, \phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user, $php_ext)
	{
		$this->config = $config;
		$this->helper = $helper;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->php_ext = $php_ext;
	}

	/**
	 * {@inheritdoc}
	 */
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup_after'		=> 'redirect_native_form',
			'core.page_header_after'	=> 'link_contact_page',
		);
	}

	/**
	 * memberlist.php?mode=contactadmin leads to the contact page of the extension.
	 *
	 * @return void
	 */
	public function redirect_native_form()
	{
		if ($this->enabled() && $this->user->page['page_name'] === 'memberlist.' . $this->php_ext && $this->request->variable('mode', '') === 'contactadmin')
		{
			redirect($this->helper->route('bryxfr_contactadmin_form'));
		}
	}

	/**
	 * "Contact us" link of the footer.
	 *
	 * @return void
	 */
	public function link_contact_page()
	{
		if ($this->enabled())
		{
			$this->template->assign_var('U_CONTACT_US', $this->helper->route('bryxfr_contactadmin_form'));
		}
	}

	/**
	 * Whether the contact page of the extension is in use; bots keep no contact link.
	 *
	 * @return bool
	 */
	protected function enabled()
	{
		return !empty($this->config[sender::CONFIG_PREFIX . 'enabled']) && empty($this->user->data['is_bot']);
	}
}
