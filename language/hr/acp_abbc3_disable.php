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
	'ABBC3_DISABLE_WARNING'		=> 'Upozorenje: Skriveni tekst i privici mogu postati vidljivi.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Dok je Advanced [BBCode] Box onemogućen, phpBB može prikazati privitke unutar oznake [hidden] kao obične privitke postova. Ako gosti mogu odgovarati, mogu vidjeti tekst unutar oznake [hidden] kad citiraju post ili pregledavaju temu ispod obrasca za odgovor. Prije nadogradnje onemogućite forum u administratorskoj upravljačkoj ploči pod Općenito → Postavke foruma. Ponovno omogućite Advanced [BBCode] Box prije nego što ponovno otvorite forum. Administratori i moderatori i dalje mogu pristupiti onemogućenom forumu.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Ako uklanjate Advanced [BBCode] Box, pregledajte zahvaćene postove te uklonite osjetljiv tekst ili privitke ili ograničite pristup zahvaćenim postovima prije ponovnog otvaranja foruma. Brisanje ili mijenjanje definicije BBCodea [hidden] može otkriti i tekst iz postojećih postova.',
]);
