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
	'ABBC3_DISABLE_WARNING'		=> 'אזהרה: טקסט וקבצים מצורפים מוסתרים עלולים להפוך לגלויים.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'כאשר Advanced [BBCode] Box מושבתת, phpBB עשויה להציג קבצים מצורפים בתוך [hidden] כקבצים מצורפים רגילים בהודעות. אם אורחים יכולים להגיב, הם עלולים לראות את הטקסט שבתוך [hidden] בעת ציטוט הודעה או בעת צפייה בסקירת הנושא שמתחת לטופס התגובה. לפני עדכון, השביתו תחילה את המערכת דרך כללי ← הגדרות מערכת בלוח הבקרה למנהל הראשי. הפעילו שוב את Advanced [BBCode] Box לפני פתיחת המערכת מחדש. מנהלים ומפקחים עדיין יכולים לגשת למערכת מושבתת.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'אם אתם מסירים את Advanced [BBCode] Box, בדקו את ההודעות המושפעות והסירו טקסט או קבצים מצורפים רגישים, או הגבילו את הגישה להודעות המושפעות, לפני פתיחת המערכת מחדש. מחיקה או שינוי של הגדרת ה־BBCode עבור [hidden] עלולים לחשוף גם טקסט בהודעות קיימות.',
]);
