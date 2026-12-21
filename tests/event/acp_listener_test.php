<?php
/**
*
* Advanced BBCode Box
*
* @copyright (c) 2014 Matt Friedman
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vse\abbc3\tests\event;

class acp_listener_test extends acp_listener_base
{
	/**
	 * Test the listener constructor is instantiated
	 */
	public function test_construct()
	{
		$this->set_listener();
		self::assertInstanceOf('\Symfony\Component\EventDispatcher\EventSubscriberInterface', $this->listener);
	}

	/**
	 * Test the event listener is subscribing its events
	 */
	public function test_getSubscribedEvents()
	{
		self::assertEquals([
			'core.acp_bbcodes_modify_create',
			'core.acp_bbcodes_modify_create_after',
			'core.acp_bbcodes_delete_after',
			'core.acp_bbcodes_edit_add',
			'core.acp_extensions_run_action_after',
		], array_keys(\vse\abbc3\event\acp_listener::getSubscribedEvents()));
	}

	public function test_disable_warning_falls_back_to_english()
	{
		global $phpbb_root_path, $phpEx;

		$this->set_listener();
		$loader = new \phpbb\language\language_file_loader($phpbb_root_path, $phpEx);
		$loader->set_extension_manager(new \phpbb_mock_extension_manager($phpbb_root_path));
		$language = new \phpbb\language\language($loader);
		$language->set_user_language('fr_ca');
		$language->set_default_language('fr_ca');
		$listener = new \vse\abbc3\event\acp_listener($this->acp_manager, $language, $this->template);

		$this->template->expects(self::once())->method('append_var')->with(
			'CONFIRM_MESSAGE',
			self::logicalAnd(
				self::stringContains('Disabling Advanced [BBCode] Box can expose hidden text and attachments.'),
				self::stringContains('when quoting a post or viewing Topic Review under the reply form.')
			)
		);

		$listener->warn_before_disable(new \phpbb\event\data([
			'action' => 'disable_pre',
			'ext_name' => 'vse/abbc3',
			'tpl_name' => 'acp_ext_disable',
		]));
	}

	public static function other_extension_actions()
	{
		return [
			'disable another extension' => ['disable_pre', 'phpbb/mediaembed', 'acp_ext_disable'],
			'disable result' => ['disable', 'vse/abbc3', 'acp_ext_disable'],
			'delete data' => ['delete_data_pre', 'vse/abbc3', 'acp_ext_delete_data'],
			'custom confirmation template' => ['disable_pre', 'vse/abbc3', 'other_template'],
		];
	}

	/** @dataProvider other_extension_actions */
	public function test_disable_warning_ignores_other_actions($action, $extension, $template)
	{
		$this->set_listener();
		$this->template->expects(self::never())->method('append_var');

		$this->listener->warn_before_disable(new \phpbb\event\data([
			'action' => $action,
			'ext_name' => $extension,
			'tpl_name' => $template,
		]));
	}
}
