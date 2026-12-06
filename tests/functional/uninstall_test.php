<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\tests\functional;

use vse\abbc3\core\bbcode_catalog;
use vse\abbc3\core\toolbar_repository;

/**
 * @group functional
 */
class uninstall_test extends \phpbb_functional_test_case
{
	/**
	 * {@inheritdoc}
	 */
	protected static function setup_extensions()
	{
		return ['vse/abbc3'];
	}

	public function test_disable_confirmation_warns_about_hidden_attachments()
	{
		$this->add_lang('acp/extensions');
		$this->add_lang_ext('vse/abbc3', 'acp_abbc3_disable');
		$this->login();
		$this->admin_login();

		$crawler = self::request('GET', 'adm/index.php?i=acp_extensions&mode=main&action=disable_pre&ext_name=vse%2Fabbc3&sid=' . $this->sid);
		$confirmation = $crawler->filter('#main fieldset p')->text();
		self::assertStringContainsString(
			$this->lang('EXTENSION_DISABLE_CONFIRM', 'Advanced [BBCode] Box'),
			$confirmation
		);
		$this->assertContainsLang('ABBC3_DISABLE_WARNING', $confirmation);
		$this->assertContainsLang('ABBC3_DISABLE_FOR_UPDATE', $confirmation);
		$this->assertContainsLang('ABBC3_DISABLE_FOR_REMOVAL', $confirmation);
		self::assertSame(1, $crawler->selectButton($this->lang('EXTENSION_DISABLE'))->count());
		self::assertSame(1, $crawler->selectButton($this->lang('CANCEL'))->count());

		$this->logout();
	}

	/**
	 * Verify that a managed BBCode retains a usable definition after disable and purge.
	 */
	public function test_definitions_remain_readable_through_disable_and_purge()
	{
		$font = (new bbcode_catalog())->get('font');

		$this->disable_ext('vse/abbc3');
		self::assertSame($font['fallback'], $this->get_font_definition()['bbcode_tpl']);

		$this->install_ext('vse/abbc3');
		self::assertSame($font['enhanced'], $this->get_font_definition()['bbcode_tpl']);

		$this->disable_ext('vse/abbc3');
		$this->delete_ext_data('vse/abbc3');
		$definition = $this->get_font_definition();
		self::assertNotFalse($definition);
		self::assertSame($font['fallback'], $definition['bbcode_tpl']);
		self::assertStringNotContainsString('abbc3', strtolower($definition['bbcode_tpl']));

		// Leave shared functional-test board ready for any later test class.
		$this->install_ext('vse/abbc3');
	}

	/**
	 * Verify that re-enabling applies posting visibility changes made while ABBC3 was disabled.
	 */
	public function test_enable_reconciles_bbcode_visibility_changed_while_disabled()
	{
		$db = $this->get_db();
		$prefix = self::$config['table_prefix'];
		$repository = new toolbar_repository($db, $prefix);
		$show_id = $this->insert_custom_bbcode('showafterenable', false);
		$hide_id = $this->insert_custom_bbcode('hideafterenable', true);
		$rename_id = $this->insert_custom_bbcode('beforerename', true);
		$changed_tag_id = $this->insert_custom_bbcode('beforereplace', true);
		$same_tag_id = $this->insert_custom_bbcode('sametag', true);
		$repository->sync_bbcode($show_id, 'showafterenable', false);
		$repository->sync_bbcode($hide_id, 'hideafterenable', true);
		$repository->sync_bbcode($rename_id, 'beforerename', true);
		$repository->sync_bbcode($changed_tag_id, 'beforereplace', true);
		$repository->sync_bbcode($same_tag_id, 'sametag', true);
		$repository->set_group_ids($rename_id, [5]);
		$repository->set_group_ids($changed_tag_id, [5]);
		$repository->set_group_ids($same_tag_id, [5]);
		$db->sql_query("UPDATE {$prefix}abbc3_toolbar SET placement = 'primary', icon = 'bold', font_icon = 'star' WHERE " . $db->sql_in_set('bbcode_id', [$rename_id, $changed_tag_id, $same_tag_id]));
		$before = $repository->get_layout();

		$this->disable_ext('vse/abbc3');
		$db->sql_query('DELETE FROM ' . BBCODES_TABLE . ' WHERE ' . $db->sql_in_set('bbcode_id', [$changed_tag_id, $same_tag_id]));
		self::assertSame($changed_tag_id, $this->insert_custom_bbcode('afterreplace', false));
		self::assertSame($same_tag_id, $this->insert_custom_bbcode('sametag', true));
		$id = $this->insert_custom_bbcode('backfill', true);
		$db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET display_on_posting = 1 WHERE bbcode_id = ' . $show_id);
		$db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET display_on_posting = 0 WHERE bbcode_id = ' . $hide_id);
		$db->sql_query('UPDATE ' . BBCODES_TABLE . ' SET ' . $db->sql_build_array('UPDATE', [
			'bbcode_tag' => 'afterrename',
			'bbcode_match' => '[afterrename]{TEXT}[/afterrename]',
		]) . ' WHERE bbcode_id = ' . $rename_id);

		$this->install_ext('vse/abbc3');
		$repository = new toolbar_repository($db, $prefix);
		$layout = $repository->get_layout();
		self::assertSame($id, (int) $layout['bbcode:backfill']['bbcode_id']);
		self::assertSame('more', $layout['bbcode:backfill']['placement']);
		self::assertSame('more', $layout['bbcode:showafterenable']['placement']);
		self::assertSame('hidden', $layout['bbcode:hideafterenable']['placement']);
		self::assertArrayNotHasKey('bbcode:beforerename', $layout);
		self::assertArrayNotHasKey('bbcode:beforereplace', $layout);
		foreach (['afterrename' => [$rename_id, 'more'], 'afterreplace' => [$changed_tag_id, 'hidden']] as $tag => [$replacement_id, $placement])
		{
			$button = $layout['bbcode:' . $tag];
			self::assertSame($placement, $button['placement']);
			self::assertSame($tag, $button['icon']);
			self::assertSame('', $button['font_icon']);
			self::assertSame([], $repository->get_group_ids($replacement_id));
		}
		self::assertSame($before['bbcode:sametag'], $layout['bbcode:sametag']);
		self::assertSame([5], $repository->get_group_ids($same_tag_id));
		$changed = array_flip(['bbcode:backfill', 'bbcode:showafterenable', 'bbcode:hideafterenable', 'bbcode:beforerename', 'bbcode:afterrename', 'bbcode:beforereplace', 'bbcode:afterreplace']);
		self::assertSame(array_diff_key($before, $changed), array_diff_key($layout, $changed));

		$this->login();
		$crawler = self::request('GET', "posting.php?mode=post&f=2&sid=$this->sid");
		self::assertCount(1, $crawler->filter('.abbc3-more__tray [data-abbc3-name="backfill"]'));
		self::assertCount(1, $crawler->filter('.abbc3-more__tray [data-abbc3-name="showafterenable"]'));
		self::assertCount(0, $crawler->filter('[data-abbc3-name="hideafterenable"]'));
		self::assertCount(1, $crawler->filter('.abbc3-more__tray [data-abbc3-name="afterrename"]'));
		$this->logout();

		$this->disable_ext('vse/abbc3');
		$this->install_ext('vse/abbc3');
		$repository = new toolbar_repository($db, $prefix);
		self::assertSame($layout, $repository->get_layout());

		foreach ([$id, $show_id, $hide_id, $rename_id, $changed_tag_id, $same_tag_id] as $custom_id)
		{
			$repository->remove_bbcode($custom_id);
			$db->sql_query('DELETE FROM ' . BBCODES_TABLE . ' WHERE bbcode_id = ' . $custom_id);
		}
		$this->purge_cache();
	}

	/**
	 * Create an independent BBCode for the toolbar lifecycle test.
	 *
	 * @param string $tag Custom BBCode tag
	 * @param bool $display Whether to display the BBCode on the posting form
	 * @return int ID of the inserted BBCode
	 */
	protected function insert_custom_bbcode($tag, $display)
	{
		$db = $this->get_db();
		$result = $db->sql_query('SELECT MAX(bbcode_id) AS max_id FROM ' . BBCODES_TABLE);
		$id = (int) $db->sql_fetchfield('max_id', false, $result) + 1;
		$db->sql_freeresult($result);
		$db->sql_query('INSERT INTO ' . BBCODES_TABLE . ' ' . $db->sql_build_array('INSERT', [
			'bbcode_id' => $id,
			'bbcode_tag' => $tag,
			'bbcode_match' => '[' . $tag . ']{TEXT}[/' . $tag . ']',
			'bbcode_tpl' => '<span>{TEXT}</span>',
			'bbcode_helpline' => '',
			'display_on_posting' => (int) $display,
			'first_pass_match' => '',
			'first_pass_replace' => '',
			'second_pass_match' => '',
			'second_pass_replace' => '',
		]));

		return $id;
	}

	/**
	 * Read the installed font BBCode’s replacement template.
	 *
	 * @return array|false Template row or false if the definition is missing
	 */
	protected function get_font_definition()
	{
		$db = $this->get_db();
		$result = $db->sql_query("SELECT bbcode_tpl FROM phpbb_bbcodes WHERE LOWER(bbcode_tag) IN ('font', 'font=')");
		$row = $db->sql_fetchrow($result);
		$db->sql_freeresult($result);
		return $row;
	}
}
