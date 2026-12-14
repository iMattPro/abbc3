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
	'ABBC3_DISABLE_WARNING'		=> 'Hoiatus: Peidetud tekst ja manused võivad nähtavaks muutuda.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Kui Advanced [BBCode] Box on keelatud, võib phpBB kuvada [hidden] sees olevaid manuseid tavaliste postituse manustena. Kui külalised saavad vastata, võivad nad näha [hidden] sees olevat teksti postituse tsiteerimisel või vastamisvormi all teema ülevaates. Uuendamiseks lülita foorum esmalt välja administraatori juhtpaneeli jaotises Üldine → Foorumi seaded. Enne foorumi taasavamist luba Advanced [BBCode] Box uuesti. Administraatorid ja moderaatorid pääsevad ka väljalülitatud foorumile ligi.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Kui eemaldad laienduse Advanced [BBCode] Box, vaata mõjutatud postitused üle ja eemalda tundlik tekst või manused või piira mõjutatud postitustele juurdepääsu enne foorumi taasavamist. [hidden] BBCode’i definitsiooni kustutamine või muutmine võib nähtavaks teha ka olemasolevate postituste teksti.',
]);
