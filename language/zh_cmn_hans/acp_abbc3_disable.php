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
	'ABBC3_DISABLE_WARNING'		=> '警告：隐藏的文字和附件可能会显示。',
	'ABBC3_DISABLE_FOR_UPDATE'	=> '停用 Advanced [BBCode] Box 后，phpBB 可能会将 [hidden] 内的附件显示为普通帖子附件。如果游客可以回复，他们在引用帖子或查看回复表单下方的主题回顾时，可能会看到 [hidden] 内的文字。更新前，请先在管理控制面板的“常规 → 论坛设置”中关闭论坛。重新开放论坛前，请重新启用 Advanced [BBCode] Box。管理员和版主仍可访问已关闭的论坛。',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> '如果要移除 Advanced [BBCode] Box，请在重新开放论坛前检查受影响的帖子，并删除敏感文字或附件，或者限制对受影响帖子的访问。删除或更改 [hidden] 的 BBCode 定义也可能使现有帖子中的文字可见。',
]);
