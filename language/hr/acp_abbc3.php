<?php
/**
*
* Advanced BBCode Box [Croatian]
* Croatian translation by Ančica Sečan (http://ancica.sunceko.net)
*
* @copyright (c) 2013 Matt Friedman
* @license GNU General Public License, version 2 (GPL-2.0)
*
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
	'ABBC3_BBCODE_GROUP'		=> 'Upravljanje grupama koje mogu koristiti ovaj BBKod',
	'ABBC3_BBCODE_GROUP_INFO'	=> 'Ukoliko niti jedna grupa nije odabrana, svi/e korisnici/e mogu koristiti ovaj BBKod.',
	'ABBC3_SETTINGS_EXPLAIN'	=> 'Ovdje možete konfigurirati postavke za Advanced [BBCode] Box.',
	'ABBC3_GOOGLE_FONTS_INFO'	=> 'Dodajte <strong><a href="https://fonts.google.com" target="_blank" rel="noopener noreferrer">Google Fontove</a></strong> <samp class="error">[font]</samp> BBCodu. Koristite točan pravopis i osjetljivost na velika i mala slova. Stavite svaki naziv fonta u zaseban redak.',
	'ABBC3_GOOGLE_FONTS_NOTE'	=> '"Dopusti korištenje mreža za isporuku sadržaja trećih strana" mora biti omogućeno pod "Učitaj postavke" za korištenje ove značajke.',
	'ABBC3_FONT_SEARCH'			=> 'Pretraži Google Fonts',
	'ABBC3_FONT_SEARCH_LOADING'	=> 'Učitavanje naziva fontova…',
	'ABBC3_FONT_SEARCH_EMPTY'	=> 'Nema odgovarajućih fontova.',
	'ABBC3_FONT_SEARCH_UNAVAILABLE'	=> 'Katalog fontova nije dostupan. Unesite nazive ručno.',
	'ABBC3_FONT_CHECK_FAILED'	=> 'Nije moguće provjeriti Google font "%s". Provjerite vezu s poslužiteljem i pokušajte ponovno.',
	'ABBC3_INVALID_FONT'		=> 'Nevažeći naziv fonta za “%s”',
	'ABBC3_SAVE_FONTS'			=> 'Spremi fontove',
	'ABBC3_FONTS_CHECKING'		=> 'Provjera i spremanje fontova…',
	'ABBC3_FONTS_SAVED'			=> 'Fontovi su spremljeni.',
	'ABBC3_PIPES'				=> 'Omogući dodatak Pipe Table',
	'ABBC3_PIPES_EXPLAIN'		=> 'Pipe Table PlugIn omogućuje korisnicima stvaranje tablica u svojim postovima i privatnim porukama pomoću sintakse markdown.',
	'ABBC3_BBCODE_BAR'			=> 'Omogući traku ikona BBCode',
	'ABBC3_BBCODE_BAR_EXPLAIN'	=> 'Ova opcija prikazuje alatnu traku za BBCode s ikonama. Isključite je za prikaz zadanih BBCode gumba u phpBB-u.',
	'ABBC3_QR_BBCODES'			=> 'Omogućite BBCodove u brzom odgovoru',
	'ABBC3_QR_BBCODES_EXPLAIN'	=> 'Ovo će dodati gumbe BBCode brzom odgovoru.',
	'ABBC3_ICONS_TYPE'			=> 'Željeni format ikona',
	'ABBC3_ICONS_TYPE_EXPLAIN'	=> 'Ugrađene ikone koriste željeni format kada je dostupan. Dodatne SVG ili PNG ikone možete prenijeti u direktorij <samp class="error">/images/abbc3/icons/</samp> na svojem forumu.',
	'ABBC3_LEGEND_ICON_BAR'		=> 'Traka ikona BBKod',
	'ABBC3_LEGEND_ADD_ONS'		=> 'Dodaci',
	'ABBC3_TOOLBAR_COMPOSER'	=> 'Uređivač alatne trake',
	'ABBC3_TOOLBAR_COMPOSER_EXPLAIN' => 'Povucite gumbe između skupina „Glavni“, „Više“ i „Skriveni“. Odaberite gumb za prilagodbu. Ikona Font Awesome ima prednost pred slikom. Bez slike prikazuje se naziv BBCodea.',
	'ABBC3_TOOLBAR_DIVIDER'		=> 'Razdjelnik',
	'ABBC3_ADD_DIVIDER'			=> 'Dodaj razdjelnik',
	'ABBC3_REMOVE_DIVIDER'		=> 'Ukloni razdjelnik',
	'ABBC3_TOOLBAR_PRIMARY'		=> 'Glavni',
	'ABBC3_TOOLBAR_MORE'		=> 'Više',
	'ABBC3_TOOLBAR_HIDDEN'		=> 'Skriveni',
	'ABBC3_FONT_ICON'			=> 'Ikona Font Awesome',
	'ABBC3_IMAGE_ICON'			=> 'Slikovna ikona',
	'ABBC3_ICON_NONE'			=> 'Bez ikone (prikaži tekst)',
	'ABBC3_BUNDLED_ICONS'		=> 'Ugrađene ikone',
	'ABBC3_CUSTOM_ICON_FILES'	=> 'Prilagođene datoteke',
	'ABBC3_ICON_UNAVAILABLE'	=> '%s (nedostupna)',
	'ABBC3_PLACEMENT'			=> 'Položaj',
	'ABBC3_TOOLBAR_DISABLED'	=> 'Traka s BBCode ikonama je isključena. I dalje možete urediti raspored, koji će se primijeniti kad ponovno uključite traku.',
	'ABBC3_LIVE_PREVIEW'		=> 'Pregled uživo',
	'ABBC3_AUTOSAVE_SAVING'		=> 'Spremanje…',
	'ABBC3_AUTOSAVE_SAVED'		=> 'Spremljeno',
	'ABBC3_AUTOSAVE_ERROR'		=> 'Promjene nije bilo moguće spremiti.',
	'ABBC3_TOOLBAR_RELOAD'		=> 'Popis gumba na alatnoj traci više ne odgovara popisu prikazanom na ovoj stranici. Ponovno učitajte stranicu prije daljnjeg uređivanja alatne trake.',
	'ABBC3_AUTOSAVE_RETRY'		=> 'Pokušaj ponovno',
	'ABBC3_JAVASCRIPT_REQUIRED' => 'Za promjenu postavki proširenja Advanced [BBCode] Box potreban je JavaScript.',
	'ABBC3_DRAG_BUTTON'			=> 'Povuci %s',
	'ABBC3_AUTO_VIDEO'			=> 'Omogući Auto Video PlugIn',
	'ABBC3_AUTO_VIDEO_EXPLAIN'	=> 'Ovaj dodatak pretvara URL-ove video datoteka običnog teksta u videozapise koji se mogu reproducirati. Pretvaraju se samo URL-ovi koji počinju s <samp class="error">http://</samp> ili <samp class="error">https://</samp> i završavaju s <samp class="error">.mp4</samp>, <samp class="error">.ogg</samp> ili <samp class="error">.webm</samp>.',
	'ABBC3_BBVIDEO_EXPLAIN'		=> 'Instalirajte izborno proširenje phpBB Media Embed za pristup postavkama i mogućnostima upravljanja za ugrađeni bogati medijski sadržaj.',
	'ABBC3_MEDIA_EMBED_STATUS'	=> 'BBVideo i Media Embed',
	'ABBC3_MEDIA_EMBED_NOT_INSTALLED'	=> 'phpBB Media Embed proširenje nije instalirano. %s.',
	'ABBC3_MEDIA_EMBED_INSTALLED'		=> 'phpBB Media Embed proširenje je instalirano. Postavke su dostupne pod karticom Objavljivanje.',
	'PNG' => 'PNG',
	'SVG' => 'SVG',
));
