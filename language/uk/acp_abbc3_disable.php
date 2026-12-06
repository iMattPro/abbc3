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
	'ABBC3_DISABLE_WARNING'		=> 'Увага: приховані вкладення можуть стати видимими.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Поки розширення Advanced [BBCode] Box вимкнено, phpBB може показувати вкладення всередині [hidden] як звичайні вкладення до дописів. Перед оновленням вимкніть форум у розділі «Загальне → Налаштування форуму» панелі адміністратора. Знову ввімкніть Advanced [BBCode] Box, перш ніж відкривати форум. Адміністратори й модератори зберігають доступ до вимкненого форуму.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Якщо ви видаляєте Advanced [BBCode] Box, перегляньте відповідні дописи та видаліть конфіденційні вкладення або обмежте доступ до них, перш ніж знову відкривати форум. Видалення або зміна визначення BBCode [hidden] також може розкрити текст у наявних дописах.',
]);
