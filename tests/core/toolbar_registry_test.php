<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\tests\core;

use vse\abbc3\core\toolbar_registry;
use vse\abbc3\core\toolbar_repository;

class toolbar_registry_test extends acp_base
{
	public function test_editor_and_admin_views_use_the_saved_layout()
	{
		foreach ([
			['core:bold', 'core', 0, 'primary', 8, 'bold', 'bold'],
			['core:italic', 'core', 0, 'primary', 2, 'italic', ''],
			['bbcode:font', 'bbcode', 13, 'more', 1, 'custom-font', ''],
			['bbcode:highlight', 'bbcode', 14, 'hidden', 3, 'highlight', ''],
			['action:plain', 'action', 0, 'hidden', 1, '', ''],
			['bbcode:orphan', 'bbcode', 999, 'hidden', 2, '', ''],
		] as $row)
		{
			$columns = ['button_key', 'button_type', 'bbcode_id', 'placement', 'sort_order', 'icon', 'font_icon'];
			$this->db->sql_query('INSERT INTO phpbb_abbc3_toolbar ' . $this->db->sql_build_array('INSERT', array_combine($columns, $row)));
		}
		$this->db->sql_query("UPDATE " . BBCODES_TABLE . " SET bbcode_helpline = 'Font &amp; family' WHERE bbcode_id = 13");

		$repository = new toolbar_repository($this->db, 'phpbb_');
		$registry = new toolbar_registry($repository);
		$registry->add_custom(['name' => 'font', 'tag' => 'FONT=', 'bbcode_id' => 13, 'type' => 'font', 'label' => 'Font & family', 'open' => '[font=Arial]', 'close' => '[/font]']);
		$registry->add_custom(['name' => 'highlight', 'tag' => 'highlight=', 'bbcode_id' => 14]);
		$registry->add_custom(['name' => 'sup', 'tag' => 'sup', 'bbcode_id' => 17]);

		$editor = $registry->get_editor_buttons();
		self::assertSame(['primary', 'more'], array_keys($editor));
		self::assertSame(['core:italic', 'core:bold'], array_column($editor['primary'], 'key'));
		self::assertSame('bold', $editor['primary'][1]['font_icon']);
		self::assertSame(['bbcode:font', 'bbcode:sup'], array_column($editor['more'], 'key'));
		self::assertSame('[font=Arial]', $editor['more'][0]['open']);

		$admin = $registry->get_admin_buttons();
		self::assertSame(['core:italic', 'core:bold'], array_column($admin['primary'], 'key'));
		self::assertSame(['action:plain', 'bbcode:orphan', 'bbcode:highlight'], array_column($admin['hidden'], 'key'));
		self::assertSame(['bbcode:font'], array_column($admin['more'], 'key'));
		self::assertSame('orphan', $admin['hidden'][1]['label']);
		self::assertSame('Font & family', $admin['more'][0]['label']);
		self::assertSame('custom-font', $admin['more'][0]['icon']);
	}

	public function test_reinstalled_bbcode_uses_more_instead_of_the_old_hidden_placement()
	{
		$repository = new toolbar_repository($this->db, 'phpbb_');
		$repository->sync_bbcode(13, 'font=', false);
		$this->db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET bbcode_id = 80 WHERE bbcode_id = 13');

		$registry = new toolbar_registry($repository);
		$registry->add_custom(['name' => 'font', 'tag' => 'font=', 'bbcode_id' => 80]);
		$repository->get_layout();
		$before = $this->db->sql_num_queries();

		self::assertSame(['bbcode:font'], array_column($registry->get_editor_buttons()['more'], 'key'));
		self::assertSame($before, $this->db->sql_num_queries());
		self::assertSame(13, (int) $repository->get_layout()['bbcode:font']['bbcode_id']);
	}

	public function test_saving_and_clearing_toolbar_font_icon_preserves_native_icon()
	{
		$native_icons_supported = version_compare(PHPBB_VERSION, '4.0.0-a1', '>=');
		if ($native_icons_supported)
		{
			$this->db->sql_query('UPDATE ' . BBCODES_TABLE . " SET bbcode_font_icon = 'heart' WHERE bbcode_id = 14");
		}

		$repository = new toolbar_repository($this->db, 'phpbb_');
		$registry = new toolbar_registry($repository);
		$repository->sync_bbcode(14, 'highlight=');
		$registry->add_custom(['name' => 'highlight', 'tag' => 'highlight=', 'bbcode_id' => 14, 'type' => 'button', 'label' => 'Highlight']);
		$placements = ['more' => ['bbcode:highlight']];

		self::assertSame('', $registry->get_admin_buttons()['more'][0]['native_font_icon']);
		self::assertArrayNotHasKey('bbcode_font_icon', $repository->get_layout()['bbcode:highlight']);

		if ($native_icons_supported)
		{
			$repository->set_include_native_font_icons(true);
			$queries = $this->db->sql_num_queries();
			self::assertSame('heart', $registry->get_admin_buttons()['more'][0]['native_font_icon']);
			self::assertSame('heart', $repository->get_layout()['bbcode:highlight']['bbcode_font_icon']);
			self::assertSame($queries + 1, $this->db->sql_num_queries());
		}

		foreach (['star', ''] as $font_icon)
		{
			$repository->save_layout($placements, [], ['bbcode:highlight' => $font_icon]);
			$editor = $registry->get_editor_buttons()['more'][0];
			$admin = $registry->get_admin_buttons()['more'][0];
			self::assertSame($font_icon, $editor['font_icon']);
			self::assertSame($font_icon, $admin['font_icon']);
			self::assertSame($native_icons_supported ? 'heart' : '', $admin['native_font_icon']);
			self::assertSame('highlight', $editor['icon']);

			if ($native_icons_supported)
			{
				$result = $this->db->sql_query('SELECT bbcode_font_icon FROM ' . BBCODES_TABLE . ' WHERE bbcode_id = 14');
				$native_icon = $this->db->sql_fetchfield('bbcode_font_icon');
				$this->db->sql_freeresult($result);
				self::assertSame('heart', $native_icon);
			}
		}

		$repository->set_include_native_font_icons(false);
		self::assertSame('', $registry->get_admin_buttons()['more'][0]['native_font_icon']);
		self::assertArrayNotHasKey('bbcode_font_icon', $repository->get_layout()['bbcode:highlight']);
	}
}
