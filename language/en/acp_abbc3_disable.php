<?php
/**
 * Advanced BBCode Box
 *
 * @copyright (c) 2026 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'ABBC3_DISABLE_WARNING'		=> 'Warning: Hidden attachments can become visible.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'While Advanced [BBCode] Box is disabled, phpBB can display attachments inside [hidden] as regular post attachments. For an update, disable the board first under General → Board settings in the ACP. Re-enable Advanced [BBCode] Box before reopening the board. Administrators and moderators can still access a disabled board.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'If you are removing Advanced [BBCode] Box, review affected posts and remove or restrict sensitive attachments before reopening the board. Deleting or changing the [hidden] BBCode definition can also expose text in existing posts.',
]);
