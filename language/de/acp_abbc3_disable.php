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
	'ABBC3_DISABLE_WARNING'		=> 'Warnung: Verborgener Text und verborgene Anhänge können sichtbar werden.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Solange Advanced [BBCode] Box deaktiviert ist, kann phpBB Anhänge innerhalb von [hidden] als gewöhnliche Beitragsanhänge anzeigen. Wenn Gäste antworten dürfen, können sie Text innerhalb von [hidden] beim Zitieren eines Beitrags oder in der Themenübersicht unter dem Antwortformular sehen. Deaktiviere das Board vor einer Aktualisierung zuerst im Administrationsbereich unter Allgemein → Board-Einstellungen. Aktiviere Advanced [BBCode] Box erneut, bevor du das Board wieder freigibst. Administratoren und Moderatoren können weiterhin auf ein deaktiviertes Board zugreifen.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Wenn du Advanced [BBCode] Box entfernst, prüfe die betroffenen Beiträge und entferne vertraulichen Text oder Anhänge oder beschränke den Zugriff auf die betroffenen Beiträge, bevor du das Board wieder freigibst. Durch Löschen oder Ändern der BBCode-Definition für [hidden] kann auch Text in bestehenden Beiträgen sichtbar werden.',
]);
