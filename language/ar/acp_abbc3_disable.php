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
	'ABBC3_DISABLE_WARNING'		=> 'تحذير: قد تصبح المرفقات المخفية مرئية.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'عند تعطيل Advanced [BBCode] Box، قد يعرض phpBB المرفقات الموجودة داخل [hidden] كمرفقات عادية في المشاركات. عند التحديث، عطّل المنتدى أولًا من عام ← إعدادات المنتدى في لوحة تحكم الإدارة. أعد تفعيل Advanced [BBCode] Box قبل إعادة فتح المنتدى. لا يزال بإمكان المديرين والمشرفين الوصول إلى المنتدى المعطّل.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'إذا كنت ستزيل Advanced [BBCode] Box، فراجع المشاركات المتأثرة واحذف المرفقات الحساسة أو قيّد الوصول إليها قبل إعادة فتح المنتدى. قد يؤدي حذف تعريف BBCode الخاص بالوسم [hidden] أو تغييره أيضًا إلى كشف النص في المشاركات الموجودة.',
]);
