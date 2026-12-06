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
	'ABBC3_DISABLE_WARNING'		=> 'Ostrzeżenie: ukryte załączniki mogą stać się widoczne.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Gdy rozszerzenie Advanced [BBCode] Box jest wyłączone, phpBB może wyświetlać załączniki umieszczone wewnątrz [hidden] jako zwykłe załączniki do postów. Przed aktualizacją wyłącz forum w panelu administracji w sekcji Ogólne → Ustawienia witryny. Włącz ponownie Advanced [BBCode] Box przed ponownym otwarciem forum. Administratorzy i moderatorzy nadal mają dostęp do wyłączonego forum.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Jeśli usuwasz Advanced [BBCode] Box, przejrzyj posty, których to dotyczy, i przed ponownym otwarciem forum usuń poufne załączniki lub ogranicz dostęp do nich. Usunięcie lub zmiana definicji BBCode [hidden] może też ujawnić tekst w istniejących postach.',
]);
