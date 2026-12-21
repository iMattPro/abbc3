<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2016 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\tests\system;

use phpbb\cache\driver\file;
use phpbb\cache\service as cache_service;
use phpbb\config\db_text;
use phpbb\db\migration\helper;
use phpbb\db\migration\tool\config as config_tool;
use phpbb\db\migrator;
use phpbb\db\tools\factory;
use phpbb\extension\manager;
use phpbb\filesystem\filesystem;
use phpbb\finder\factory as finder_factory;
use Symfony\Component\DependencyInjection\Container;
use vse\abbc3\core\bbcode_catalog;
use vse\abbc3\core\toolbar_repository;
use vse\abbc3\core\uninstall_manager;

class ext_test extends \phpbb_database_test_case
{
	private const EXTENSION = 'vse/abbc3';
	private const LEGACY_SCHEMA = '\vse\abbc3\migrations\v310_m3_install_schema';
	private const LEGACY = '\vse\abbc3\migrations\v3310_m20_update_bbcodes';
	private const LEGACY_UNPARSE = '\vse\abbc3\migrations\v336_m17_unparse';
	private const TOOLBAR = '\vse\abbc3\migrations\v340_m21_toolbar';
	private const INTEGRITY = '\vse\abbc3\migrations\v340_m23_toolbar_integrity';
	private const PIPES_ACTION = '\vse\abbc3\migrations\v340_m24_pipes_action';
	private const UPDATE_BBCODES = '\vse\abbc3\migrations\v340_m25_update_bbcodes';
	private const RESTORE_REPARSER_CONFIG = '\vse\abbc3\migrations\v340_m26_restore_reparser_config';

	private $db;
	private $filesystem;
	private $root;
	private $container;
	private $config;
	private $config_text;
	private $cache;
	private $manager;
	private $migrator;
	private $tools;
	private $catalog;

	public function getDataSet()
	{
		return $this->createXMLDataSet(__DIR__ . '/fixtures/lifecycle.xml');
	}

	protected function setUp(): void
	{
		parent::setUp();
		global $phpbb_root_path, $phpEx;

		$this->db = $this->new_dbal();
		$this->filesystem = new filesystem();
		$temporary_path = tempnam(sys_get_temp_dir(), 'abbc3-');
		$this->filesystem->remove($temporary_path);
		$this->root = $temporary_path . '/';
		$this->filesystem->mkdir($this->root . 'cache');
		$this->filesystem->mkdir($this->root . 'images/abbc3');
		$this->tools = (new factory())->get($this->new_doctrine_dbal());
		$this->tools->set_table_prefix('phpbb_');
		$this->cache = new file($this->root . 'cache/');
		$this->config = new \phpbb\config\db($this->db, $this->cache, CONFIG_TABLE);
		$this->config_text = new db_text($this->db, CONFIG_TEXT_TABLE);
		$this->catalog = new bbcode_catalog();
		$this->container = new Container();
		foreach ([
			'dbal.conn' => $this->db,
			'config' => $this->config,
			'config_text' => $this->config_text,
			'cache.driver' => $this->cache,
			'filesystem' => $this->filesystem,
			'event_dispatcher' => new \phpbb\event\dispatcher(),
			'language' => new \phpbb\language\language(new \phpbb\language\language_file_loader($phpbb_root_path, $phpEx)),
		] as $name => $service)
		{
			$this->container->set($name, $service);
		}
		foreach ([
			'core.root_path' => $phpbb_root_path,
			'core.table_prefix' => 'phpbb_',
			'core.php_ext' => $phpEx,
			'text_formatter.cache.parser.key' => '_abbc3_parser',
			'text_formatter.cache.renderer.key' => '_abbc3_renderer',
		] as $name => $value)
		{
			$this->container->setParameter($name, $value);
		}

		$this->migrator = new migrator($this->container, $this->config, $this->db, $this->tools, MIGRATIONS_TABLE, $phpbb_root_path, $phpEx, 'phpbb_', self::get_core_tables(), [new config_tool($this->config)], new helper());
		$this->container->set('migrator', $this->migrator);
		$this->manager = new manager($this->container, $this->db, $this->config, new finder_factory(null, false, $this->root, $phpEx), EXT_TABLE, $this->root);
	}

	protected function tearDown(): void
	{
		if ($this->root)
		{
			$this->filesystem->remove($this->root);
		}
		parent::tearDown();
	}

	public static function supported_versions()
	{
		return [
			'minimum version' => ['3.3.5', true],
			'below minimum' => ['3.3.4', false],
			'phpBB 4 alpha' => ['4.0.0-a1', true],
			'phpBB 4 development build' => ['4.0.0-a3-dev', true],
			'phpBB 4 stable' => ['4.0.0', true],
			'phpBB 4 later minor' => ['4.1.0', true],
			'phpBB 5 development build' => ['5.0.0-dev', false],
			'phpBB 5 alpha' => ['5.0.0-a1', false],
			'phpBB 5 stable' => ['5.0.0', false],
			'legacy version' => ['3.1.0', false],
		];
	}

	/** @dataProvider supported_versions */
	public function test_enable_checks_board_version($version, $expected)
	{
		$this->config->set('version', $version);
		self::assertSame($expected, $this->manager->get_extension(self::EXTENSION)->is_enableable());
	}

	public static function install_contexts()
	{
		return [
			'fresh installation' => [[], 1],
			'upgrade before 3.3.10' => [[self::LEGACY_SCHEMA], 0],
			'upgrade from 3.3.10 or later' => [[self::LEGACY_SCHEMA, self::LEGACY], 0],
			'upgrade from the 3.0 MOD' => [[], 0, true],
			'already migrated' => [[self::LEGACY_SCHEMA, self::LEGACY, self::TOOLBAR], null],
		];
	}

	public static function soundcloud_install_contexts()
	{
		return [
			'fresh install removes bundled definition' => [false, false, false, 'more'],
			'reinstall ignores empty flags from previous purge' => [false, false, false, 'more', true],
			'fresh install retains preexisting definition' => [false, true, true, 'more'],
			'legacy upgrade preserves visibility and definition' => [true, true, true, 'hidden'],
			'legacy upgrade preserves hidden Pipes' => [true, true, true, 'hidden', false, false],
		];
	}

	/** @dataProvider soundcloud_install_contexts */
	public function test_fresh_install_migrations_apply_defaults_and_clear_reparsers($upgrade, $preexisting, $retained, $highlight_placement, $stale_flags = false, $pipes_visible = true)
	{
		global $phpbb_root_path;
		$state = $this->root . 'ext/vse/abbc3/migrations/';
		$this->filesystem->mkdir($state);
		foreach (glob($phpbb_root_path . 'ext/vse/abbc3/migrations/v340_*.php') as $migration)
		{
			$this->filesystem->copy($migration, $state . basename($migration));
		}
		$this->container->setParameter('core.root_path', $this->root);
		$this->container->set('vse.abbc3.uninstall_manager', $this->uninstall_manager());
		if ($upgrade)
		{
			$this->record_migrations([self::LEGACY_SCHEMA]);
		}
		if ($stale_flags)
		{
			$this->config->set('abbc3_fresh_install', '');
			$this->config->set('abbc3_remove_bundled_soundcloud', '');
		}

		$reparsers = new \phpbb\di\service_collection($this->container);
		$reparser_manager = new \phpbb\textreparser\manager($this->config, $this->config_text, $reparsers);
		$this->container->set('text_reparser.manager', $reparser_manager);
		$reparser_names = ['text_reparser.post_text', 'text_reparser.pm_text'];
		$reparse_config = ['abbc3_reparse' => 1];
		foreach ($reparser_names as $name)
		{
			$reparser_manager->update_resume_data($name, 1, 15, 100);
			$reparse_config[$name . '_cron_interval'] = $upgrade ? 30 : 10;
			$reparse_config[$name . '_last_cron'] = 0;
		}
		foreach ($reparse_config as $name => $value)
		{
			$this->config->set($name, $value);
		}

		$soundcloud = $this->catalog->get('soundcloud');
		$template = $upgrade ? '<a href="{URL}">Listen</a>' : $soundcloud['enhanced'];
		$definition = [
			'bbcode_id' => 15,
			'bbcode_tag' => 'SoundCloud',
			'bbcode_helpline' => 'ABBC3_SOUNDCLOUD_HELPLINE',
			'bbcode_match' => $soundcloud['match'],
			'bbcode_tpl' => $template,
			'first_pass_match' => '',
			'first_pass_replace' => '',
			'second_pass_match' => '',
			'second_pass_replace' => '',
			'display_on_posting' => 1,
		];
		$insert = 'INSERT INTO ' . BBCODES_TABLE . ' ' . $this->db->sql_build_array('INSERT', $definition);
		// Existing boards and fresh installs both reach the toolbar migration with the historical Pipes definition.
		$this->db->sql_query('INSERT INTO ' . BBCODES_TABLE . ' ' . $this->db->sql_build_array('INSERT', array_replace($definition, [
			'bbcode_id' => 16,
			'bbcode_tag' => 'pipes',
			'bbcode_helpline' => 'ABBC3_PIPE_TABLES',
			'bbcode_match' => '[pipes]{TEXT}[/pipes]',
			'bbcode_tpl' => '{TEXT}',
			'display_on_posting' => (int) $pipes_visible,
		])));
		if ($preexisting)
		{
			$this->db->sql_query($insert);
		}
		$this->db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET display_on_posting = 0 WHERE bbcode_id = 14');

		try
		{
			self::assertTrue($this->manager->enable_step(self::EXTENSION));

			// Simulate the legacy schema and data migrations after capturing install context.
			$this->tools->sql_column_add(BBCODES_TABLE, 'bbcode_order', ['USINT', 0]);
			$this->tools->sql_column_add(BBCODES_TABLE, 'bbcode_group', ['VCHAR:255', '']);
			$legacy_dependencies = [
				self::LEGACY,
				self::LEGACY_UNPARSE,
				'\vse\abbc3\migrations\v333_m13_update_bbcodes',
				'\vse\abbc3\migrations\v337_m18_auto_video',
			];
			$this->record_migrations($upgrade ? $legacy_dependencies : array_merge([self::LEGACY_SCHEMA], $legacy_dependencies));
			if (!$preexisting)
			{
				$this->db->sql_query($insert);
			}
			$this->db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET bbcode_order = 10 WHERE bbcode_id IN (15, 16)');
			$this->db->sql_query('UPDATE ' . BBCODES_TABLE . " SET bbcode_order = 20, bbcode_group = '2,2,,3' WHERE bbcode_id = 13");
			$this->manager->enable(self::EXTENSION);

			self::assertTrue($this->manager->is_enabled(self::EXTENSION));
			foreach ($reparse_config as $name => $value)
			{
				self::assertSame(!$upgrade && $name === 'abbc3_reparse' ? null : $value, $this->config[$name] ?? null, $name);
			}
			$reparser_manager = new \phpbb\textreparser\manager($this->config, $this->config_text, $reparsers);
			foreach ($reparser_names as $name)
			{
				self::assertSame($upgrade ? 15 : 0, $reparser_manager->get_resume_data($name)['range-max']);
			}
			$repository = new toolbar_repository($this->db, 'phpbb_');
			self::assertSame([2, 3], $repository->get_group_ids(13));
			self::assertSame([], $repository->get_group_ids(14));
			self::assertFalse($this->tools->sql_column_exists(BBCODES_TABLE, 'bbcode_group'));
			$layout = $repository->get_layout();
			self::assertSame($highlight_placement, $layout['bbcode:highlight']['placement']);
			$media = $layout['extension:phpbb/mediaembed:media'];
			self::assertSame('extension', $media['button_type']);
			self::assertSame(0, (int) $media['bbcode_id']);
			self::assertSame('primary', $media['placement']);
			self::assertSame(11, (int) $media['sort_order']);
			self::assertSame('media', $media['icon']);
			self::assertArrayNotHasKey('core:media', $layout);
			self::assertSame($pipes_visible ? 'more' : 'hidden', $layout['action:pipes']['placement']);
			self::assertArrayNotHasKey('bbcode:pipes', $layout);
			$installer = $this->migrator->get_migration(self::UPDATE_BBCODES)->get_bbcodes_installer();
			self::assertFalse($installer->bbcode_exists('pipes', 'pipes'));
			if ($retained)
			{
				self::assertSame($template, $this->definition(15)['bbcode_tpl']);
				self::assertSame('more', $layout['bbcode:soundcloud']['placement']);
			}
			else
			{
				self::assertFalse($installer->bbcode_exists('soundcloud', 'soundcloud'));
				self::assertArrayNotHasKey('bbcode:soundcloud', $layout);
			}
			$expected_more = ['action:plain'];
			if ($highlight_placement === 'more')
			{
				$expected_more[] = 'bbcode:highlight';
			}
			if ($retained)
			{
				$expected_more[] = 'bbcode:soundcloud';
			}
			if ($pipes_visible)
			{
				$expected_more[] = 'action:pipes';
			}
			$expected_more[] = 'bbcode:font';
			$expected_more = array_merge($expected_more, ['bbcode:offtopic', 'bbcode:spoil', 'bbcode:mod']);
			self::assertSame($expected_more, array_keys(array_filter($layout, static function ($button) {
				return $button['placement'] === 'more';
			})));
			$positions = ['primary' => 0, 'more' => 0, 'hidden' => 0];
			foreach ($layout as $button)
			{
				self::assertSame(++$positions[$button['placement']], (int) $button['sort_order']);
			}
			$this->assert_install_context_removed();
		}
		finally
		{
			$this->remove_toolbar_test_schema();
		}
	}

	public function test_repair_migration_restores_missing_cron_settings_without_resetting_reparses(): void
	{
		$post = 'text_reparser.post_text';
		$pm = 'text_reparser.pm_text';
		foreach ([$post, $pm] as $name)
		{
			$this->config->delete($name . '_cron_interval');
			$this->config->delete($name . '_last_cron');
		}
		$this->config->set($pm . '_cron_interval', 0);
		$this->config->set('reparse_lock', 0);

		$reparsers = new \phpbb\di\service_collection($this->container);
		$this->container->set($post, new \phpbb\textreparser\plugins\post_text($this->db, POSTS_TABLE));
		$reparsers->add($post);
		$manager = new \phpbb\textreparser\manager($this->config, $this->config_text, $reparsers);
		$manager->update_resume_data($post, 2, 15, 50);
		$manager->update_resume_data($pm, 3, 20, 25);
		$cron = new \phpbb\cron\task\text_reparser\reparser($this->config, $this->createMock(\phpbb\lock\db::class), $manager, $reparsers);
		$cron->set_reparser($post);
		self::assertTrue($cron->is_runnable());
		self::assertFalse($cron->should_run());

		$this->record_migrations([self::UPDATE_BBCODES]);
		$this->migrator->set_migrations([self::RESTORE_REPARSER_CONFIG]);
		while (!$this->migrator->finished())
		{
			$this->migrator->update();
		}

		self::assertTrue($cron->should_run());
		self::assertSame(10, $this->config[$post . '_cron_interval']);
		self::assertSame(0, $this->config[$post . '_last_cron']);
		self::assertSame(0, $this->config[$pm . '_cron_interval']);
		self::assertSame(0, $this->config[$pm . '_last_cron']);
		$manager = new \phpbb\textreparser\manager($this->config, $this->config_text, $reparsers);
		self::assertSame(['range-min' => 2, 'range-max' => 15, 'range-size' => 50], $manager->get_resume_data($post));
		self::assertSame(['range-min' => 3, 'range-max' => 20, 'range-size' => 25], $manager->get_resume_data($pm));

		while ($this->migrator->migration_state(self::RESTORE_REPARSER_CONFIG) !== false)
		{
			$this->migrator->revert(self::RESTORE_REPARSER_CONFIG);
		}
		self::assertSame(10, $this->config[$post . '_cron_interval']);
		self::assertSame(0, $this->config[$post . '_last_cron']);
		self::assertSame(0, $this->config[$pm . '_cron_interval']);
		self::assertSame(0, $this->config[$pm . '_last_cron']);
	}

	public static function pipes_layouts()
	{
		return [
			'primary' => ['primary', '{TEXT}', false],
			'more with fallback template' => ['more', '<pre>{TEXT}</pre>', false],
			'hidden' => ['hidden', '{TEXT}', false],
			'independently defined Pipes' => ['primary', '{TEXT}', true],
		];
	}

	/** @dataProvider pipes_layouts */
	public function test_pipes_migration_preserves_existing_toolbar_layout($placement, $template, $custom)
	{
		$this->tools->perform_schema_changes($this->migrator->get_migration(self::TOOLBAR)->update_schema());
		try
		{
			$id = 13;
			$helpline = $custom ? 'Custom Pipes' : 'ABBC3_PIPE_TABLES';
			$this->db->sql_query('UPDATE ' . BBCODES_TABLE . " SET bbcode_tag = 'pipes', bbcode_helpline = '$helpline' WHERE bbcode_id = " . $id);
			$this->update_definition($id, '[pipes]{TEXT}[/pipes]', $template);
			$repository = new toolbar_repository($this->db, 'phpbb_');
			$repository->sync_bbcode($id, 'pipes');
			$repository->set_group_ids($id, [2]);
			$repository->save_layout([$placement => ['bbcode:pipes']], ['bbcode:pipes' => 'custom.svg'], ['bbcode:pipes' => 'star']);

			$this->record_migrations([self::TOOLBAR, self::INTEGRITY]);
			$this->migrator->set_migrations([self::PIPES_ACTION]);
			while (!$this->migrator->finished())
			{
				$this->migrator->update();
			}

			// Retry the custom step after the migration has committed.
			$this->migrator->get_migration(self::PIPES_ACTION)->convert_pipes();
			$repository = new toolbar_repository($this->db, 'phpbb_');
			$layout = $repository->get_layout();
			$action = $layout['action:pipes'];
			self::assertSame('action', $action['button_type']);
			self::assertSame(0, (int) $action['bbcode_id']);
			if ($custom)
			{
				self::assertSame($template, $this->definition($id)['bbcode_tpl']);
				self::assertSame([2], $repository->get_group_ids($id));
				self::assertSame($placement, $layout['bbcode:pipes']['placement']);
				self::assertSame('more', $action['placement']);
				self::assertSame('pipes', $action['icon']);
			}
			else
			{
				self::assertFalse($this->definition($id));
				self::assertSame([], $repository->get_group_ids($id));
				self::assertArrayNotHasKey('bbcode:pipes', $layout);
				self::assertSame($placement, $action['placement']);
				self::assertSame(1, (int) $action['sort_order']);
				self::assertSame('custom.svg', $action['icon']);
				self::assertSame('star', $action['font_icon']);
			}
		}
		finally
		{
			$this->remove_toolbar_test_schema();
		}
	}

	public function test_purge_removes_flags_from_interrupted_install()
	{
		$this->container->setParameter('core.root_path', $this->root);
		self::assertTrue($this->manager->enable_step(self::EXTENSION));
		self::assertSame(1, $this->config['abbc3_fresh_install']);
		self::assertSame(1, $this->config['abbc3_remove_bundled_soundcloud']);
		self::assertFalse($this->migrator->migration_state(self::TOOLBAR));

		$this->manager->purge(self::EXTENSION);

		self::assertFalse($this->manager->is_configured(self::EXTENSION));
		$this->assert_install_context_removed();
	}

	/** @dataProvider install_contexts */
	public function test_initial_enable_records_install_context_and_creates_icon_directory(array $installed, $fresh, $legacy_mod = false)
	{
		if ($legacy_mod)
		{
			$this->config->set('ABBC3_VERSION', '3.0.0');
		}
		$this->record_migrations($installed);
		$this->container->setParameter('core.root_path', $this->root);
		$this->container->set('vse.abbc3.uninstall_manager', $this->uninstall_manager());
		$extension = $this->manager->get_extension(self::EXTENSION);
		self::assertSame('abbc3-step', $extension->enable_step(false));
		self::assertDirectoryExists($this->root . 'images/abbc3/icons');
		$config = new \phpbb\config\db($this->db, new file($this->root . 'cache/'), CONFIG_TABLE);
		if ($fresh === null)
		{
			self::assertFalse(isset($config['abbc3_fresh_install']));
		}
		else
		{
			self::assertSame((string) $fresh, $config['abbc3_fresh_install']);
		}

		file_put_contents($this->root . 'images/abbc3/icons/custom.svg', '<svg/>');
		self::assertSame('abbc3-step', $extension->enable_step(false));
		self::assertSame('<svg/>', file_get_contents($this->root . 'images/abbc3/icons/custom.svg'));
	}

	public function test_initial_enable_and_disable_are_safe_without_board_storage_services()
	{
		$extension = $this->manager->get_extension(self::EXTENSION);
		$this->container->set('dbal.conn', null);
		$this->container->setParameter('core.root_path', $this->root);

		self::assertSame('abbc3-step', $extension->enable_step(false));
		self::assertFalse(isset($this->config['abbc3_fresh_install']));
		self::assertDirectoryExists($this->root . 'images/abbc3/icons');
		self::assertSame('abbc3-disable-prepared', $extension->disable_step(false));
		self::assertNull($this->config_text->get('abbc3_disable_state'));
	}

	public function test_icon_directory_error_is_logged()
	{
		global $phpbb_root_path, $phpEx;
		$this->filesystem->remove($this->root . 'images/abbc3');
		file_put_contents($this->root . 'images/abbc3', 'existing file');
		$user = new \phpbb\user(new \phpbb\language\language(new \phpbb\language\language_file_loader($phpbb_root_path, $phpEx)), '\phpbb\datetime');
		$user->data['user_id'] = 2;
		$user->ip = '127.0.0.1';
		$this->container->set('user', $user);
		$this->container->set('log', new \phpbb\log\log($this->db, $user, new \phpbb\auth\auth(), new \phpbb\event\dispatcher(), $phpbb_root_path, 'adm/', $phpEx, LOG_TABLE));
		$this->container->set('vse.abbc3.uninstall_manager', $this->uninstall_manager());
		$this->container->setParameter('core.root_path', $this->root);

		self::assertSame('abbc3-step', $this->manager->get_extension(self::EXTENSION)->enable_step(false));
		$result = $this->db->sql_query('SELECT log_type, user_id FROM ' . LOG_TABLE . " WHERE log_operation = 'LOG_ABBC3_ENABLE_FAIL'");
		$entry = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		self::assertSame(LOG_CRITICAL, (int) $entry['log_type']);
		self::assertSame(2, (int) $entry['user_id']);
		self::assertSame('existing file', file_get_contents($this->root . 'images/abbc3'));
	}

	public function test_upgrade_runs_new_migrations_with_legacy_finder_cache()
	{
		global $phpbb_root_path, $phpEx;

		$this->container->setParameter('core.root_path', $this->root);
		$cache = new cache_service($this->cache, $this->config, $this->db, $this->container->get('event_dispatcher'), $this->root, $phpEx);
		$manager = new manager($this->container, $this->db, $this->config, new finder_factory($cache, true, $this->root, $phpEx), EXT_TABLE, $this->root, $cache);
		$extension_path = $manager->get_extension_path(self::EXTENSION, true);
		$this->filesystem->mkdir($extension_path . 'migrations');

		$source = $phpbb_root_path . 'ext/vse/abbc3/migrations/';
		$upgrade_files = glob($source . 'v340_*.php');
		foreach (array_diff(glob($source . '*.php'), $upgrade_files) as $file)
		{
			$this->filesystem->copy($file, $extension_path . 'migrations/' . basename($file));
		}

		$finder = $manager->get_finder()->extension_directory('/migrations');
		$legacy_files = $finder->find_from_extension(self::EXTENSION, $extension_path);
		$this->migrator->set_migrations($finder->get_classes_from_files($legacy_files));
		self::assertContains(self::LEGACY, $this->migrator->get_migrations());
		$this->record_migrations($this->migrator->get_migrations());

		foreach ($upgrade_files as $file)
		{
			$this->filesystem->copy($file, $extension_path . 'migrations/' . basename($file));
		}
		// A new finder still sees the cached file list after the upgrade files are copied.
		$finder = $manager->get_finder()->extension_directory('/migrations');
		self::assertSame($legacy_files, $finder->find_from_extension(self::EXTENSION, $extension_path));
		$updated_files = $finder->find_from_extension(self::EXTENSION, $extension_path, false);
		$new_migrations = $finder->get_classes_from_files(array_diff_key($updated_files, $legacy_files));
		self::assertContains(self::TOOLBAR, $new_migrations);
		self::assertContains(self::PIPES_ACTION, $new_migrations);
		$this->update_definition(13, '[font={INTTEXT}]{TEXT}[/font]', '<span style="font-family: {INTTEXT}, sans-serif;">{TEXT}</span>');

		try
		{
			$this->tools->sql_column_add(BBCODES_TABLE, 'bbcode_order', ['USINT', 0]);
			$this->tools->sql_column_add(BBCODES_TABLE, 'bbcode_group', ['VCHAR:255', '']);
			$manager->enable(self::EXTENSION);

			self::assertTrue($manager->is_enabled(self::EXTENSION));
			foreach ($new_migrations as $migration)
			{
				$state = $this->migrator->migration_state($migration);
				self::assertNotEmpty($state['migration_data_done'], $migration);
			}
			self::assertTrue($this->tools->sql_table_exists('phpbb_abbc3_toolbar'));
			self::assertTrue($this->tools->sql_table_exists('phpbb_abbc3_bbcode_groups'));
			self::assertSame($this->catalog->get('font')['enhanced'], $this->definition(13)['bbcode_tpl']);
			$finder = $manager->get_finder()->extension_directory('/migrations');
			self::assertSame($legacy_files, $finder->find_from_extension(self::EXTENSION, $extension_path));
		}
		finally
		{
			$this->remove_toolbar_test_schema();
		}
	}

	public function test_updates_bundled_bbcodes_after_legacy_migrations_run_out_of_order()
	{
		$this->migrator->get_migration(self::LEGACY)->install_abbc3_bbcodes();
		$legacy = $this->migrator->get_migration('\vse\abbc3\migrations\v310_m7_update_bbcodes');
		$legacy->install_abbc3_bbcodes();
		$installer = $legacy->get_bbcodes_installer();

		$tags = ['spoil', 'offtopic', 'mod'];
		$ids = [];
		foreach ($tags as $tag)
		{
			$ids[$tag] = (int) $installer->bbcode_exists($tag, $tag . '=');
			self::assertGreaterThan(0, $ids[$tag]);
			self::assertNotSame($this->catalog->get($tag)['enhanced'], $this->definition($ids[$tag])['bbcode_tpl']);
		}
		$this->db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET display_on_posting = 0 WHERE bbcode_id = ' . $ids['spoil']);

		$this->record_migrations([self::PIPES_ACTION]);
		$this->migrator->set_migrations([self::UPDATE_BBCODES]);
		while (!$this->migrator->finished())
		{
			$this->migrator->update();
		}
		foreach ($ids as $tag => $id)
		{
			self::assertSame($this->catalog->get($tag)['enhanced'], $this->definition($id)['bbcode_tpl']);
		}
		self::assertSame(0, (int) $this->definition($ids['spoil'])['display_on_posting']);

		$this->uninstall_manager()->prepare_disable();
		foreach ($ids as $tag => $id)
		{
			self::assertSame($this->catalog->get($tag)['fallback'], $this->definition($id)['bbcode_tpl']);
		}
	}

	public function test_upgrade_disable_reenable_and_purge_preserve_post_definitions()
	{
		global $phpbb_root_path, $phpEx;
		$state = $this->root . 'ext/vse/abbc3/migrations/';
		$this->filesystem->mkdir($state);
		foreach (glob($phpbb_root_path . 'ext/vse/abbc3/migrations/v340_*.php') as $migration)
		{
			$this->filesystem->copy($migration, $state . basename($migration));
		}
		$this->record_migrations([
			self::LEGACY_SCHEMA,
			self::LEGACY,
			self::LEGACY_UNPARSE,
			'\vse\abbc3\migrations\v333_m13_update_bbcodes',
			'\vse\abbc3\migrations\v337_m18_auto_video',
		]);
		$this->tools->sql_column_add(BBCODES_TABLE, 'bbcode_order', ['USINT', 0]);
		$this->tools->sql_column_add(BBCODES_TABLE, 'bbcode_group', ['VCHAR:255', '']);
		$this->container->setParameter('core.root_path', $this->root);
		// Definitions still compile using phpBB's actual ACP compiler.
		$this->container->set('vse.abbc3.uninstall_manager', $this->uninstall_manager());

		$font = $this->catalog->get('font');
		$this->update_definition(13, $font['match'], $font['enhanced']);
		$this->update_definition(14, '[highlight={COLOR}]{TEXT}[/highlight]', '<mark>{TEXT}</mark>');
		try
		{
			$this->manager->enable(self::EXTENSION);
			self::assertTrue($this->manager->is_enabled(self::EXTENSION));
			self::assertNotFalse($this->migrator->migration_state(self::INTEGRITY));
			self::assertFalse($this->tools->sql_column_exists(BBCODES_TABLE, 'bbcode_group'));
			self::assertArrayHasKey('bbcode:font', (new toolbar_repository($this->db, 'phpbb_'))->get_layout());
			$legacy_icon = str_repeat('a', 64);
			$this->db->sql_query("UPDATE phpbb_abbc3_toolbar SET icon = '$legacy_icon' WHERE button_key = 'bbcode:highlight'");
			$filename = str_repeat('b', 251) . '.png';
			$this->db->sql_query("UPDATE phpbb_abbc3_toolbar SET icon = '$filename' WHERE button_key = 'bbcode:font'");

			$this->manager->disable(self::EXTENSION);
			self::assertFalse($this->manager->is_enabled(self::EXTENSION));
			self::assertSame($font['fallback'], $this->definition(13)['bbcode_tpl']);
			self::assertSame('<mark>{TEXT}</mark>', $this->definition(14)['bbcode_tpl']);
			self::assertFalse($this->manager->disable_step(self::EXTENSION));

			// Re-enable with the core container used when extension services are unavailable.
			$this->container->set('vse.abbc3.uninstall_manager', null);
			$this->db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET display_on_posting = 0 WHERE bbcode_id = 14');
			$this->manager->enable(self::EXTENSION);
			self::assertSame($font['enhanced'], $this->definition(13)['bbcode_tpl']);
			$layout = (new toolbar_repository($this->db, 'phpbb_'))->get_layout();
			self::assertSame('hidden', $layout['bbcode:highlight']['placement']);
			self::assertSame($legacy_icon, $layout['bbcode:highlight']['icon']);
			self::assertSame($filename, $layout['bbcode:font']['icon']);
			self::assertNull($this->config_text->get('abbc3_disable_state'));

			$this->manager->disable(self::EXTENSION);
			$this->db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET display_on_posting = 1 WHERE bbcode_id = 14');
			while ($this->migrator->migration_state(self::TOOLBAR) !== false)
			{
				self::assertTrue($this->manager->purge_step(self::EXTENSION));
			}
			$this->assert_install_context_removed();

			$this->manager->purge(self::EXTENSION);
			self::assertFalse($this->manager->is_configured(self::EXTENSION));
			$this->assert_install_context_removed();
			self::assertFalse($this->migrator->migration_state(self::INTEGRITY));
			self::assertFalse($this->tools->sql_table_exists('phpbb_abbc3_toolbar'));
			self::assertSame($font['fallback'], $this->definition(13)['bbcode_tpl']);
			self::assertSame('<mark>{TEXT}</mark>', $this->definition(14)['bbcode_tpl']);
			self::assertSame(0, (int) $this->definition(14)['display_on_posting']);
			self::assertNull($this->config_text->get('abbc3_disable_state'));
		}
		finally
		{
			$this->remove_toolbar_test_schema();
		}
	}

	private function assert_install_context_removed()
	{
		$sql = 'SELECT config_name FROM ' . CONFIG_TABLE . '
			WHERE ' . $this->db->sql_in_set('config_name', ['abbc3_fresh_install', 'abbc3_remove_bundled_soundcloud']);
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		self::assertFalse($row);
	}

	private function remove_toolbar_test_schema()
	{
		foreach (['phpbb_abbc3_toolbar', 'phpbb_abbc3_bbcode_groups'] as $table)
		{
			if ($this->tools->sql_table_exists($table))
			{
				$this->tools->sql_table_drop($table);
			}
		}
		foreach (['bbcode_order', 'bbcode_group'] as $column)
		{
			if ($this->tools->sql_column_exists(BBCODES_TABLE, $column))
			{
				$this->tools->sql_column_remove(BBCODES_TABLE, $column);
			}
		}
	}

	private function record_migrations(array $names)
	{
		foreach ($names as $name)
		{
			$row = [
				'migration_name' => $name,
				'migration_depends_on' => serialize([]),
				'migration_schema_done' => 1,
				'migration_data_done' => 1,
				'migration_data_state' => '',
			];
			$this->db->sql_query('INSERT INTO ' . MIGRATIONS_TABLE . ' ' . $this->db->sql_build_array('INSERT', $row));
		}
		$this->migrator->load_migration_state();
	}

	private function uninstall_manager()
	{
		global $phpbb_root_path, $phpEx;
		return new uninstall_manager($this->db, $this->config_text, $this->cache, $this->catalog, '_abbc3_parser', '_abbc3_renderer', $phpbb_root_path, $phpEx);
	}

	private function update_definition($id, $match, $template)
	{
		$this->db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET ' . $this->db->sql_build_array('UPDATE', [
			'bbcode_match' => $match,
			'bbcode_tpl' => $template,
		]) . ' WHERE bbcode_id = ' . (int) $id);
	}

	private function definition($id)
	{
		$result = $this->db->sql_query('SELECT bbcode_tpl, display_on_posting FROM ' . BBCODES_TABLE . ' WHERE bbcode_id = ' . (int) $id);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $row;
	}
}
