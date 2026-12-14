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
	'ABBC3_DISABLE_WARNING'		=> 'Upozornění: Skrytý text a skryté přílohy se mohou zobrazit.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Když je rozšíření Advanced [BBCode] Box zakázané, může phpBB zobrazovat přílohy uvnitř [hidden] jako běžné přílohy příspěvků. Pokud mohou hosté odpovídat, mohou text uvnitř [hidden] vidět při citování příspěvku nebo v přehledu tématu pod formulářem pro odpověď. Před aktualizací nejprve vypněte fórum v administračním panelu v části Obecné → Nastavení fóra. Před opětovným zpřístupněním fóra povolte Advanced [BBCode] Box. Správci a moderátoři mají přístup i k vypnutému fóru.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Pokud Advanced [BBCode] Box odstraňujete, zkontrolujte dotčené příspěvky a před opětovným zpřístupněním fóra odstraňte citlivý text či přílohy nebo omezte přístup k dotčeným příspěvkům. Odstranění nebo změna definice BBCode [hidden] může také odhalit text ve stávajících příspěvcích.',
]);
