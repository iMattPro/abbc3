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
	'ABBC3_DISABLE_WARNING'		=> 'هشدار: پیوست‌های پنهان ممکن است قابل مشاهده شوند.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'وقتی Advanced [BBCode] Box غیرفعال است، phpBB ممکن است پیوست‌های داخل [hidden] را مانند پیوست‌های عادی نوشته نمایش دهد. برای به‌روزرسانی، ابتدا از بخش عمومی ← تنظیمات انجمن در تابلوی مدیریت، انجمن را غیرفعال کنید. پیش از بازگشایی انجمن، Advanced [BBCode] Box را دوباره فعال کنید. مدیران و ناظمان همچنان می‌توانند به انجمن غیرفعال دسترسی داشته باشند.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'اگر Advanced [BBCode] Box را حذف می‌کنید، پیش از بازگشایی انجمن نوشته‌های مربوط را بررسی کنید و پیوست‌های حساس را حذف کنید یا دسترسی به آن‌ها را محدود کنید. حذف یا تغییر تعریف BBCode مربوط به [hidden] ممکن است متن نوشته‌های موجود را نیز نمایان کند.',
]);
