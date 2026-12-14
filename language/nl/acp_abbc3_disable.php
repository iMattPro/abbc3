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
	'ABBC3_DISABLE_WARNING'		=> 'Waarschuwing: verborgen tekst en bijlagen kunnen zichtbaar worden.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Zolang Advanced [BBCode] Box is uitgeschakeld, kan phpBB bijlagen binnen [hidden] weergeven als gewone bijlagen bij berichten. Als gasten kunnen reageren, kunnen ze de tekst binnen [hidden] zien bij het citeren van een bericht of in het onderwerpsoverzicht onder het reactieformulier. Schakel het forum voor een update eerst uit via Algemeen → Foruminstellingen in het beheerderspaneel. Schakel Advanced [BBCode] Box weer in voordat je het forum heropent. Beheerders en moderators hebben nog steeds toegang tot een uitgeschakeld forum.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Als je Advanced [BBCode] Box verwijdert, controleer dan de betreffende berichten en verwijder gevoelige tekst of bijlagen, of beperk de toegang tot de betreffende berichten, voordat je het forum heropent. Ook kan het verwijderen of wijzigen van de BBCode-definitie voor [hidden] tekst in bestaande berichten zichtbaar maken.',
]);
