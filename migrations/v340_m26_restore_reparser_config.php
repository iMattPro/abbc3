<?php
/**
 * Advanced BBCode Box
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\migrations;

class v340_m26_restore_reparser_config extends \phpbb\db\migration\migration
{
	/**
	 * {@inheritdoc}
	 */
	public static function depends_on()
	{
		return ['\vse\abbc3\migrations\v340_m25_update_bbcodes'];
	}

	/**
	 * {@inheritdoc}
	 */
	public function update_data()
	{
		return [['custom', [[$this, 'restore_reparser_config']]]];
	}

	/**
	 * Restore phpBB settings without making them part of the extension's purge.
	 *
	 * @return void
	 */
	public function restore_reparser_config(): void
	{
		foreach (['text_reparser.post_text', 'text_reparser.pm_text'] as $name)
		{
			foreach (['_cron_interval' => 10, '_last_cron' => 0] as $suffix => $default)
			{
				$key = $name . $suffix;
				if (!isset($this->config[$key]))
				{
					$this->config->set($key, $default);
				}
			}
		}
	}
}
