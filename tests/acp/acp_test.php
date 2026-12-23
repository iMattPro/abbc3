<?php
/**
 *
 * Advanced BBCode Box
 *
 * @copyright (c) 2020 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace vse\abbc3\controller;

use phpbb\db\tools\tools_interface;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\DependencyInjection\ContainerInterface;
use vse\abbc3\core\toolbar_registry;
use vse\abbc3\core\toolbar_repository;

require_once __DIR__ . '/../../../../../includes/functions_acp.php';

class acp_test extends \phpbb_database_test_case
{
	/** @var bool A return value for check_form_key() */
	public static $valid_form = false;

	/** @var array|false Mock response for get_headers() */
	public static $font_headers = ['HTTP/1.1 200 OK'];

	/** @var int Number of get_headers() calls */
	public static $font_header_calls = 0;

	/** @var string Last URL passed to get_headers() */
	public static $font_url = '';

	/** @var array Last stream context options passed to get_headers() */
	public static $font_context_options = [];

	/** @var \vse\abbc3\controller\acp_controller */
	protected $acp_controller;

	/** @var toolbar_registry|MockObject */
	protected $toolbar_registry;

	/** @var ContainerInterface|MockObject */
	protected $container;

	/** @var \phpbb\cache\driver\driver_interface|MockObject */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\config\db_text */
	protected $config_text;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var tools_interface|MockObject */
	protected $db_tools;

	/** @var \phpbb_mock_extension_manager */
	protected $ext_manager;

	/** @var \phpbb\language\language */
	protected $lang;

	/** @var \phpbb\request\request|MockObject */
	protected $request;

	/** @var \phpbb\template\template|MockObject */
	protected $template;

	protected static function setup_extensions()
	{
		return ['vse/abbc3'];
	}

	public function getDataSet()
	{
		return $this->createXMLDataSet(__DIR__ . '/../core/fixtures/config_text.xml');
	}

	protected function setUp(): void
	{
		parent::setUp();
		self::$font_headers = ['HTTP/1.1 200 OK'];
		self::$font_header_calls = 0;
		self::$font_url = '';
		self::$font_context_options = [];

		global $user, $language, $phpbb_container, $phpbb_root_path, $phpEx;

		$this->cache = $this->createMock('\phpbb\cache\driver\driver_interface');
		$this->config = new \phpbb\config\config([
			'enable_mod_rewrite' => '0',
			'abbc3_icons_type' => 'png',
			'abbc3_bbcode_bar' => 1,
			'abbc3_qr_bbcodes' => 1,
			'abbc3_pipes' => 1,
			'abbc3_auto_video' => 1,
		]);
		$this->db = $this->new_dbal();
		$this->db_tools = $this->createMock(tools_interface::class);
		$this->db_tools->method('sql_column_exists')->willReturn(false);
		$this->config_text = new \phpbb\config\db_text($this->db, 'phpbb_config_text');
		$this->config_text->set('abbc3_google_fonts', '["Droid Sans","Roboto"]');
		$lang_loader = new \phpbb\language\language_file_loader($phpbb_root_path, $phpEx);
		$this->lang = $language = new \phpbb\language\language($lang_loader);
		$this->request = $this->createMock('\phpbb\request\request');
		$this->template = $this->createMock('\phpbb\template\template');
		$this->ext_manager = new \phpbb_mock_extension_manager($phpbb_root_path);
		$this->container = $phpbb_container = $this->createMock('\Symfony\Component\DependencyInjection\ContainerInterface');
		$this->toolbar_registry = $this->createMock(toolbar_registry::class);
		$this->toolbar_registry->method('get_admin_buttons')->willReturn([]);
		$this->acp_controller = new \vse\abbc3\controller\acp_controller($this->cache, $this->config, $this->config_text, $this->ext_manager, $this->lang, $this->request, $this->template, '', '', $this->createMock(toolbar_repository::class), $this->toolbar_registry, $this->db_tools);

		// Used in build_select function
		$user = new \phpbb_mock_user();
		$user->lang = new \phpbb_mock_lang();
	}

	public static function main_module_data()
	{
		return [
			[0],
			[E_USER_NOTICE],
			[E_USER_WARNING],
		];
	}

	/**
	 * @dataProvider main_module_data
	 * @param $error
	 * @return void
	 * @throws \Exception
	 */
	public function test_main_module($error)
	{
		$controller = $this->container->expects(self::once())
			->method('get')
			->willReturnMap([
				['vse.abbc3.acp_controller', ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE, $this->acp_controller],
			]);

		if ($error)
		{
			$controller->willThrowException(new \RuntimeException('ERROR_TEST', $error));
			$this->setExpectedTriggerError($error, 'ERROR_TEST');
		}

		$module = new \vse\abbc3\acp\abbc3_module();

		$module->main();

		self::assertEquals('acp_abbc3_settings', $module->tpl_name);
	}

	/**
	 * Verify that an unexpected runtime exception survives the ACP boundary.
	 */
	public function test_main_module_propagates_unexpected_runtime_exception()
	{
		$failure = new \RuntimeException('Toolbar save failed');
		$controller = $this->createMock(\vse\abbc3\controller\acp_controller::class);
		$controller->method('set_u_action')->willReturnSelf();
		$controller->expects(self::once())->method('handle')->willThrowException($failure);
		$this->container->expects(self::once())
			->method('get')
			->with('vse.abbc3.acp_controller')
			->willReturn($controller);

		try
		{
			(new \vse\abbc3\acp\abbc3_module())->main();
			self::fail('Expected the controller exception to propagate.');
		}
		catch (\RuntimeException $exception)
		{
			self::assertSame($failure, $exception);
		}
	}

	/**
	 * Verify that opening the ACP page assigns the settings template data.
	 */
	public function test_main_display()
	{
		$icon_paths = [
			'png' => [
				'bold' => 'ext/vse/abbc3/images/icons/bold.png',
				'user' => 'images/abbc3/icons/user.png',
				'user.png' => 'images/abbc3/icons/user.png',
			],
			'svg' => [
				'bold' => 'ext/vse/abbc3/images/icons/bold.svg',
				'badge' => 'images/abbc3/icons/badge.svg',
				'bold.svg' => 'images/abbc3/icons/bold.svg',
				'badge.svg' => 'images/abbc3/icons/badge.svg',
			],
		];
		$finder = $this->createMock(\phpbb\finder\finder::class);
		$finder->method('set_extensions')->with(['vse/abbc3'])->willReturnSelf();
		$finder->method('extension_directory')->with('/images/icons')->willReturnSelf();
		$finder->method('core_path')->with('images/abbc3/icons/')->willReturnSelf();
		$suffixes = [];
		$finder->expects(self::exactly(2))->method('suffix')->willReturnCallback(function ($suffix) use ($finder, &$suffixes) {
			$suffixes[] = $suffix;
			return $finder;
		});
		$finder->expects(self::exactly(2))->method('find')->willReturnOnConsecutiveCalls(
			[
				'ext/vse/abbc3/images/icons/bold.svg' => 'vse/abbc3',
				'images/abbc3/icons/bold.svg' => '/',
				'images/abbc3/icons/badge.svg' => '/',
			],
			[
				'ext/vse/abbc3/images/icons/bold.png' => 'vse/abbc3',
				'images/abbc3/icons/user.png' => '/',
			]
		);
		$manager = $this->createMock(\phpbb\extension\manager::class);
		$manager->method('get_finder')->willReturn($finder);
		$controller = new acp_controller($this->cache, $this->config, $this->config_text, $manager, $this->lang, $this->request, $this->template, '', '', $this->createMock(toolbar_repository::class), $this->toolbar_registry, $this->db_tools);

		$expected = [
			'S_ABBC3_PIPES'			=> $this->config['abbc3_pipes'],
			'S_ABBC3_BBCODE_BAR'	=> $this->config['abbc3_bbcode_bar'],
			'S_ABBC3_QR_BBCODES'	=> $this->config['abbc3_qr_bbcodes'],
			'S_ABBC3_AUTO_VIDEO'	=> $this->config['abbc3_auto_video'],
			'ABBC3_ICONS_TYPE'		=> $this->config['abbc3_icons_type'],
			'S_ABBC3_GOOGLE_FONTS'	=> "Droid Sans\nRoboto",
			'S_ABBC3_MEDIA_EMBED'	=> 0,
			'ABBC3_ICON_GROUPS'		=> [
				'ABBC3_BUNDLED_ICONS' => ['bold'],
				'ABBC3_CUSTOM_ICON_FILES' => ['badge.svg', 'bold.svg', 'user.png'],
			],
			'ABBC3_SAVED_ICONS'		=> [],
			'ABBC3_ICON_PATHS'		=> $icon_paths,
			'U_ACTION'				=> 'foo',
		];
		$this->template->expects(self::once())
			->method('assign_vars')
			->with(self::identicalTo($expected));

		$controller
			->set_u_action('foo')
			->handle();
		self::assertSame(['.svg', '.png'], $suffixes);
	}

	/**
	 * Verify that a valid ACP save returns the standard success notice.
	 */
	public function test_main_save()
	{
		self::$valid_form = true;

		$this->request->expects(self::once())
			->method('is_set_post')
			->with('abbc3_save_scope')
			->willReturn(true);
		$this->request->method('variable')->willReturnMap([
			['abbc3_save_scope', '', false, \phpbb\request\request_interface::REQUEST, 'setting'],
			['setting_name', '', false, \phpbb\request\request_interface::REQUEST, 'abbc3_bbcode_bar'],
			['setting_value', 0, false, \phpbb\request\request_interface::REQUEST, 0],
		]);

		$this->expectException('\RuntimeException');
		$this->expectExceptionCode(E_USER_NOTICE);
		$this->expectExceptionMessage('CONFIG_UPDATED');

		$this->acp_controller->handle();
	}

	/**
	 * Verify that a save with an invalid form token is rejected.
	 */
	public function test_main_save_error()
	{
		self::$valid_form = false;

		$this->request->expects(self::once())
			->method('is_set_post')
			->with('abbc3_save_scope')
			->willReturn(true);

		$this->expectException('\RuntimeException');
		$this->expectExceptionCode(E_USER_WARNING);
		$this->expectExceptionMessage($this->lang->lang('FORM_INVALID'));

		$this->acp_controller->handle();
	}

	/**
	 * Verify that an individual setting save leaves the other settings intact.
	 */
	public function test_setting_scope_saves_only_requested_setting()
	{
		self::$valid_form = true;
		$this->request->method('is_set_post')->willReturn(true);
		$this->request->method('variable')->willReturnMap([
			['abbc3_save_scope', '', false, \phpbb\request\request_interface::REQUEST, 'setting'],
			['setting_name', '', false, \phpbb\request\request_interface::REQUEST, 'abbc3_qr_bbcodes'],
			['setting_value', 0, false, \phpbb\request\request_interface::REQUEST, 0],
		]);
		$this->cache->expects(self::never())->method('destroy');

		try
		{
			$this->acp_controller->handle();
			self::fail('Expected autosave success response.');
		}
		catch (\RuntimeException $exception)
		{
			self::assertSame(E_USER_NOTICE, $exception->getCode());
			self::assertSame(0, $this->config['abbc3_qr_bbcodes']);
			self::assertSame(1, $this->config['abbc3_bbcode_bar']);
		}
	}

	/**
	 * Verify that changing a parser setting invalidates both formatter caches.
	 */
	public function test_parser_setting_purges_parser_and_renderer_caches()
	{
		self::$valid_form = true;
		$this->request->method('is_set_post')->willReturn(true);
		$this->request->method('variable')->willReturnMap([
			['abbc3_save_scope', '', false, \phpbb\request\request_interface::REQUEST, 'setting'],
			['setting_name', '', false, \phpbb\request\request_interface::REQUEST, 'abbc3_auto_video'],
			['setting_value', 0, false, \phpbb\request\request_interface::REQUEST, 0],
		]);
		$this->cache->expects(self::exactly(2))->method('destroy');

		try
		{
			$this->acp_controller->handle();
			self::fail('Expected autosave success response.');
		}
		catch (\RuntimeException $exception)
		{
			self::assertSame(E_USER_NOTICE, $exception->getCode());
			self::assertSame(0, $this->config['abbc3_auto_video']);
		}
	}

	/**
	 * Verify that toggling Pipe Tables invalidates the formatter caches.
	 */
	public function test_pipes_setting_invalidates_formatter_caches()
	{
		self::$valid_form = true;
		$repository = $this->createMock('\vse\abbc3\core\toolbar_repository');
		$repository->expects(self::never())->method('save_layout');
		$this->cache->expects(self::exactly(2))->method('destroy');
		$this->request->method('is_set_post')->willReturn(true);
		$this->request->method('variable')->willReturnMap([
			['abbc3_save_scope', '', false, \phpbb\request\request_interface::REQUEST, 'setting'],
			['setting_name', '', false, \phpbb\request\request_interface::REQUEST, 'abbc3_pipes'],
			['setting_value', 0, false, \phpbb\request\request_interface::REQUEST, 0],
		]);
		$controller = new \vse\abbc3\controller\acp_controller($this->cache, $this->config, $this->config_text, $this->ext_manager, $this->lang, $this->request, $this->template, '', '', $repository, $this->toolbar_registry, $this->db_tools);

		try
		{
			$controller->handle();
			self::fail('Expected autosave success response.');
		}
		catch (\RuntimeException $exception)
		{
			self::assertSame(E_USER_NOTICE, $exception->getCode());
			self::assertSame(0, $this->config['abbc3_pipes']);
		}
	}

	/**
	 * Verify that toolbar saves include internal buttons.
	 */
	public function test_toolbar_scope_saves_layout_with_internal_buttons()
	{
		self::$valid_form = true;
		$repository = $this->createMock('\vse\abbc3\core\toolbar_repository');
		$placements = [
			'primary' => ['core:bold'],
			'more' => ['action:plain'],
			'hidden' => ['action:pipes'],
		];
		$icons = ['core:bold' => 'bold'];
		$font_icons = ['core:bold' => 'star'];
		$repository->expects(self::once())->method('save_layout')->with($placements, $icons, $font_icons, [], true)->willReturn(true);
		$this->request->method('is_set_post')->willReturn(true);
		$this->request->method('variable')->willReturnMap([
			['abbc3_save_scope', '', false, \phpbb\request\request_interface::REQUEST, 'toolbar'],
			['toolbar_primary', [0 => ''], false, \phpbb\request\request_interface::REQUEST, $placements['primary']],
			['toolbar_more', [0 => ''], false, \phpbb\request\request_interface::REQUEST, $placements['more']],
			['toolbar_hidden', [0 => ''], false, \phpbb\request\request_interface::REQUEST, $placements['hidden']],
			['toolbar_icon', ['' => ''], false, \phpbb\request\request_interface::REQUEST, $icons],
			['toolbar_font_icon', ['' => ''], false, \phpbb\request\request_interface::REQUEST, $font_icons],
		]);
		$controller = new \vse\abbc3\controller\acp_controller($this->cache, $this->config, $this->config_text, $this->ext_manager, $this->lang, $this->request, $this->template, '', '', $repository, $this->toolbar_registry, $this->db_tools);

		try
		{
			$controller->handle();
			self::fail('Expected autosave success response.');
		}
		catch (\RuntimeException $exception)
		{
			self::assertSame(E_USER_NOTICE, $exception->getCode());
		}
	}

	/**
	 * Verify that invalid autosave requests are rejected.
	 *
	 * @dataProvider invalid_autosave_data
	 * @param string $scope Submitted autosave scope
	 * @param string $name Submitted setting name
	 * @param string|int $value Submitted setting value
	 */
	public function test_invalid_autosave_request_is_rejected($scope, $name, $value)
	{
		self::$valid_form = true;
		$this->request->method('is_set_post')->willReturn(true);
		$this->request->method('variable')->willReturnCallback(static function ($variable, $default) use ($scope, $name, $value) {
			return [
				'abbc3_save_scope' => $scope,
				'setting_name' => $name,
				'setting_value' => $value,
			][$variable] ?? $default;
		});

		$this->expectException('\RuntimeException');
		$this->expectExceptionCode(E_USER_WARNING);
		$this->expectExceptionMessage($this->lang->lang('FORM_INVALID'));
		$this->acp_controller->handle();
	}

	/**
	 * Provide invalid autosave scopes, setting names, and values.
	 *
	 * @return array Invalid autosave requests
	 */
	public static function invalid_autosave_data()
	{
		return [
			['unknown', '', ''],
			['setting', 'unknown_setting', '1'],
			['setting', 'abbc3_icons_type', 'gif'],
			['setting', 'abbc3_bbcode_bar', 2],
		];
	}

	public static function save_google_fonts_data()
	{
		return [
			['', '', E_USER_NOTICE, 'CONFIG_UPDATED'],
			['Droid Sans', '["Droid Sans"]', E_USER_NOTICE, 'CONFIG_UPDATED'],
			["Droid Sans\nRoboto", '["Droid Sans","Roboto"]', E_USER_NOTICE, 'CONFIG_UPDATED'],
			['Droid Sans, Roboto', '["Droid Sans","Roboto"]', E_USER_NOTICE, 'CONFIG_UPDATED'],
			["Droid   Sans\nRoboto\nDroid Sans", '["Droid Sans","Roboto"]', E_USER_NOTICE, 'CONFIG_UPDATED'],
			["\n\nDroid Sans\n\nRoboto\n\n", '["Droid Sans","Roboto"]', E_USER_NOTICE, 'CONFIG_UPDATED'],
			["Droid Sans\nRoboto\nBad<script>", '["Droid Sans","Roboto"]', E_USER_WARNING, 'ABBC3_INVALID_FONT'],
			['Bad<script>', '["Droid Sans","Roboto"]', E_USER_WARNING, 'ABBC3_INVALID_FONT'],
		];
	}

	/**
	 * @dataProvider save_google_fonts_data
	 * @param $input
	 * @param $expected
	 * @param $error
	 * @param $error_message
	 */
	public function test_save_google_fonts($input, $expected, $error, $error_message)
	{
		self::$valid_form = true;

		$this->request->method('is_set_post')->willReturn(true);

		$this->request->expects(self::exactly(2))
			->method('variable')
			->willReturnMap([
				['abbc3_save_scope', '', false, \phpbb\request\request_interface::REQUEST, 'fonts'],
				['abbc3_google_fonts', '', true, \phpbb\request\request_interface::REQUEST, $input],
			]);

		try {
			$this->acp_controller->handle();
		} catch (\RuntimeException $e) {
			$this->assertSame($expected, $this->config_text->get('abbc3_google_fonts'));
			$this->assertEquals($error, $e->getCode());
			$this->assertEquals($error_message, $e->getMessage());
		}
	}

	public function test_unchanged_google_fonts_are_not_checked_remotely()
	{
		$this->save_google_fonts_request("Droid Sans\nRoboto");

		$this->assertSame(0, self::$font_header_calls);
	}

	public function test_google_font_uses_css2_endpoint_and_bounded_timeout()
	{
		$this->save_google_fonts_request('Noto Sans JP');

		$this->assertSame(1, self::$font_header_calls);
		$this->assertSame(
			'https://fonts.googleapis.com/css2?family=Noto%20Sans%20JP&display=swap',
			self::$font_url
		);
		$this->assertSame(5, self::$font_context_options['http']['timeout']);
		$this->assertSame('["Noto Sans JP"]', $this->config_text->get('abbc3_google_fonts'));
	}

	public function test_invalid_remote_google_font_preserves_stored_fonts()
	{
		self::$font_headers = ['HTTP/1.1 400 Bad Request'];

		$exception = $this->save_google_fonts_request('Not A Google Font');

		$this->assertSame(E_USER_WARNING, $exception->getCode());
		$this->assertStringContainsString('ABBC3_INVALID_FONT', $exception->getMessage());
		$this->assertSame('["Droid Sans","Roboto"]', $this->config_text->get('abbc3_google_fonts'));
	}

	public function test_unavailable_google_fonts_preserves_stored_fonts()
	{
		self::$font_headers = false;

		$exception = $this->save_google_fonts_request('Noto Sans JP');

		$this->assertSame(E_USER_WARNING, $exception->getCode());
		$this->assertStringContainsString('ABBC3_FONT_CHECK_FAILED', $exception->getMessage());
		$this->assertSame('["Droid Sans","Roboto"]', $this->config_text->get('abbc3_google_fonts'));
	}

	public function test_google_font_uses_final_redirect_status()
	{
		self::$font_headers = [
			'HTTP/1.1 302 Found',
			'Location: https://fonts.googleapis.com/example',
			'HTTP/2 200',
		];

		$this->save_google_fonts_request('Noto Sans JP');

		$this->assertSame('["Noto Sans JP"]', $this->config_text->get('abbc3_google_fonts'));
	}

	/**
	 * Submit an ACP save request with Google font data.
	 *
	 * @param string $fonts
	 * @return \RuntimeException
	 */
	protected function save_google_fonts_request($fonts)
	{
		self::$valid_form = true;

		$this->request->method('is_set_post')->willReturn(true);
		$this->request->method('variable')->willReturnMap([
			['abbc3_save_scope', '', false, \phpbb\request\request_interface::REQUEST, 'fonts'],
			['abbc3_google_fonts', '', true, \phpbb\request\request_interface::REQUEST, $fonts],
		]);

		try
		{
			$this->acp_controller->handle();
		}
		catch (\RuntimeException $exception)
		{
			return $exception;
		}

		$this->fail('Expected save_settings() to throw a status exception.');
	}

	public function test_info()
	{
		$info_class = new \vse\abbc3\acp\abbc3_info();
		$info_array = $info_class->module();
		self::assertArrayHasKey('filename', $info_array);
		self::assertEquals('\vse\abbc3\acp\abbc3_module', $info_array['filename']);
		self::assertEquals('ACP_ABBC3_SETTINGS', $info_array['modes']['settings']['title']);
	}
}

/**
 * Mock check_form_key()
 * Note: use the same namespace as the controller
 *
 * @return bool
 */
function check_form_key($form_name)
{
	return acp_test::$valid_form ?? \check_form_key($form_name);
}

/**
 * Mock add_form_key()
 * Note: use the same namespace as the controller
 */
function add_form_key($form_name)
{
	if (acp_test::$valid_form === null)
	{
		\add_form_key($form_name);
	}
}

/**
 * Mock get_headers() without making network requests.
 *
 * @param string $url
 * @param bool $associative
 * @param resource|null $context
 * @return array|false
 */
function get_headers($url, $associative = false, $context = null)
{
	acp_test::$font_header_calls++;
	acp_test::$font_url = $url;
	acp_test::$font_context_options = stream_context_get_options($context);
	return acp_test::$font_headers;
}
