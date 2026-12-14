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
	'ABBC3_DISABLE_WARNING'		=> 'Upozornenie: Skrytý text a skryté prílohy sa môžu zobraziť.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Keď je rozšírenie Advanced [BBCode] Box zakázané, phpBB môže zobrazovať prílohy vnútri [hidden] ako bežné prílohy príspevkov. Ak môžu hostia odpovedať, môžu text vnútri [hidden] vidieť pri citovaní príspevku alebo v prehľade témy pod formulárom na odpoveď. Pri aktualizácii najprv vypnite fórum v administračnom paneli v časti Všeobecné → Nastavenia fóra. Pred opätovným sprístupnením fóra povoľte Advanced [BBCode] Box. Správcovia a moderátori majú naďalej prístup k vypnutému fóru.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Ak odstraňujete Advanced [BBCode] Box, skontrolujte dotknuté príspevky a pred opätovným sprístupnením fóra odstráňte citlivý text či prílohy alebo obmedzte prístup k dotknutým príspevkom. Odstránenie alebo zmena definície BBCode [hidden] môže odhaliť aj text v existujúcich príspevkoch.',
]);
