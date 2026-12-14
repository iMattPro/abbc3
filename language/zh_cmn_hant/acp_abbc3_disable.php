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
	'ABBC3_DISABLE_WARNING'		=> '警告：隱藏的文字和附件可能會顯示。',
	'ABBC3_DISABLE_FOR_UPDATE'	=> '停用 Advanced [BBCode] Box 後，phpBB 可能會將 [hidden] 內的附件顯示為一般文章附件。如果訪客可以回覆，他們在引用文章或查看回覆表單下方的主題回顧時，可能會看到 [hidden] 內的文字。更新前，請先在管理控制台的「一般 → 討論區設定」中關閉討論區。重新開放討論區前，請重新啟用 Advanced [BBCode] Box。管理員和版主仍可存取已關閉的討論區。',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> '如果要移除 Advanced [BBCode] Box，請在重新開放討論區前檢查受影響的文章，並刪除敏感文字或附件，或限制對受影響文章的存取。刪除或變更 [hidden] 的 BBCode 定義也可能讓現有文章中的文字曝光。',
]);
