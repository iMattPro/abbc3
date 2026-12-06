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
	'ABBC3_DISABLE_WARNING'		=> 'Внимание: скрытые вложения могут стать видимыми.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Пока расширение Advanced [BBCode] Box отключено, phpBB может показывать вложения внутри [hidden] как обычные вложения к сообщениям. Перед обновлением отключите конференцию в разделе «Общие → Настройки конференции» панели администратора. Включите Advanced [BBCode] Box перед повторным открытием конференции. Администраторы и модераторы сохраняют доступ к отключённой конференции.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Если вы удаляете Advanced [BBCode] Box, проверьте затронутые сообщения и удалите конфиденциальные вложения или ограничьте доступ к ним перед повторным открытием конференции. Удаление или изменение определения BBCode [hidden] также может раскрыть текст в существующих сообщениях.',
]);
