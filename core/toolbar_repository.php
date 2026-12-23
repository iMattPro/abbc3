<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\core;

use phpbb\db\driver\driver_interface;

class toolbar_repository
{
	public const SEPARATOR = 'separator';

	/** @var driver_interface */
	protected $db;

	/** @var string */
	protected $toolbar_table;

	/** @var string */
	protected $groups_table;

	protected $layout;
	protected $include_native_font_icons = false;
	protected $group_ids;
	protected $group_rules;

	/**
	 * Initialize the toolbar repository for the board’s table prefix.
	 *
	 * @param driver_interface $db Database connection
	 * @param string $table_prefix Board table prefix
	 */
	public function __construct(driver_interface $db, $table_prefix)
	{
		$this->db = $db;
		$this->toolbar_table = $table_prefix . 'abbc3_toolbar';
		$this->groups_table = $table_prefix . 'abbc3_bbcode_groups';
	}

	/**
	 * Select native font icons when the ACP has verified the column exists.
	 *
	 * @param bool $include Include native font icons in layout reads
	 */
	public function set_include_native_font_icons(bool $include): void
	{
		if ($this->include_native_font_icons !== $include)
		{
			$this->include_native_font_icons = $include;
			$this->layout = null;
		}
	}

	/**
	 * Load the saved toolbar layout with custom BBCode names, help lines and optional native icons.
	 *
	 * @return array Layout rows keyed by button key
	 */
	public function get_layout()
	{
		if ($this->layout !== null)
		{
			return $this->layout;
		}

		$sql = 'SELECT t.*, b.bbcode_tag, b.bbcode_helpline' . ($this->include_native_font_icons ? ', b.bbcode_font_icon' : '') . '
			FROM ' . $this->toolbar_table . ' t
			LEFT JOIN ' . BBCODES_TABLE . ' b ON b.bbcode_id = t.bbcode_id
			ORDER BY t.placement, t.sort_order, t.button_key';
		$result = $this->db->sql_query($sql);
		$layout = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$layout[$row['button_key']] = $row;
		}
		$this->db->sql_freeresult($result);

		return $this->layout = $layout;
	}

	/**
	 * Save placements and icons, then update the posting visibility of registered BBCodes.
	 *
	 * @param array $placements Ordered button keys and separator markers grouped by placement
	 * @param array $icons Image icon names keyed by button key
	 * @param array $font_icons Font icon names keyed by button key
	 * @param array $feature_states Enabled flags keyed by BBCode tag
	 * @param bool $require_complete Require every current button exactly once
	 * @return bool Whether the layout was saved
	 * @throws \Throwable If writing the layout or posting flags fails
	 */
	public function save_layout(array $placements, array $icons, array $font_icons, array $feature_states = [], bool $require_complete = false): bool
	{
		$this->layout = null;
		$this->db->sql_transaction('begin');
		try
		{
			$layout = $this->get_layout();
			$this->layout = null;
			$existing_separators = [];
			foreach ($layout as $key => $row)
			{
				if ($require_complete && $row['button_type'] === 'bbcode'
					&& ($row['bbcode_tag'] === null || !$this->matches_bbcode_tag($key, $row['bbcode_tag'])))
				{
					$this->db->sql_transaction('commit');
					return false;
				}
				if ($row['button_type'] === self::SEPARATOR)
				{
					$existing_separators[$key] = [
						'placement' => $row['placement'],
						'sort_order' => (int) $row['sort_order'],
						'button_key' => $key,
						'button_type' => self::SEPARATOR,
					];
					unset($layout[$key]);
				}
			}
			$normalized = ['primary' => [], 'more' => [], 'hidden' => []];
			$seen = [];
			foreach (array_keys($normalized) as $placement)
			{
				foreach (($placements[$placement] ?? []) as $key)
				{
					if ($key === self::SEPARATOR)
					{
						if ($placement !== 'hidden')
						{
							$normalized[$placement][] = self::SEPARATOR;
						}
					}
					else if (isset($layout[$key]) && !isset($seen[$key]))
					{
						$normalized[$placement][] = $key;
						$seen[$key] = true;
					}
					else if ($require_complete)
					{
						$this->db->sql_transaction('commit');
						return false;
					}
				}
			}
			$missing = array_diff_key($layout, $seen);
			if ($require_complete && $missing)
			{
				$this->db->sql_transaction('commit');
				return false;
			}
			$normalized['hidden'] = array_merge($normalized['hidden'], array_keys($missing));

			$separators = [];
			foreach (['primary', 'more', 'hidden'] as $placement)
			{
				foreach ($normalized[$placement] as $order => $key)
				{
					$sql_ary = [
						'placement' => $placement,
						'sort_order' => $order + 1,
					];
					if ($key === self::SEPARATOR)
					{
						$separator_key = self::SEPARATOR . ':' . $placement . ':' . ($order + 1);
						$separators[$separator_key] = $sql_ary + [
							'button_key' => $separator_key,
							'button_type' => self::SEPARATOR,
						];
						continue;
					}
					if (array_key_exists($key, $icons) && preg_match('/^(?:[a-zA-Z0-9_-]{1,64}|[a-zA-Z0-9_-]{1,251}\.(?:png|svg))?$/D', $icons[$key]))
					{
						$sql_ary['icon'] = $icons[$key];
					}
					if (array_key_exists($key, $font_icons))
					{
						$font_icon = preg_replace('/^fa-/i', '', trim($font_icons[$key]));
						if (preg_match('/^(?:[a-z0-9-]{1,64})?$/i', $font_icon))
						{
							$sql_ary['font_icon'] = strtolower($font_icon);
						}
					}
					$changes = array_diff_assoc($sql_ary, $layout[$key]);
					if (!$changes)
					{
						continue;
					}
					$sql = 'UPDATE ' . $this->toolbar_table . '
						SET ' . $this->db->sql_build_array('UPDATE', $changes) . "
						WHERE button_key = '" . $this->db->sql_escape($key) . "'";
					$this->db->sql_query($sql);
					$layout[$key] = array_replace($layout[$key], $changes);
				}
			}
			if ($separators !== $existing_separators)
			{
				$this->db->sql_query('DELETE FROM ' . $this->toolbar_table . "
					WHERE button_type = '" . self::SEPARATOR . "'");
				if ($separators)
				{
					$this->db->sql_multi_insert($this->toolbar_table, array_values($separators));
				}
			}
			$this->apply_visibility($layout, $feature_states);
			$this->db->sql_transaction('commit');
			return true;
		}
		catch (\Throwable $e)
		{
			$this->db->sql_transaction('rollback');
			throw $e;
		}
	}

	/**
	 * Reconcile saved toolbar entries with phpBB’s current BBCodes.
	 *
	 * Clean up stale toolbar entries and group assignments, then register missing buttons.
	 *
	 * @param array $feature_states Enabled flags keyed by BBCode tag, used to preserve placement for disabled features
	 * @param bool $missing_only Preserve placement of existing buttons
	 * @return void
	 * @throws \Throwable If reconciling a toolbar entry fails
	 */
	public function reconcile_layout(array $feature_states, bool $missing_only = false)
	{
		$this->layout = $this->group_ids = $this->group_rules = null;
		$this->db->sql_transaction('begin');
		try
		{
			$this->db->sql_query('DELETE FROM ' . $this->groups_table . '
				WHERE NOT EXISTS (SELECT 1 FROM ' . BBCODES_TABLE . ' b WHERE b.bbcode_id = ' . $this->groups_table . '.bbcode_id)');
			$this->reconcile_bbcode_buttons($feature_states, $this->discard_stale_buttons(), $missing_only);
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $e)
		{
			$this->layout = $this->group_ids = $this->group_rules = null;
			$this->db->sql_transaction('rollback');
			throw $e;
		}
	}

	protected function matches_bbcode_tag(string $key, string $tag): bool
	{
		return $key === 'bbcode:' . strtolower(rtrim($tag, '='));
	}

	/**
	 * Remove entries whose BBCode ID and normalized tag no longer match.
	 * Return the IDs of current BBCodes that need a new button.
	 *
	 * @return int[] IDs of current BBCodes whose stale entries were removed and need a new button
	 */
	protected function discard_stale_buttons(): array
	{
		$stale_keys = $reset_ids = $matching_ids = [];
		foreach ($this->get_layout() as $key => $row)
		{
			if ($row['button_type'] !== 'bbcode')
			{
				continue;
			}

			$id = (int) $row['bbcode_id'];
			$tag = $row['bbcode_tag'];
			if ($tag !== null && $this->matches_bbcode_tag($key, $tag))
			{
				$matching_ids[$id] = true;
				continue;
			}

			$stale_keys[] = $key;
			if ($tag !== null)
			{
				$reset_ids[$id] = true;
			}
		}

		foreach (array_chunk($stale_keys, 500) as $keys)
		{
			$this->db->sql_query('DELETE FROM ' . $this->toolbar_table . ' WHERE ' . $this->db->sql_in_set('button_key', $keys));
		}
		$reset_ids = array_keys(array_diff_key($reset_ids, $matching_ids));
		foreach (array_chunk($reset_ids, 500) as $ids)
		{
			$this->db->sql_query('DELETE FROM ' . $this->groups_table . ' WHERE ' . $this->db->sql_in_set('bbcode_id', $ids));
		}
		$this->layout = null;
		return $reset_ids;
	}

	/**
	 * Register missing custom buttons and optionally update saved placement from phpBB’s posting flags.
	 *
	 * @param array $feature_states Enabled flags keyed by normalized BBCode tag
	 * @param int[] $reset_ids IDs that require new button entries
	 * @param bool $missing_only Register missing entries and preserve saved toolbar settings
	 * @return void
	 * @throws \Throwable
	 */
	protected function reconcile_bbcode_buttons(array $feature_states, array $reset_ids, bool $missing_only)
	{
		$sql = 'SELECT DISTINCT b.bbcode_id, b.bbcode_tag, b.display_on_posting
			FROM ' . BBCODES_TABLE . ' b
			LEFT JOIN ' . $this->toolbar_table . ' t ON t.bbcode_id = b.bbcode_id
			WHERE ' . ($missing_only ? 't.bbcode_id IS NULL' : "
				(b.display_on_posting = 1 AND (t.bbcode_id IS NULL OR t.placement = 'hidden'))
				OR (b.display_on_posting = 0 AND t.placement IN ('primary', 'more'))");
		foreach (array_chunk($reset_ids, 500) as $ids)
		{
			$sql .= ' OR ' . $this->db->sql_in_set('b.bbcode_id', $ids);
		}
		$result = $this->db->sql_query($sql . ' ORDER BY b.bbcode_id');
		$changes = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if (!$changes)
		{
			return;
		}

		$this->layout = null;
		$layout = $this->load_button_rows();
		$rows_by_id = [];
		$positions = [];
		foreach ($layout as $key => $row)
		{
			$rows_by_id[(int) $row['bbcode_id']][$key] = $row;
			$positions[$row['placement']][$key] = (int) $row['sort_order'];
		}
		$next_order = static function ($placement, array $duplicates) use (&$positions) {
			$orders = array_diff_key($positions[$placement] ?? [], $duplicates);
			return ($orders ? max($orders) : 0) + 1;
		};

		foreach ($changes as $row)
		{
			$tag = strtolower(rtrim($row['bbcode_tag'], '='));
			if (isset($feature_states[$tag]) && !$feature_states[$tag])
			{
				continue;
			}

			$key = 'bbcode:' . $tag;
			$id = (int) $row['bbcode_id'];
			if (isset($layout[$key]) && (int) $layout[$key]['bbcode_id'] !== $id)
			{
				continue;
			}

			$rows = $rows_by_id[$id] ?? [];
			if ($missing_only && $rows)
			{
				continue;
			}
			$button = $this->write_bbcode_button($id, $tag, (bool) $row['display_on_posting'], $rows, $next_order);
			foreach ($rows as $old_key => $old_row)
			{
				unset($layout[$old_key], $positions[$old_row['placement']][$old_key]);
			}
			$layout[$key] = $button;
			$positions[$button['placement']][$key] = (int) $button['sort_order'];
		}
	}

	/**
	 * Register or update the toolbar entry for a custom BBCode.
	 *
	 * @param int $bbcode_id Custom BBCode ID
	 * @param string $tag Stored BBCode tag
	 * @param bool $display Whether to display the BBCode on the posting form
	 * @return void
	 * @throws \Throwable If synchronizing the toolbar entry fails
	 */
	public function sync_bbcode($bbcode_id, $tag, $display = true)
	{
		$this->layout = $this->group_ids = $this->group_rules = null;
		$bbcode_id = (int) $bbcode_id;
		$rows = $this->load_button_rows($bbcode_id);
		$tag = strtolower(rtrim($tag, '='));

		$this->write_bbcode_button($bbcode_id, $tag, (bool) $display, $rows, function ($placement) {
			return $this->next_order($placement);
		});
	}

	/**
	 * Load toolbar rows in key order so duplicate selection follows database collation.
	 *
	 * @param int|null $bbcode_id BBCode ID, or null to load all rows
	 * @return array Toolbar rows keyed by button key
	 */
	protected function load_button_rows($bbcode_id = null): array
	{
		$sql = 'SELECT * FROM ' . $this->toolbar_table;
		if ($bbcode_id !== null)
		{
			$sql .= ' WHERE bbcode_id = ' . (int) $bbcode_id;
		}
		$result = $this->db->sql_query($sql . ' ORDER BY button_key');
		$rows = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[$row['button_key']] = $row;
		}
		$this->db->sql_freeresult($result);
		return $rows;
	}

	/**
	 * Synchronize one BBCode using the supplied rows and append position.
	 *
	 * @param int $bbcode_id Custom BBCode ID
	 * @param string $tag Normalized BBCode tag
	 * @param bool $display Whether the button should be visible
	 * @param array $rows Existing toolbar rows for this BBCode, keyed by button key
	 * @param callable $next_order Computes an append position from the placement and duplicate rows
	 * @return array The synchronized toolbar row
	 * @throws \Throwable
	 */
	protected function write_bbcode_button(int $bbcode_id, string $tag, bool $display, array $rows, callable $next_order): array
	{
		$key = 'bbcode:' . $tag;
		$current_key = isset($rows[$key]) ? $key : (key($rows) ?? $key);
		$current = $rows[$current_key] ?? [];
		$placement = $current['placement'] ?? 'hidden';
		if (!$display)
		{
			$placement = 'hidden';
		}
		else if ($placement === 'hidden')
		{
			$placement = 'more';
		}

		/** @noinspection NotOptimalIfConditionsInspection */
		if (count($rows) === 1 && $current_key === $key && $current['button_type'] === 'bbcode' && $placement === $current['placement'])
		{
			return $current;
		}

		$this->db->sql_transaction('begin');
		try
		{
			$duplicates = array_diff_key($rows, [$current_key => true]);
			foreach (array_chunk(array_keys($duplicates), 500) as $keys)
			{
				$this->db->sql_query('DELETE FROM ' . $this->toolbar_table . '
					WHERE ' . $this->db->sql_in_set('button_key', $keys));
			}

			$button = [
				'button_key' => $key,
				'button_type' => 'bbcode',
				'bbcode_id' => $bbcode_id,
				'placement' => $placement,
				'sort_order' => $placement === ($current['placement'] ?? null)
					? (int) $current['sort_order']
					: $next_order($placement, $duplicates),
			];

			if ($current)
			{
				$sql = 'UPDATE ' . $this->toolbar_table . '
					SET ' . $this->db->sql_build_array('UPDATE', $button) . "
					WHERE button_key = '" . $this->db->sql_escape($current_key) . "'";
			}
			else
			{
				$button += ['icon' => $tag, 'font_icon' => ''];
				$sql = 'INSERT INTO ' . $this->toolbar_table . ' ' . $this->db->sql_build_array('INSERT', $button);
			}
			$this->db->sql_query($sql);
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $e)
		{
			$this->db->sql_transaction('rollback');
			throw $e;
		}

		return $button + $current;
	}

	/**
	 * Get the next sort position within a toolbar placement.
	 *
	 * @param string $placement Toolbar placement
	 * @return int Sort position for an appended button
	 */
	protected function next_order($placement)
	{
		$sql = 'SELECT MAX(sort_order) AS max_order FROM ' . $this->toolbar_table . "
			WHERE placement = '" . $this->db->sql_escape($placement) . "'";
		$result = $this->db->sql_query($sql);
		$order = (int) $this->db->sql_fetchfield('max_order') + 1;
		$this->db->sql_freeresult($result);
		return $order;
	}

	/**
	 * Set phpBB’s posting flags for the registered custom BBCodes in the supplied layout.
	 *
	 * @param array $layout Toolbar layout rows
	 * @param array $feature_states Enabled flags keyed by BBCode tag
	 * @return void
	 */
	protected function apply_visibility(array $layout, array $feature_states)
	{
		$registered = [];
		$enabled = [];
		foreach ($layout as $row)
		{
			if ($row['button_type'] !== 'bbcode' || empty($row['bbcode_id']))
			{
				continue;
			}
			$bbcode_id = (int) $row['bbcode_id'];
			$registered[$bbcode_id] = $bbcode_id;
			$tag = strtolower(rtrim($row['bbcode_tag'] ?? '', '='));
			$feature_enabled = !array_key_exists($tag, $feature_states) || !empty($feature_states[$tag]);
			if ($feature_enabled && in_array($row['placement'], ['primary', 'more'], true))
			{
				$enabled[$bbcode_id] = $bbcode_id;
			}
		}

		if ($registered)
		{
			$this->db->sql_query('UPDATE ' . BBCODES_TABLE . '
				SET display_on_posting = 0
				WHERE ' . $this->db->sql_in_set('bbcode_id', array_values($registered)));
		}
		if ($enabled)
		{
			$this->db->sql_query('UPDATE ' . BBCODES_TABLE . '
				SET display_on_posting = 1
				WHERE ' . $this->db->sql_in_set('bbcode_id', array_values($enabled)));
		}
	}

	/**
	 * Get the user groups that may use a custom BBCode.
	 *
	 * @param int $bbcode_id Custom BBCode ID
	 * @return int[] Allowed group IDs, or an empty array for unrestricted use
	 */
	public function get_group_ids($bbcode_id)
	{
		$this->load_group_rules();
		return $this->group_ids[(int) $bbcode_id] ?? [];
	}

	/**
	 * Replace a custom BBCode’s group assignments in one transaction.
	 *
	 * @param int $bbcode_id Custom BBCode ID
	 * @param array $group_ids Selected group IDs, or an empty array for unrestricted use
	 * @return void
	 * @throws \Throwable If replacing the group assignments fails
	 */
	public function set_group_ids($bbcode_id, array $group_ids)
	{
		$this->group_ids = $this->group_rules = null;
		$this->db->sql_transaction('begin');
		try
		{
			$this->db->sql_query('DELETE FROM ' . $this->groups_table . ' WHERE bbcode_id = ' . (int) $bbcode_id);
			$rows = [];
			foreach (array_unique(array_filter(array_map('intval', $group_ids))) as $group_id)
			{
				$rows[] = ['bbcode_id' => (int) $bbcode_id, 'group_id' => $group_id];
			}
			if ($rows)
			{
				$this->db->sql_multi_insert($this->groups_table, $rows);
			}
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $e)
		{
			$this->db->sql_transaction('rollback');
			throw $e;
		}
	}

	/**
	 * Delete a custom BBCode’s toolbar entries and group assignments in one transaction.
	 *
	 * @param int $bbcode_id Custom BBCode ID
	 * @return void
	 * @throws \Throwable If deleting the toolbar entries or group assignments fails
	 */
	public function remove_bbcode($bbcode_id)
	{
		$this->layout = $this->group_ids = $this->group_rules = null;
		$this->db->sql_transaction('begin');
		try
		{
			$this->db->sql_query('DELETE FROM ' . $this->groups_table . ' WHERE bbcode_id = ' . (int) $bbcode_id);
			$this->db->sql_query('DELETE FROM ' . $this->toolbar_table . ' WHERE bbcode_id = ' . (int) $bbcode_id);
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $e)
		{
			$this->db->sql_transaction('rollback');
			throw $e;
		}
	}

	/**
	 * Get the restrictions applied at parser setup.
	 *
	 * @return array Allowed group IDs keyed by stored BBCode tag
	 */
	public function get_all_group_rules()
	{
		$this->load_group_rules();
		return $this->group_rules;
	}

	/**
	 * Load group restrictions once per repository instance, indexed by BBCode ID and tag.
	 *
	 * @return void
	 */
	protected function load_group_rules()
	{
		if ($this->group_ids !== null)
		{
			return;
		}

		$sql = 'SELECT g.bbcode_id, g.group_id, b.bbcode_tag
			FROM ' . $this->groups_table . ' g
			LEFT JOIN ' . BBCODES_TABLE . ' b ON b.bbcode_id = g.bbcode_id
			ORDER BY g.bbcode_id, g.group_id';
		$result = $this->db->sql_query($sql);
		$ids = [];
		$rules = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$ids[(int) $row['bbcode_id']][] = (int) $row['group_id'];
			if ($row['bbcode_tag'] !== null)
			{
				$rules[$row['bbcode_tag']][] = (int) $row['group_id'];
			}
		}
		$this->db->sql_freeresult($result);
		$this->group_ids = $ids;
		$this->group_rules = $rules;
	}
}
