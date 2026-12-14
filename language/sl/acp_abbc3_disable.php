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
	'ABBC3_DISABLE_WARNING'		=> 'Opozorilo: Skrito besedilo in priponke lahko postanejo vidni.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Ko je Advanced [BBCode] Box onemogočen, lahko phpBB prikaže priponke znotraj [hidden] kot običajne priponke prispevkov. Če lahko gostje odgovarjajo, lahko besedilo znotraj [hidden] vidijo pri citiranju prispevka ali v pregledu teme pod obrazcem za odgovor. Pred posodobitvijo najprej onemogočite forum v Skrbniški nadzorni plošči pod Splošno → Nastavitve foruma. Preden znova odprete forum, znova omogočite Advanced [BBCode] Box. Skrbniki in moderatorji lahko še vedno dostopajo do onemogočenega foruma.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Če odstranjujete Advanced [BBCode] Box, preglejte zadevne prispevke in pred ponovnim odprtjem foruma odstranite občutljivo besedilo ali priponke ali omejite dostop do zadevnih prispevkov. Brisanje ali spreminjanje definicije BBCode [hidden] lahko razkrije tudi besedilo v obstoječih prispevkih.',
]);
