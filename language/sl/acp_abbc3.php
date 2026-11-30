<?php
/**
*
* Advanced BBCode Box [English]
*
* @copyright (c) 2013 Matt Friedman
* @license GNU General Public License, version 2 (GPL-2.0)
* Slovenian Translation - Marko K.(max, max-ima,...)
*/

/**
* DO NOT CHANGE
*/
if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, array(
	'ABBC3_BBCODE_GROUP'		=> 'Upravljajte skupine, ki lahko uporabljajo to BBKodo',
	'ABBC3_BBCODE_GROUP_INFO'	=> 'Če ni izbrana nobena skupina, lahko vsi uporabniki uporabljajo to BBKodo.',
	'ABBC3_SETTINGS_EXPLAIN'	=> 'Tukaj lahko konfigurirate nastavitve za napredno polje BBKode.',
	'ABBC3_GOOGLE_FONTS_INFO'	=> 'Dodajte <a href="https://fonts.google.com" target="_blank" rel="noopener noreferrer">Googlove pisave</a> v <samp>font</samp> BBKode. Uporabite natančno črkovanje in razlikovanje med velikimi in malimi črkami. Vsako ime pisave postavite v ločeno vrstico. Primer: <samp>Droid Sans</samp>',
	'ABBC3_GOOGLE_FONTS_NOTE'	=> 'Upoštevajte, da mora biti za uporabo te funkcije v razdelku Nastavitve nalaganja omogočeno Dovoli uporabo tretjeosebnih omrežij.',
	'ABBC3_FONT_SEARCH'			=> 'Išči v Google Fonts',
	'ABBC3_FONT_SEARCH_LOADING'	=> 'Nalaganje imen pisav…',
	'ABBC3_FONT_SEARCH_EMPTY'	=> 'Ni ustreznih pisav.',
	'ABBC3_FONT_SEARCH_UNAVAILABLE'	=> 'Katalog pisav ni na voljo. Imena vnesite ročno.',
	'ABBC3_FONT_CHECK_FAILED'	=> 'Ni bilo mogoče preveriti Googlove pisave »%s«. Preverite povezavo s strežnikom in poskusite znova.',
	'ABBC3_INVALID_FONT'		=> 'Neveljavno ime pisave za »%s«',
	'ABBC3_SAVE_FONTS'			=> 'Shrani pisave',
	'ABBC3_FONTS_CHECKING'		=> 'Preverjanje in shranjevanje pisav…',
	'ABBC3_FONTS_SAVED'			=> 'Pisave so shranjene.',
	'ABBC3_PIPES'				=> 'Omogočite vtičnik Pipe Table',
	'ABBC3_PIPES_EXPLAIN'		=> 'Pipes Table vtičnik uporabnikom omogoča ustvarjanje tabel v svojih objavah in zasebnih sporočilih z uporabo sintakse markdown.',
	'ABBC3_BBCODE_BAR'			=> 'Omogoči vrstico z ikonami BBKode',
	'ABBC3_BBCODE_BAR_EXPLAIN'	=> 'Ta možnost prikaže orodno vrstico BBCode z ikonami. Onemogočite jo za prikaz privzetih gumbov BBCode v phpBB.',
	'ABBC3_QR_BBCODES'			=> 'Omogočite BBKode v hitrem odgovoru',
	'ABBC3_QR_BBCODES_EXPLAIN'	=> 'To bo dodalo gumbe BBKode v hitri odgovor.',
	'ABBC3_ICONS_TYPE'			=> 'Prednostna oblika ikon',
	'ABBC3_ICONS_TYPE_EXPLAIN'	=> 'Vgrajene ikone uporabljajo prednostno obliko, ko je na voljo. Dodatne ikone v obliki SVG ali PNG lahko naložite v imenik <samp class="error">/images/abbc3/icons/</samp> svojega foruma.',
	'ABBC3_LEGEND_ICON_BAR'		=> 'Vrstica z ikonami BBKode',
	'ABBC3_LEGEND_ADD_ONS'		=> 'Dodatki',
	'ABBC3_TOOLBAR_COMPOSER'	=> 'Urejevalnik orodne vrstice',
	'ABBC3_TOOLBAR_COMPOSER_EXPLAIN' => 'Povlecite gumbe med skupinami Glavni, Več in Skriti. Izberite gumb, da ga prilagodite. Ikona Font Awesome ima prednost pred sliko. Brez slike je prikazano ime BBCode.',
	'ABBC3_TOOLBAR_DIVIDER'		=> 'Ločilo',
	'ABBC3_ADD_DIVIDER'			=> 'Dodaj ločilo',
	'ABBC3_REMOVE_DIVIDER'		=> 'Odstrani ločilo',
	'ABBC3_TOOLBAR_PRIMARY'		=> 'Glavni',
	'ABBC3_TOOLBAR_MORE'		=> 'Več',
	'ABBC3_TOOLBAR_HIDDEN'		=> 'Skriti',
	'ABBC3_FONT_ICON'			=> 'Ikona Font Awesome',
	'ABBC3_IMAGE_ICON'			=> 'Slikovna ikona',
	'ABBC3_ICON_NONE'			=> 'Brez ikone (uporabi besedilo)',
	'ABBC3_BUNDLED_ICONS'		=> 'Vgrajene ikone',
	'ABBC3_CUSTOM_ICON_FILES'	=> 'Datoteke po meri',
	'ABBC3_ICON_UNAVAILABLE'	=> '%s (ni na voljo)',
	'ABBC3_PLACEMENT'			=> 'Položaj',
	'ABBC3_TOOLBAR_DISABLED'	=> 'Vrstica z ikonami BBCode je onemogočena. Postavitev lahko še vedno urejate in bo uporabljena, ko vrstico znova omogočite.',
	'ABBC3_LIVE_PREVIEW'		=> 'Predogled v živo',
	'ABBC3_AUTOSAVE_SAVING'		=> 'Shranjevanje…',
	'ABBC3_AUTOSAVE_SAVED'		=> 'Shranjeno',
	'ABBC3_AUTOSAVE_ERROR'		=> 'Sprememb ni bilo mogoče shraniti.',
	'ABBC3_TOOLBAR_RELOAD'		=> 'Seznam gumbov orodne vrstice se ne ujema več s seznamom na tej strani. Pred nadaljnjim urejanjem orodne vrstice znova naložite stran.',
	'ABBC3_AUTOSAVE_RETRY'		=> 'Poskusi znova',
	'ABBC3_JAVASCRIPT_REQUIRED' => 'Za spreminjanje nastavitev Advanced [BBCode] Box je potreben JavaScript.',
	'ABBC3_DRAG_BUTTON'			=> 'Povleci %s',
	'ABBC3_AUTO_VIDEO'			=> 'Omogoči samodejni video vtičnik',
	'ABBC3_AUTO_VIDEO_EXPLAIN'	=> 'Ta vtičnik pretvori URL-je video datotek z navadnim besedilom v videoposnetke, ki jih je mogoče predvajati. Pretvorjeni so samo URL-ji, ki se začnejo z <samp class="error">http://</samp> ali <samp class="error">https://</samp> in končajo z <samp class="error">.mp4</samp>, <samp class="error">.ogg</samp> ali <samp class="error">.webm</samp>.',
	'ABBC3_BBVIDEO_EXPLAIN'		=> 'Namestite izbirno razširitev phpBB Media Embed za dostop do nastavitev in možnosti upravljanja za vdelano bogato predstavnostno vsebino.',
	'ABBC3_MEDIA_EMBED_STATUS'	=> 'BBVideo in Media Embed',
	'ABBC3_MEDIA_EMBED_NOT_INSTALLED'	=> 'Razširitev phpBB Media Embed ni nameščena. %s.',
	'ABBC3_MEDIA_EMBED_INSTALLED'		=> 'Razširitev phpBB Media Embed je nameščena. Nastavitve so dostopne pod zavihkom Objavljanje.',
	'PNG' => 'PNG',
	'SVG' => 'SVG',
));
