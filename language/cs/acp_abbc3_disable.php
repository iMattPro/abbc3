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
	'ABBC3_DISABLE_WARNING'		=> 'Upozornění: Skryté přílohy se mohou zobrazit.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Když je rozšíření Advanced [BBCode] Box zakázané, může phpBB zobrazovat přílohy uvnitř [hidden] jako běžné přílohy příspěvků. Před aktualizací nejprve vypněte fórum v administračním panelu v části Obecné → Nastavení fóra. Před opětovným zpřístupněním fóra povolte Advanced [BBCode] Box. Správci a moderátoři mají přístup i k vypnutému fóru.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Pokud Advanced [BBCode] Box odstraňujete, zkontrolujte dotčené příspěvky a před opětovným zpřístupněním fóra odstraňte citlivé přílohy nebo omezte přístup k nim. Odstranění nebo změna definice BBCode [hidden] může také odhalit text ve stávajících příspěvcích.',
]);
