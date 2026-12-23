<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\tests\core;

use phpbb\auth\auth;
use phpbb\cache\driver\dummy;
use phpbb\config\config;
use phpbb\config\db_text;
use phpbb\db\tools\tools_interface;
use phpbb\event\dispatcher;
use phpbb\extension\manager;
use phpbb\filesystem\filesystem;
use phpbb\finder\factory as finder_factory;
use phpbb\form\form_helper;
use phpbb\language\language;
use phpbb\path_helper;
use phpbb\request\request;
use phpbb\routing\helper;
use phpbb\routing\resources_locator\resources_locator_interface;
use phpbb\routing\router;
use phpbb\symfony_request;
use phpbb\template\assets_bag;
use phpbb\template\context;
use phpbb\template\twig\environment;
use phpbb\template\twig\extension;
use phpbb\template\twig\loader;
use phpbb\template\twig\twig;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Routing\Loader\YamlFileLoader;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use vse\abbc3\controller\acp_controller;
use vse\abbc3\controller\acp_test;
use vse\abbc3\controller\wizard;
use vse\abbc3\core\acp_manager;
use vse\abbc3\core\bbcodes_config;
use vse\abbc3\core\bbcodes_display;
use vse\abbc3\core\bbcodes_help;
use vse\abbc3\core\toolbar_registry;
use vse\abbc3\core\toolbar_repository;
use vse\abbc3\event\acp_listener;
use vse\abbc3\event\listener;

class toolbar_integration_test extends acp_base
{
	private $config;
	private $config_text;
	private $context;
	private $template;
	private $filesystem;
	private $manager;
	private $dispatcher;
	private $repository;
	private $registry;

	public function getDataSet()
	{
		return new \PHPUnit\DbUnit\DataSet\CompositeDataSet([
			parent::getDataSet(),
			$this->createXMLDataSet(__DIR__ . '/fixtures/toolbar_integration.xml'),
		]);
	}

	protected function setUp(): void
	{
		parent::setUp();
		global $phpbb_root_path, $phpEx, $phpbb_dispatcher;

		$this->request = new request(null, false);
		$this->request->overwrite('SCRIPT_NAME', '/app.php', request::SERVER);
		$this->config = new config([
			'version' => PHPBB_VERSION,
			'force_server_vars' => 0,
			'enable_mod_rewrite' => 0,
			'abbc3_bbcode_bar' => 1,
			'abbc3_pipes' => 1,
			'abbc3_qr_bbcodes' => 1,
			'abbc3_auto_video' => 0,
			'abbc3_icons_type' => 'png',
			'allow_cdn' => 1,
		]);
		$this->config_text = new db_text($this->db, CONFIG_TEXT_TABLE);
		$this->filesystem = new filesystem();
		$this->dispatcher = $phpbb_dispatcher = new dispatcher();
		$this->manager = new manager(new Container(), $this->db, $this->config, new finder_factory(null, false, $phpbb_root_path, $phpEx), EXT_TABLE, $phpbb_root_path);
		$path_helper = new path_helper(new symfony_request($this->request), $this->request, $phpbb_root_path, $phpEx);
		$this->context = new context();
		$environment = new environment(new assets_bag(), $this->config, $this->filesystem, $path_helper, '', null, new loader(), $this->dispatcher, ['cache' => false]);
		$environment->getLoader()->setPaths($phpbb_root_path . 'ext/vse/abbc3/styles/prosilver/template', 'vse_abbc3');
		$environment->getLoader()->addPath($phpbb_root_path . 'ext/vse/abbc3/styles/all/template', 'vse_abbc3');
		$this->template = new twig($path_helper, $this->config, $this->context, $environment, '', $this->user, [new extension($this->context, $environment, $this->lang)]);
		$this->repository = new toolbar_repository($this->db, 'phpbb_');
		$this->registry = new toolbar_registry($this->repository);
		$this->user->data['user_id'] = 2;
	}

	public static function custom_icon_fallbacks()
	{
		if (version_compare(PHPBB_VERSION, '4.0.0-a1', '<'))
		{
			return [
				'ABBC3 font icon overrides image' => ['highlight', 'star', null, 'font-icon', 'fa-star'],
				'ABBC3 image' => ['highlight', '', null, 'icon', '/images/icons/highlight.png'],
				'text with no icon' => ['', '', null, 'text', 'class="abbc3-control__fallback">highlight</span>'],
				'text with missing image' => ['missing-highlight-icon', '', null, 'text', 'class="abbc3-control__fallback">highlight</span>'],
			];
		}

		return [
			'ABBC3 font icon overrides image and native icon' => ['highlight', 'star', 'heart', 'font-icon', 'fa-star'],
			'ABBC3 image overrides native icon' => ['highlight', '', 'heart', 'icon', '/images/icons/highlight.png'],
			'native icon with no ABBC3 icon' => ['', '', 'heart', 'font-icon', 'fa-heart'],
			'native icon with missing ABBC3 image' => ['missing-highlight-icon', '', 'heart', 'font-icon', 'fa-heart'],
			'text without the phpBB 4 icon field' => ['', '', null, 'text', 'class="abbc3-control__fallback">highlight</span>'],
		];
	}

	/** @dataProvider custom_icon_fallbacks */
	public function test_posting_events_produce_editor_buttons_and_redacted_results($image, $font_icon, $native_icon, $control_style, $expected_markup)
	{
		global $phpbb_root_path, $phpEx, $phpbb_extension_manager;
		$phpbb_extension_manager = $this->manager;
		$this->config_text->set('abbc3_google_fonts', '["Roboto", " Open Sans ", "Roboto", ""]');

		// Use the extension's routing file and the real URL generator without a compiled route cache.
		$router = new class(new Container(), new class implements resources_locator_interface {
			public function locate_resources()
			{
				return ['ext/vse/abbc3/config/routing.yml'];
			}
		}, new YamlFileLoader(new FileLocator($phpbb_root_path)), $phpEx, '', '', '') extends router {
			protected function create_dumped_url_generator()
			{
				$this->create_new_url_generator();
			}
		};
		$display = new bbcodes_display(new auth(), $this->config, $this->db, $this->manager, $this->user, $this->repository);
		$toolbar = new listener(
			new bbcodes_config(),
			$display,
			new bbcodes_help($display, $this->config, $this->db, $this->lang, $this->template),
			$this->config,
			$this->config_text,
			new helper($this->config, $router, new symfony_request($this->request), $this->request, $phpbb_root_path, $phpEx),
			$this->lang,
			$this->template,
			$this->user,
			$phpbb_root_path,
			$phpEx,
			$this->registry
		);
		$this->dispatcher->addSubscriber($toolbar);

		$this->repository->sync_bbcode(13, 'font=');
		$this->repository->sync_bbcode(14, 'highlight=');
		$this->repository->sync_bbcode(17, 'sup');
		$this->db->sql_query("INSERT INTO phpbb_abbc3_toolbar (button_key, button_type) VALUES ('action:pipes', 'action')");
		$media = 'extension:phpbb/mediaembed:media';
		$this->db->sql_query("INSERT INTO phpbb_abbc3_toolbar (button_key, button_type) VALUES ('$media', 'extension')");
		$this->repository->set_group_ids(17, []);
		$this->repository->save_layout(
			['primary' => ['bbcode:font', $media], 'more' => ['bbcode:highlight', 'bbcode:sup', 'action:pipes']],
			['bbcode:highlight' => $image],
			['bbcode:highlight' => $font_icon, 'bbcode:sup' => 'star']
		);

		foreach ([
			[13, 'font=', '[font={INTTEXT}]{TEXT}[/font]', 'Font &amp; family', true],
			[14, 'highlight=', '[highlight={COLOR}]{TEXT}[/highlight]', 'Highlight', true],
			[15, 'align=', '[align={IDENTIFIER}]{TEXT}[/align]', 'Align', false],
			[17, 'sup', '[sup]{TEXT}[/sup]', 'Superscript', true],
		] as [$id, $tag, $match, $label, $allowed])
		{
			$result = $this->dispatcher->trigger_event('core.display_custom_bbcodes_modify_row', [
				'custom_tags' => ['BBCODE_HELPLINE' => $label] + ($id === 14 && $native_icon !== null ? ['BBCODE_FONT_ICON' => $native_icon] : []),
				'row' => ['bbcode_id' => $id, 'bbcode_tag' => $tag, 'bbcode_match' => $match],
			]);
			self::assertSame($allowed, $result['custom_tags']['S_CUSTOM_BBCODE_ALLOWED'], $tag);
		}
		$this->dispatcher->trigger_event('core.display_custom_bbcodes', []);

		$blocks = $this->context->get_data_ref();
		self::assertSame(['font', 'button'], array_column($blocks['abbc3_primary'], 'TYPE'));
		self::assertSame(['Font & family', 'BBCODE_MEDIA_HELP'], array_column($blocks['abbc3_primary'], 'LABEL'));
		self::assertSame(['highlight', 'sup', 'pipes'], array_column($blocks['abbc3_more'], 'NAME'));
		self::assertSame(['[highlight=yellow]', '[sup]', ''], array_column($blocks['abbc3_more'], 'OPEN'));
		self::assertSame(['[/highlight]', '[/sup]', ''], array_column($blocks['abbc3_more'], 'CLOSE'));
		self::assertSame(['', '', 'wizard'], array_column($blocks['abbc3_more'], 'ACTION'));
		self::assertSame([$font_icon, 'star', ''], array_column($blocks['abbc3_more'], 'FONT_ICON'));
		self::assertSame(['Open Sans', 'Roboto'], $this->context->retrieve_var('ABBC3_BBCODE_FONTS')['ABBC3_GOOGLE_FONTS']);
		self::assertStringContainsString('/wizard/bbcode/url', $this->context->retrieve_var('UA_ABBC3_URL_WIZARD'));

		$this->lang->add_lang('abbc3', 'vse/abbc3');
		$this->template->set_filenames(['body' => '@vse_abbc3/abbc3_posting_buttons.html']);
		$html = $this->template->assign_display('body');
		$document = new \DOMDocument();
		$document->loadHTML($html);
		$xpath = new \DOMXPath($document);
		$highlight = $xpath->query('//button[@data-abbc3-name="highlight"]')->item(0);
		self::assertInstanceOf(\DOMElement::class, $highlight);
		self::assertSame('abbc3-control abbc3-control--' . $control_style, $highlight->getAttribute('class'));
		self::assertStringContainsString($expected_markup, $document->saveHTML($highlight));
		$pipes_button = 'data-abbc3-name="pipes"';
		self::assertStringContainsString($pipes_button, $html);
		$media_button = 'data-abbc3-name="media"';
		self::assertStringNotContainsString($media_button, $this->template->assign_display('body'));
		$this->template->assign_var('S_BBCODE_MEDIA', true);
		self::assertStringContainsString($media_button, $this->template->assign_display('body'));
		self::assertSame('[media]', $blocks['abbc3_primary'][1]['OPEN']);
		self::assertSame('wizard', $blocks['abbc3_primary'][1]['ACTION']);
		$this->template->assign_var('S_ABBC3_PIPES', false);
		self::assertStringNotContainsString($pipes_button, $this->template->assign_display('body'));
		self::assertContains('action:pipes', array_column($this->registry->get_admin_buttons()['more'], 'key'));
		$this->template->assign_var('S_ABBC3_PIPES', true);
		self::assertStringContainsString($pipes_button, $this->template->assign_display('body'));
		$this->repository->save_layout(['primary' => ['action:pipes']], [], []);
		self::assertSame(['action:pipes'], array_column($this->registry->get_editor_buttons()['primary'], 'key'));
		$this->repository->save_layout(['hidden' => ['action:pipes']], [], []);
		self::assertContains('action:pipes', array_column($this->registry->get_admin_buttons()['hidden'], 'key'));
		self::assertSame([], $this->registry->get_editor_buttons()['primary']);

		$this->user->data['user_id'] = ANONYMOUS;
		$result = $this->dispatcher->trigger_event('core.search_modify_post_row', [
			'row' => ['post_text' => '<r>public<HIDDEN>private</HIDDEN></r>', 'bbcode_uid' => 'abc', 'post_id' => 10],
		]);
		self::assertSame(['post_text' => '<r>public<HIDDEN> </HIDDEN></r>', 'bbcode_uid' => 'abc', 'post_id' => 10], $result['row']);
	}

	public function test_template_hooks_wrap_toolbar_controls_and_wizard()
	{
		global $phpbb_root_path;
		$manager = $this->createMock(manager::class);
		$manager->method('all_enabled')->willReturn(['test/hooks' => '/unused/']);
		$button_prefix = 'vse_abbc3_posting_editor_buttons_';
		$wizard_prefix = 'vse_abbc3_posting_editor_wizard_';
		$templates = [];
		foreach ([
			$button_prefix . 'before' => '<span id="outer-before"></span>',
			$button_prefix . 'after' => '<span id="outer-after"></span>',
			$button_prefix . 'custom_tags_before' => '<input type="button" class="abbc3_button" name="adddiagram" onclick="bbfontstyle(\'[diagram]\', \'[/diagram]\');">',
			$button_prefix . 'custom_tags_prepend' => '{% if HOOK_CONTROLS %}<button type="button" id="custom-prepend">Prepend</button>{% endif %}',
			$button_prefix . 'custom_tags_append' => '{% if HOOK_CONTROLS %}<button type="button" id="custom-append">Append</button>{% endif %}',
			$wizard_prefix . 'before' => '<span id="wizard-before"></span>',
			$wizard_prefix . 'after' => '<span id="wizard-after"></span>',
		] as $name => $markup)
		{
			$templates['@test_hooks/event/' . $name . '.html'] = $markup;
		}
		$files = new loader();
		$files->addPath($phpbb_root_path . 'ext/vse/abbc3/styles/all/template', 'vse_abbc3');
		$path_helper = new path_helper(new symfony_request($this->request), $this->request, $phpbb_root_path, 'php');
		$environment = new environment(new assets_bag(), $this->config, $this->filesystem, $path_helper, '', $manager, new ChainLoader([new ArrayLoader($templates), $files]), $this->dispatcher, ['cache' => false, 'debug' => true]);
		$environment->addExtension(new extension($this->context, $environment, $this->lang));

		$template = '@vse_abbc3/abbc3_posting_buttons.html';
		$html = $environment->render($template, ['HOOK_CONTROLS' => true]);
		$document = new \DOMDocument();
		$document->loadHTML($html);
		$xpath = new \DOMXPath($document);
		self::assertSame(1, $xpath->query('//*[@id="outer-before"]/following-sibling::*[1][@data-abbc3-toolbar]')->length);
		self::assertSame(1, $xpath->query('//*[@data-abbc3-toolbar]/following-sibling::*[1][@id="outer-after"]')->length);
		self::assertSame(1, $xpath->query('//*[@role="toolbar"]//*[@data-abbc3-hook-controls]/input[@name="adddiagram"]')->length);
		self::assertSame(1, $xpath->query('//*[@data-abbc3-more-toggle]')->length);
		self::assertSame(1, $xpath->query('//*[@data-abbc3-more-tray]//*[@id="custom-prepend"]')->length);
		self::assertSame(1, $xpath->query('//*[@data-abbc3-more-tray]//*[@id="custom-append"]')->length);
		self::assertSame(1, $xpath->query('//*[@id="wizard-before"]/following-sibling::*[1][@id="bbcode_wizard"]')->length);
		self::assertSame(1, $xpath->query('//*[@id="bbcode_wizard"]/following-sibling::*[1][@id="wizard-after"]')->length);
		self::assertStringNotContainsString('data-abbc3-more-toggle', $environment->render($template));
	}

	public static function composer_availability()
	{
		return [
			'Media Embed unavailable, Pipes disabled' => [false, 1, 0, false],
			'Media Embed active with its BBCode disabled, Pipes enabled' => [true, 0, 1, false],
			'Media BBCode enabled, Pipes disabled' => [true, 1, 0, true],
		];
	}

	/** @dataProvider composer_availability */
	public function test_composer_availability_preserves_complete_layout($mediaembed_enabled, $media_setting, $pipes_setting, $media_available)
	{
		$language_files = [['posting', null], ['acp_abbc3', 'vse/abbc3']];
		if ($media_available)
		{
			$language_files[] = ['common', 'phpbb/mediaembed'];
		}
		$this->lang = $this->createMock(language::class);
		$loaded_language_files = [];
		$this->lang->expects(self::exactly(count($language_files)))
			->method('add_lang')
			->willReturnCallback(function (...$args) use (&$loaded_language_files) {
				$loaded_language_files[] = $args;
			});

		$media = 'extension:phpbb/mediaembed:media';
		$this->db->sql_query("INSERT INTO phpbb_abbc3_toolbar (button_key, button_type, placement, sort_order, icon) VALUES
			('core:bold', 'core', 'primary', 1, 'bold'),
			('$media', 'extension', 'primary', 2, 'media'),
			('action:pipes', 'action', 'primary', 3, 'pipes')");
		$this->config->set('media_embed_bbcode', $media_setting);
		$this->config->set('abbc3_pipes', $pipes_setting);
		$manager = $this->createMock(manager::class);
		$manager->method('is_enabled')->with('phpbb/mediaembed')->willReturn($mediaembed_enabled);
		$manager->method('get_finder')->willReturn($this->manager->get_finder());
		$db_tools = $this->createMock(tools_interface::class);
		$db_tools->expects(self::once())->method('sql_column_exists')->with(BBCODES_TABLE, 'bbcode_font_icon')->willReturn(false);
		$this->controller($manager, $db_tools)->handle();
		self::assertSame($language_files, $loaded_language_files);
		self::assertArrayNotHasKey('bbcode_font_icon', $this->repository->get_layout()['bbcode:highlight']);

		$rows = $this->context->get_data_ref()['toolbar_primary'];
		self::assertSame(['core:bold', $media, 'action:pipes'], array_column($rows, 'KEY'));
		self::assertSame([true, $media_available, (bool) $pipes_setting], array_column($rows, 'AVAILABLE'));
		self::assertSame(['bold', 'media', 'pipes'], array_column($rows, 'ICON'));
		$icons = $this->context->retrieve_var('ABBC3_ICON_PATHS');
		foreach (['png', 'svg'] as $format)
		{
			self::assertStringEndsWith('/media.' . $format, $icons[$format]['media']);
			self::assertStringEndsWith('/pipes.' . $format, $icons[$format]['pipes']);
		}
		self::assertTrue($this->repository->save_layout([
			'primary' => [$media, 'action:pipes'],
			'more' => ['core:bold', 'bbcode:font', 'bbcode:highlight', 'bbcode:align', 'bbcode:float', 'bbcode:sup'],
		], [], [], [], true));
		$layout = $this->repository->get_layout();
		self::assertSame('primary', $layout[$media]['placement']);
		self::assertSame(1, (int) $layout[$media]['sort_order']);
		self::assertSame('pipes', $layout['action:pipes']['icon']);
	}

	public function test_acp_custom_bbcode_events_persist_groups_and_placement()
	{
		$listener = new acp_listener(new acp_manager($this->db, $this->group_helper, $this->request, $this->repository), $this->lang, $this->template);
		$this->dispatcher->addSubscriber($listener);
		$this->request->overwrite('bbcode_group', ['2', '2', '3']);
		$this->dispatcher->trigger_event('core.acp_bbcodes_modify_create_after', [
			'bbcode_id' => '13',
			'sql_ary' => ['bbcode_tag' => 'font=', 'display_on_posting' => 1],
		]);
		self::assertSame([2, 3], $this->repository->get_group_ids(13));
		self::assertSame('more', $this->repository->get_layout()['bbcode:font']['placement']);

		$this->request->overwrite('bbcode_group', '');
		$this->dispatcher->trigger_event('core.acp_bbcodes_modify_create_after', [
			'bbcode_id' => 13,
			'sql_ary' => ['bbcode_tag' => 'font=', 'display_on_posting' => 0],
		]);
		self::assertSame([], $this->repository->get_group_ids(13));
		self::assertSame('hidden', $this->repository->get_layout()['bbcode:font']['placement']);

		$this->dispatcher->trigger_event('core.acp_bbcodes_delete_after', ['bbcode_id' => 13]);
		self::assertArrayNotHasKey('bbcode:font', $this->repository->get_layout());
	}

	public function test_acp_displays_saved_placements_and_icons()
	{
		$this->repository->sync_bbcode(13, 'font=');
		$this->repository->sync_bbcode(14, 'highlight=');
		$this->repository->sync_bbcode(15, 'align=');
		$this->repository->save_layout(
			['primary' => ['bbcode:font'], 'more' => [toolbar_repository::SEPARATOR, 'bbcode:highlight']],
			['bbcode:font' => 'custom-font'],
			['bbcode:highlight' => 'fa-star']
		);
		$this->controller()->handle();

		self::assertTrue($this->lang->is_set('BBCODE_B_HELP'));
		$blocks = $this->context->get_data_ref();
		self::assertSame(['bbcode:font'], array_column($blocks['toolbar_primary'], 'KEY'));
		self::assertSame(['custom-font'], array_column($blocks['toolbar_primary'], 'ICON'));
		self::assertSame(['separator:more:1', 'bbcode:highlight', 'bbcode:float', 'bbcode:sup'], array_column($blocks['toolbar_more'], 'KEY'));
		self::assertSame(['', 'star', '', ''], array_column($blocks['toolbar_more'], 'FONT_ICON'));
		self::assertSame('', $blocks['toolbar_more'][0]['CONDITION']);
		self::assertTrue($blocks['toolbar_more'][0]['AVAILABLE']);
		self::assertSame(['bbcode:align'], array_column($blocks['toolbar_hidden'], 'KEY'));
	}

	public function test_opening_abbc3_settings_reconciles_bbcodes_changed_outside_the_acp()
	{
		$this->repository->sync_bbcode(17, 'sup');
		self::assertArrayHasKey('bbcode:sup', $this->repository->get_layout());
		self::assertNotEmpty($this->repository->get_group_ids(17));
		$this->db->sql_query('DELETE FROM ' . BBCODES_TABLE . ' WHERE bbcode_id = 17');

		foreach ([80 => ['hide', 1], 81 => ['conceal', 0]] as $id => [$tag, $display])
		{
			$this->db->sql_query('INSERT INTO ' . BBCODES_TABLE . ' ' . $this->db->sql_build_array('INSERT', [
				'bbcode_id' => $id,
				'bbcode_tag' => $tag,
				'bbcode_helpline' => '',
				'bbcode_match' => "[$tag]{TEXT}[/$tag]",
				'bbcode_tpl' => '{TEXT}',
				'first_pass_match' => '',
				'first_pass_replace' => '',
				'second_pass_match' => '',
				'second_pass_replace' => '',
				'display_on_posting' => $display,
			]));
		}

		$this->registry->add_custom(['name' => 'hide', 'tag' => 'hide', 'bbcode_id' => 80]);
		$before = $this->db->sql_num_queries();
		self::assertSame(['bbcode:hide'], array_column($this->registry->get_editor_buttons()['more'], 'key'));
		self::assertSame($before, $this->db->sql_num_queries());
		self::assertArrayNotHasKey('bbcode:hide', $this->repository->get_layout());

		$this->controller()->handle();
		$blocks = $this->context->get_data_ref();
		self::assertContains('bbcode:hide', array_column($blocks['toolbar_more'], 'KEY'));
		self::assertContains('bbcode:conceal', array_column($blocks['toolbar_hidden'], 'KEY'));
		self::assertNotContains('bbcode:sup', array_column($blocks['toolbar_more'], 'KEY'));
		self::assertSame(['bbcode:hide'], array_column($this->registry->get_editor_buttons()['more'], 'key'));

		$layout = $this->repository->get_layout();
		self::assertArrayNotHasKey('bbcode:sup', $layout);
		self::assertSame([], $this->repository->get_group_ids(17));
		$this->controller()->handle();
		self::assertSame($layout, $this->repository->get_layout());
	}

	public static function media_sites()
	{
		return [
			'YouTube preferred over alphabetic first' => [['youtube', 'vimeo'], false, ['Vimeo', 'YouTube'], 'YouTube'],
			'custom YouTube BBCode takes precedence' => [['youtube', 'vimeo'], true, ['Vimeo'], 'Vimeo'],
			'no eligible sites' => [[], false, [], ''],
		];
	}

	/** @dataProvider media_sites */
	public function test_wizard_renders_real_media_sites(array $sites, $youtube_bbcode, array $options, $selected)
	{
		global $phpbb_root_path, $phpEx, $config;
		$config = $this->config;
		$config->set('server_protocol', 'https://');
		$config->set('server_name', 'example.test');
		$config->set('server_port', 443);
		$config->set('script_path', '');
		$config->set('cookie_secure', 1);
		$this->db->sql_query('DELETE FROM ' . BBCODES_TABLE);
		$this->config->set('allowed_schemes_links', 'http,https');
		$this->lang->add_lang('abbc3', 'vse/abbc3');
		$this->request->overwrite('HTTP_X_REQUESTED_WITH', 'XMLHttpRequest', request::SERVER);
		$this->dispatcher->addListener('core.text_formatter_s9e_configure_after', static function ($event) use ($sites, $youtube_bbcode) {
			foreach ($sites as $site)
			{
				$event['configurator']->MediaEmbed->add($site);
			}
			if ($youtube_bbcode)
			{
				$event['configurator']->BBCodes->add('youtube', []);
			}
		});
		$auth = new auth();
		$cache = new dummy();
		$logging = new \phpbb\log\log($this->db, $this->user, $auth, $this->dispatcher, $phpbb_root_path, 'adm/', $phpEx, LOG_TABLE);
		$data_access = new \phpbb\textformatter\data_access($this->db, BBCODES_TABLE, SMILIES_TABLE, STYLES_TABLE, WORDS_TABLE, $phpbb_root_path . 'styles/');
		$formatter = new \phpbb\textformatter\s9e\factory($data_access, $cache, $this->dispatcher, $this->config, new \phpbb\textformatter\s9e\link_helper(), $logging, sys_get_temp_dir(), '_parser', '_renderer');

		// Render the real template without starting phpBB's full page header and footer.
		$renderer = new class($this->template) extends \phpbb\controller\helper {
			private $wizard_template;

			public function __construct(twig $template)
			{
				$this->wizard_template = $template;
			}

			public function render($template_file, $page_title = '', $status_code = 200, $display_online_list = false, $item_id = 0, $item = 'forum', $send_headers = false)
			{
				$this->wizard_template->set_filenames(['body' => $template_file]);
				return new \Symfony\Component\HttpFoundation\Response($this->wizard_template->assign_display('body'), $status_code);
			}
		};
		$response = (new wizard($cache, $renderer, $this->request, $this->template, $formatter))->bbcode_wizard('bbvideo');
		$html = new \DOMDocument();
		$html->loadHTML($response->getContent());
		$document = new \DOMXPath($html);
		$labels = [];
		foreach ($document->query('//select[@id="bbvideo_wizard_sites"]/option') as $option)
		{
			$labels[] = $option->textContent;
		}
		self::assertSame(200, $response->getStatusCode());
		self::assertSame($options, $labels);
		self::assertSame($selected, $document->evaluate('string(//option[@selected])'));
		self::assertSame(
			$document->evaluate('string(//option[@selected]/@value)'),
			$document->evaluate('string(//input[@id="bbvideo_wizard_example"]/@value)')
		);
	}

	public static function acp_submissions()
	{
		return [
			'valid icon choice' => ['setting', ['setting_name' => 'abbc3_icons_type', 'setting_value' => 'svg'], true, E_USER_NOTICE, 'svg', 'more'],
			'invalid icon choice' => ['setting', ['setting_name' => 'abbc3_icons_type', 'setting_value' => 'jpg'], true, E_USER_WARNING, 'png', 'more'],
			'invalid form token' => ['setting', ['setting_name' => 'abbc3_icons_type', 'setting_value' => 'svg'], false, E_USER_WARNING, 'png', 'more', 'FORM_INVALID'],
			'toolbar placement' => ['toolbar', [
				'toolbar_primary' => ['bbcode:font'],
				'toolbar_more' => ['bbcode:highlight', 'bbcode:align', 'bbcode:float', 'bbcode:sup'],
			], true, E_USER_NOTICE, 'png', 'primary'],
			'stale toolbar requires reload' => ['toolbar', ['toolbar_hidden' => ['bbcode:old_font']], true, E_USER_WARNING, 'png', 'more', 'ABBC3_TOOLBAR_RELOAD'],
		];
	}

	/** @dataProvider acp_submissions */
	public function test_acp_submission_changes_only_allowed_settings($scope, array $input, $valid_token, $status, $icon_type, $placement, $message = null)
	{
		$this->repository->sync_bbcode(13, 'font=');
		$controller = $this->controller();
		$controller->handle();
		$fields = new \DOMDocument();
		$fields->loadHTML($this->context->retrieve_var('S_FORM_TOKEN'));
		$form = new \DOMXPath($fields);
		$created = (int) $form->evaluate('string(//input[@name="creation_time"]/@value)');
		$token = $form->evaluate('string(//input[@name="form_token"]/@value)');
		self::assertGreaterThan(0, $created);
		self::assertNotSame('', $token);
		// phpBB requires the form token to be at least one second old.
		if ($valid_token && $created === time())
		{
			sleep(1);
		}
		$input += [
			'abbc3_save_scope' => $scope,
			'creation_time' => $created,
			'form_token' => $valid_token ? $token : 'invalid',
		];
		foreach ($input as $name => $value)
		{
			$this->request->overwrite($name, $value);
			$this->request->overwrite($name, $value, request::POST);
		}
		try
		{
			$controller->handle();
			self::fail('An ACP autosave should report its result.');
		}
		catch (\RuntimeException $exception)
		{
			self::assertSame($status, $exception->getCode());
			if ($message !== null)
			{
				self::assertSame($this->lang->lang($message), $exception->getMessage());
			}
		}

		self::assertSame($icon_type, (new \phpbb\config\db($this->db, new dummy(), CONFIG_TABLE))['abbc3_icons_type']);
		self::assertSame($placement, (new toolbar_repository($this->db, 'phpbb_'))->get_layout()['bbcode:font']['placement']);
	}

	private function controller(?manager $manager = null, ?tools_interface $db_tools = null)
	{
		global $phpbb_extension_manager, $config, $request, $template, $phpbb_dispatcher, $phpbb_container;
		$phpbb_extension_manager = $this->manager;
		$config = new \phpbb\config\db($this->db, new dummy(), CONFIG_TABLE);
		foreach ($this->config as $name => $value)
		{
			$config->set($name, $value);
		}
		$config->set('form_token_lifetime', 7200);
		$phpbb_container = new Container();
		$phpbb_container->set('form_helper', new form_helper($config, $this->request, $this->user));

		$request = $this->request;
		$template = $this->template;
		$phpbb_dispatcher = $this->dispatcher;
		if (class_exists(acp_test::class, false))
		{
			acp_test::$valid_form = null;
		}
		if ($db_tools === null)
		{
			$db_tools = $this->createMock(tools_interface::class);
			$db_tools->method('sql_column_exists')->willReturn(false);
		}
		return new acp_controller(new dummy(), $config, $this->config_text, $manager ?? $this->manager, $this->lang, $this->request, $this->template, 'parser', 'renderer', $this->repository, $this->registry, $db_tools);
	}

}
