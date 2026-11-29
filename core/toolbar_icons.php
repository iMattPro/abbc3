<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace vse\abbc3\core;

use phpbb\extension\manager;

class toolbar_icons
{
	/**
	 * Find available icon choices and resolve their files in each format.
	 *
	 * @param manager $extension_manager Extension manager
	 * @return array Icon choices and paths keyed by format and saved icon name
	 */
	public static function discover(manager $extension_manager)
	{
		$bundled_choices = $custom_choices = [];
		$paths = ['png' => [], 'svg' => []];
		foreach (['svg', 'png'] as $format)
		{
			$bundled = $local = $pinned = [];
			$found = $extension_manager->get_finder()
				->set_extensions(['vse/abbc3'])
				->suffix('.' . $format)
				->extension_directory('/images/icons')
				->core_path('images/abbc3/icons/')
				->find();
			foreach ($found as $path => $source)
			{
				$filename = basename($path);
				$name = basename($path, '.' . $format);
				if (!preg_match('/^[a-z0-9_-]{1,251}$/iD', $name))
				{
					continue;
				}
				if ($source === '/')
				{
					if (strlen($name) <= 64)
					{
						$local[$name] = $local[$name] ?? $path;
					}
					if ($path === 'images/abbc3/icons/' . $filename)
					{
						$pinned[$filename] = $path;
					}
				}
				else
				{
					$bundled[$name] = $bundled[$name] ?? $path;
				}
			}

			// Extensionless selections retain the posting toolbar's bundled-first lookup.
			$paths[$format] = $bundled + $local + $pinned;
			$bundled_choices += $bundled;
			$custom_choices += $pinned;
		}

		ksort($bundled_choices);
		ksort($custom_choices);
		return [
			'bundled' => array_map('strval', array_keys($bundled_choices)),
			'custom' => array_map('strval', array_keys($custom_choices)),
			'paths' => $paths,
		];
	}
}
