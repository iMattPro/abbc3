<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\migrations;

use phpbb\db\migration\container_aware_migration;

class v340_m21_toolbar extends container_aware_migration
{
	// effectively_installed() guard intentionally omitted

	/**
	 * {@inheritdoc}
	 */
	public static function depends_on()
	{
		return [
			'\vse\abbc3\migrations\v333_m13_update_bbcodes',
			'\vse\abbc3\migrations\v337_m18_auto_video',
			'\vse\abbc3\migrations\v3310_m20_update_bbcodes',
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'abbc3_toolbar' => [
					'COLUMNS' => [
						'button_key' => ['VCHAR:64', ''],
						'button_type' => ['VCHAR:16', ''],
						'bbcode_id' => ['UINT', 0],
						'placement' => ['VCHAR:16', 'more'],
						'sort_order' => ['UINT', 0],
						'icon' => ['VCHAR:255', ''],
						'font_icon' => ['VCHAR:64', ''],
					],
					'PRIMARY_KEY' => 'button_key',
					'KEYS' => [
						'placement' => ['INDEX', ['placement', 'sort_order']],
						'bbcode_id' => ['INDEX', 'bbcode_id'],
					],
				],
				$this->table_prefix . 'abbc3_bbcode_groups' => [
					'COLUMNS' => [
						'bbcode_id' => ['UINT', 0],
						'group_id' => ['UINT', 0],
					],
					'PRIMARY_KEY' => ['bbcode_id', 'group_id'],
					'KEYS' => [
						'group_id' => ['INDEX', 'group_id'],
					],
				],
			],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function revert_schema()
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'abbc3_toolbar',
				$this->table_prefix . 'abbc3_bbcode_groups',
			],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function update_data()
	{
		return [
			['custom', [[$this, 'migrate_toolbar']]],
			['custom', [[$this, 'migrate_groups']]],
			['custom', [[$this, 'cancel_fresh_install_reparse']]],
			['custom', [[$this, 'clear_install_context']]],
		];
	}

	/**
	 * Cancel the post and PM reparses queued by the legacy installer.
	 *
	 * @return void
	 */
	public function cancel_fresh_install_reparse()
	{
		if (empty($this->config['abbc3_fresh_install']))
		{
			return;
		}

		$this->config->delete('abbc3_reparse');

		/** @var \phpbb\textreparser\manager $reparser_manager */
		$reparser_manager = $this->container->get('text_reparser.manager');
		foreach (['text_reparser.post_text', 'text_reparser.pm_text'] as $name)
		{
			$last_cron = $name . '_last_cron';
			if (isset($this->config[$last_cron]) && $this->config[$last_cron] == 0)
			{
				$this->config->delete($last_cron);
			}
			if (!isset($this->config[$last_cron]))
			{
				$this->config->delete($name . '_cron_interval');
			}

			$resume_data = $reparser_manager->get_resume_data($name);
			if (!empty($resume_data['range-max']))
			{
				$reparser_manager->update_resume_data($name, 1, 0, 100);
			}
		}
	}

	/**
	 * Delete temporary flags without restoring them on migration reversal.
	 */
	public function clear_install_context()
	{
		$this->config->delete('abbc3_remove_bundled_soundcloud');
		$this->config->delete('abbc3_fresh_install');
	}

	/**
	 * Populate missing toolbar entries from the core buttons and legacy BBCode order.
	 *
	 * @return void
	 */
	public function migrate_toolbar()
	{
		$result = $this->db->sql_query('SELECT button_key, placement, sort_order FROM ' . $this->table_prefix . 'abbc3_toolbar');
		$existing = [];
		$last_order = ['primary' => 0, 'more' => 0, 'hidden' => 0];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$existing[$row['button_key']] = true;
			$placement = $row['placement'];
			$last_order[$placement] = max($last_order[$placement], (int) $row['sort_order']);
		}
		$this->db->sql_freeresult($result);

		$fresh = !empty($this->config['abbc3_fresh_install']);
		if ($fresh)
		{
			$this->apply_fresh_install_defaults();
		}
		$defaults = [
			'core:bold' => 'bold', 'core:italic' => 'italic', 'core:underline' => 'underline',
			'core:quote' => 'quote', 'core:code' => 'code', 'core:list' => 'listb',
			'core:list_ordered' => 'listo', 'core:list_item' => 'listitem', 'core:image' => 'img',
			'core:url' => 'url', 'extension:phpbb/mediaembed:media' => 'media', 'core:color' => 'fontcolor', 'core:size' => 'size',
		];

		$buttons = [];
		foreach ($defaults as $key => $icon)
		{
			$this->queue_button($buttons, $existing, $key, strstr($key, ':', true), 0, 'primary', $last_order['primary'], $icon);
		}

		$this->queue_button($buttons, $existing, 'action:plain', 'action', 0, 'more', $last_order['more'], 'plain');

		$sql = 'SELECT bbcode_id, bbcode_tag, display_on_posting, bbcode_order
			FROM ' . BBCODES_TABLE . '
			ORDER BY bbcode_order, bbcode_id';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$tag = strtolower(rtrim($row['bbcode_tag'], '='));
			$placement = empty($row['display_on_posting']) ? 'hidden' : 'more';
			$this->queue_button($buttons, $existing, 'bbcode:' . $tag, 'bbcode', (int) $row['bbcode_id'], $placement, $last_order[$placement], $tag);
		}
		$this->db->sql_freeresult($result);
		foreach (array_chunk($buttons, 500) as $batch)
		{
			$this->db->sql_multi_insert($this->table_prefix . 'abbc3_toolbar', $batch);
		}
	}

	/**
	 * Set default posting visibility and remove the redundant SoundCloud definition on a fresh installation.
	 *
	 * @return void
	 */
	protected function apply_fresh_install_defaults()
	{
		$sql = 'UPDATE ' . BBCODES_TABLE . '
			SET display_on_posting = 1
			WHERE bbcode_helpline ' . $this->db->sql_like_expression('ABBC3_' . $this->db->get_any_char());
		$this->db->sql_query($sql);

		if (!empty($this->config['abbc3_remove_bundled_soundcloud']))
		{
			// BBvideo handles SoundCloud URLs on new installations.
			$sql = 'DELETE FROM ' . BBCODES_TABLE . "
				WHERE LOWER(bbcode_tag) = 'soundcloud'
					AND bbcode_helpline = 'ABBC3_SOUNDCLOUD_HELPLINE'";
			$this->db->sql_query($sql);
		}
	}

	/**
	 * Copy distinct legacy BBCode group assignments into the new table.
	 *
	 * @return void
	 */
	public function migrate_groups()
	{
		$table = $this->table_prefix . 'abbc3_bbcode_groups';
		$result = $this->db->sql_query('SELECT bbcode_id, group_id FROM ' . $table);
		$existing = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$existing[(int) $row['bbcode_id']][(int) $row['group_id']] = true;
		}
		$this->db->sql_freeresult($result);

		$sql = 'SELECT bbcode_id, bbcode_group
			FROM ' . BBCODES_TABLE . '
			WHERE bbcode_group IS NOT NULL';
		$result = $this->db->sql_query($sql);
		$groups = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$bbcode_id = (int) $row['bbcode_id'];
			foreach (array_unique(array_map('intval', explode(',', $row['bbcode_group']))) as $group_id)
			{
				if ($group_id > 0 && !isset($existing[$bbcode_id][$group_id]))
				{
					$groups[] = ['bbcode_id' => $bbcode_id, 'group_id' => $group_id];
				}
			}
		}
		$this->db->sql_freeresult($result);
		foreach (array_chunk($groups, 500) as $batch)
		{
			$this->db->sql_multi_insert($table, $batch);
		}
	}

	/**
	 * Queue a toolbar entry if its key is still missing.
	 *
	 * @param array $buttons Toolbar rows to insert
	 * @param array $existing Existing and queued toolbar keys
	 * @param string $key Toolbar button key
	 * @param string $type Button type
	 * @param int $bbcode_id Custom BBCode ID, or zero for a built-in control
	 * @param string $placement Toolbar placement
	 * @param int $last_order Highest sort position in the destination, updated after insertion
	 * @param string $icon Image icon name
	 * @return void
	 */
	protected function queue_button(array &$buttons, array &$existing, $key, $type, $bbcode_id, $placement, &$last_order, $icon)
	{
		if (isset($existing[$key]))
		{
			return;
		}

		$buttons[] = [
			'button_key' => $key,
			'button_type' => $type,
			'bbcode_id' => (int) $bbcode_id,
			'placement' => $placement,
			'sort_order' => $last_order + 1,
			'icon' => $icon,
			'font_icon' => '',
		];
		$existing[$key] = true;
		++$last_order;
	}
}
