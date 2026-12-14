<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\migrations;

class v340_m24_pipes_action extends \phpbb\db\migration\migration
{
	/**
	 * {@inheritdoc}
	 */
	public static function depends_on()
	{
		return ['\vse\abbc3\migrations\v340_m23_toolbar_integrity'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function update_data()
	{
		return [
			['custom', [[$this, 'convert_pipes']]],
		];
	}

	/**
	 * Preserve the bundled Pipes button's layout and remove its BBCode definition.
	 *
	 * ABBC3 never offered [pipes]...[/pipes] as markup for posts. The bundled BBCode
	 * record let the Pipes help button use toolbar ordering, group permissions, and
	 * icon settings. Clicking the button opened a dialog with pipe-table examples
	 * and never inserted [pipes] tags. Authors write pipe-table syntax directly in
	 * posts, where the PipeTables plugin parses it.
	 *
	 * @return void
	 * @throws \Throwable
	 */
	public function convert_pipes()
	{
		$toolbar = $this->table_prefix . 'abbc3_toolbar';
		$groups = $this->table_prefix . 'abbc3_bbcode_groups';
		$bbcodes = $this->table_prefix . 'bbcodes';

		$this->db->sql_transaction('begin');
		try
		{
			$result = $this->db->sql_query("SELECT bbcode_id,
				CASE WHEN button_key = 'action:pipes' THEN 'action' ELSE 'legacy' END AS pipes_type
				FROM " . $toolbar . '
				WHERE ' . $this->db->sql_in_set('button_key', ['action:pipes', 'bbcode:pipes']));
			$buttons = array_column($this->db->sql_fetchrowset($result), 'bbcode_id', 'pipes_type');
			$this->db->sql_freeresult($result);
			$has_action = isset($buttons['action']);

			$sql = 'SELECT bbcode_id, bbcode_match, bbcode_tpl
				FROM ' . $bbcodes . "
				WHERE LOWER(bbcode_tag) = 'pipes' AND bbcode_helpline = 'ABBC3_PIPE_TABLES'
				ORDER BY bbcode_id";
			$result = $this->db->sql_query($sql);
			$definitions = $this->db->sql_fetchrowset($result);
			$this->db->sql_freeresult($result);

			$action = ['button_key' => 'action:pipes', 'button_type' => 'action', 'bbcode_id' => 0];
			$bundled_ids = [];
			foreach ($definitions as $definition)
			{
				if ($definition['bbcode_match'] === '[pipes]{TEXT}[/pipes]'
					&& in_array($definition['bbcode_tpl'], ['{TEXT}', '<pre>{TEXT}</pre>'], true))
				{
					$bundled_ids[] = (int) $definition['bbcode_id'];
				}
			}

			if (!$has_action && isset($buttons['legacy']) && in_array((int) $buttons['legacy'], $bundled_ids, true))
			{
				$sql = 'UPDATE ' . $toolbar . '
					SET ' . $this->db->sql_build_array('UPDATE', $action) . "
					WHERE button_key = 'bbcode:pipes' AND bbcode_id = " . (int) $buttons['legacy'];
				$this->db->sql_query($sql);
				$has_action = $this->db->sql_affectedrows() > 0;
			}

			foreach (array_chunk($bundled_ids, 500) as $ids)
			{
				$where_ids = $this->db->sql_in_set('bbcode_id', $ids);
				$this->db->sql_query('DELETE FROM ' . $groups . ' WHERE ' . $where_ids);
				$this->db->sql_query('DELETE FROM ' . $toolbar . ' WHERE ' . $where_ids);
				$this->db->sql_query('DELETE FROM ' . $bbcodes . ' WHERE ' . $where_ids);
			}

			if (!$has_action)
			{
				$result = $this->db->sql_query('SELECT MAX(sort_order) AS last_order FROM ' . $toolbar . " WHERE placement = 'more'");
				$order = (int) $this->db->sql_fetchfield('last_order');
				$this->db->sql_freeresult($result);

				$action += ['placement' => 'more', 'sort_order' => $order + 1, 'icon' => 'pipes'];
				$this->db->sql_query('INSERT INTO ' . $toolbar . ' ' . $this->db->sql_build_array('INSERT', $action));
			}

			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $e)
		{
			$this->db->sql_transaction('rollback');
			throw $e;
		}
	}
}
