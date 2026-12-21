<?php
/**
*
* Advanced BBCode Box
*
* @copyright (c) 2014 Matt Friedman
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vse\abbc3\tests\core;

use phpbb\config\config;
use phpbb\db\driver\driver_interface as db;
use phpbb\group\helper;
use phpbb\language\language;
use phpbb\language\language_file_loader;
use phpbb\path_helper;
use phpbb\request\request;
use phpbb\symfony_request;
use phpbb\user;
use PHPUnit\Framework\MockObject\MockObject;
use vse\abbc3\core\acp_manager;
use vse\abbc3\core\toolbar_repository;

class acp_base extends \phpbb_database_test_case
{
	protected static function setup_extensions()
	{
		return ['vse/abbc3'];
	}

	/** @var db */
	protected $db;

	/** @var helper */
	protected $group_helper;

	/** @var language */
	protected $lang;

	/** @var request|MockObject */
	protected $request;

	/** @var user */
	protected $user;

	public function getDataSet()
	{
		return $this->createXMLDataSet(__DIR__ . '/fixtures/bbcodes.xml');
	}

	protected function setUp(): void
	{
		global $user, $phpbb_root_path, $phpEx;

		parent::setUp();

		$this->db = $this->new_dbal();
		$this->request = $this->createMock('\phpbb\request\request');
		$lang_loader = new language_file_loader($phpbb_root_path, $phpEx);
		$this->lang = new language($lang_loader);
		$this->user = $user = new user($this->lang, '\phpbb\datetime');
		$user->data['user_form_salt'] = '';
		$this->group_helper = new helper(
			$this->createMock('\phpbb\auth\auth'),
			$this->createMock(\phpbb\avatar\helper::class),
			$this->db,
			$this->createMock('\phpbb\cache\service'),
			new config([]),
			$this->lang,
			new \phpbb_mock_event_dispatcher(),
			new path_helper(
				new symfony_request(
					new \phpbb_mock_request()
				),
				$this->request,
				$phpbb_root_path,
				$phpEx
			),
			$this->createMock(\phpbb\template\template::class),
			$this->user
		);
	}

	/**
	 * Create an ACP manager that uses the test toolbar repository.
	 *
	 * @return acp_manager ACP manager for the test fixture
	 */
	protected function get_acp_manager()
	{
		return new acp_manager($this->db, $this->group_helper, $this->request, new toolbar_repository($this->db, 'phpbb_'));
	}
}
