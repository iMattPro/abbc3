<?php
/**
*
* Advanced BBCode Box [Finnish]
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
	'ABBC3_BBCODE_GROUP'		=> 'Hallitse ryhmiä jotka voivat käyttää tätä BBCodea',
	'ABBC3_BBCODE_GROUP_INFO'	=> 'Jos ryhmiä ei valittu, kaikki voivat käyttää tätä BBCodea.',
	'ABBC3_SETTINGS_EXPLAIN'	=> 'Täällä voit määrittää Advanced [BBCode] Boxin asetukset.',
	'ABBC3_GOOGLE_FONTS_INFO'	=> 'Lisää <strong><a href="https://fonts.google.com" target="_blank" rel="noopener noreferrer">Google Fonts</a></strong> <samp class="error">[font]</samp> BBCodeen. Käytä tarkkaa oikeinkirjoitusta ja kirjainerottelua. Aseta kunkin fontin nimi omalle riville.',
	'ABBC3_GOOGLE_FONTS_NOTE'	=> '"Salli kolmansien osapuolien sisällönjakeluverkkojen käyttö" on otettava käyttöön "Lataa asetukset" -kohdassa, jotta voit käyttää tätä ominaisuutta.',
	'ABBC3_FONT_SEARCH'			=> 'Hae Google Fonts -fontteja',
	'ABBC3_FONT_SEARCH_LOADING'	=> 'Ladataan fonttien nimiä…',
	'ABBC3_FONT_SEARCH_EMPTY'	=> 'Vastaavia fontteja ei löytynyt.',
	'ABBC3_FONT_SEARCH_UNAVAILABLE'	=> 'Fonttiluettelo ei ole käytettävissä. Kirjoita nimet käsin.',
	'ABBC3_FONT_CHECK_FAILED'	=> 'Google-kirjasinta "%s" ei voitu vahvistaa. Tarkista palvelinyhteys ja yritä uudelleen.',
	'ABBC3_INVALID_FONT'		=> 'Virheellinen fontin nimi "%s"',
	'ABBC3_SAVE_FONTS'			=> 'Tallenna fontit',
	'ABBC3_FONTS_CHECKING'		=> 'Tarkistetaan ja tallennetaan fontteja…',
	'ABBC3_FONTS_SAVED'			=> 'Fontit tallennettu.',
	'ABBC3_PIPES'				=> 'Ota Pipe Table PlugIn käyttöön',
	'ABBC3_PIPES_EXPLAIN'		=> 'Pipe Table PlugInin avulla käyttäjät voivat luoda taulukoita viesteihinsä ja yksityisviesteihinsä käyttämällä markdown-syntaksia.',
	'ABBC3_BBCODE_BAR'			=> 'Ota BBCode-kuvakepalkki käyttöön',
	'ABBC3_BBCODE_BAR_EXPLAIN'	=> 'Tämä asetus näyttää kuvakkeita käyttävän BBCode-työkalupalkin. Poista asetus käytöstä, jos haluat näyttää phpBB:n oletusarvoiset BBCode-painikkeet.',
	'ABBC3_QR_BBCODES'			=> 'Ota BBCodes käyttöön Pikavastauksessa',
	'ABBC3_QR_BBCODES_EXPLAIN'	=> 'Tämä lisää BBCode-painikkeet pikavastaukseen.',
	'ABBC3_ICONS_TYPE'			=> 'Ensisijainen kuvakemuoto',
	'ABBC3_ICONS_TYPE_EXPLAIN'	=> 'Mukana toimitetut kuvakkeet käyttävät ensisijaista muotoa, kun se on saatavilla. Voit ladata lisää SVG- tai PNG-kuvakkeita keskustelualueesi <samp class="error">/images/abbc3/icons/</samp>-hakemistoon.',
	'ABBC3_LEGEND_ICON_BAR'		=> 'BBCode-kuvakepalkki',
	'ABBC3_LEGEND_ADD_ONS'		=> 'Lisäosat',
	'ABBC3_TOOLBAR_COMPOSER'	=> 'Työkalupalkin muokkain',
	'ABBC3_TOOLBAR_COMPOSER_EXPLAIN' => 'Vedä painikkeita Pääpainikkeet-, Lisää- ja Piilotetut-ryhmien välillä. Valitse painike, jota haluat muokata. Font Awesome -kuvake korvaa kuvan. Näytä BBCode-nimi jättämällä kuva valitsematta.',
	'ABBC3_TOOLBAR_DIVIDER'		=> 'Erotin',
	'ABBC3_ADD_DIVIDER'			=> 'Lisää erotin',
	'ABBC3_REMOVE_DIVIDER'		=> 'Poista erotin',
	'ABBC3_TOOLBAR_PRIMARY'		=> 'Pääpainikkeet',
	'ABBC3_TOOLBAR_MORE'		=> 'Lisää',
	'ABBC3_TOOLBAR_HIDDEN'		=> 'Piilotetut',
	'ABBC3_FONT_ICON'			=> 'Font Awesome -kuvake',
	'ABBC3_IMAGE_ICON'			=> 'Kuvakkeen kuva',
	'ABBC3_ICON_NONE'			=> 'Ei kuvaketta (käytä tekstiä)',
	'ABBC3_BUNDLED_ICONS'		=> 'Mukana toimitetut kuvakkeet',
	'ABBC3_CUSTOM_ICON_FILES'	=> 'Omat tiedostot',
	'ABBC3_ICON_UNAVAILABLE'	=> '%s (ei saatavilla)',
	'ABBC3_PLACEMENT'			=> 'Sijainti',
	'ABBC3_TOOLBAR_DISABLED'	=> 'BBCode-kuvakepalkki on poistettu käytöstä. Voit silti muokata asettelua, joka otetaan käyttöön, kun palkki otetaan uudelleen käyttöön.',
	'ABBC3_LIVE_PREVIEW'		=> 'Reaaliaikainen esikatselu',
	'ABBC3_AUTOSAVE_SAVING'		=> 'Tallennetaan…',
	'ABBC3_AUTOSAVE_SAVED'		=> 'Tallennettu',
	'ABBC3_AUTOSAVE_ERROR'		=> 'Muutoksia ei voitu tallentaa.',
	'ABBC3_TOOLBAR_RELOAD'		=> 'Työkalupalkin painikeluettelo ei enää vastaa tällä sivulla näkyvää luetteloa. Lataa sivu uudelleen ennen työkalupalkin muokkaamista.',
	'ABBC3_AUTOSAVE_RETRY'		=> 'Yritä uudelleen',
	'ABBC3_JAVASCRIPT_REQUIRED' => 'Advanced [BBCode] Boxin asetusten muuttaminen vaatii JavaScriptin.',
	'ABBC3_DRAG_BUTTON'			=> 'Vedä kohdetta %s',
	'ABBC3_AUTO_VIDEO'			=> 'Ota Auto Video PlugIn käyttöön',
	'ABBC3_AUTO_VIDEO_EXPLAIN'	=> 'Tämä laajennus muuntaa pelkkätekstivideotiedostojen URL-osoitteet toistettaviksi videoiksi. Vain URL-osoitteet, jotka alkavat <samp class="error">http://</samp> tai <samp class="error">https://</samp> ja päättyvät <samp class="error">.mp4</samp>, <samp class="error">.ogg</samp> tai <samp class="error">.webm</samp>.',
	'ABBC3_BBVIDEO_EXPLAIN'		=> 'Asenna valinnainen phpBB Media Embed -laajennus, jotta voit käyttää upotetun multimediasisällön asetuksia ja hallintavaihtoehtoja.',
	'ABBC3_MEDIA_EMBED_STATUS'	=> 'BBVideo ja Media Embed',
	'ABBC3_MEDIA_EMBED_NOT_INSTALLED'	=> 'phpBB Media Embed -laajennusta ei ole asennettu. %s.',
	'ABBC3_MEDIA_EMBED_INSTALLED'		=> 'phpBB Media Embed -laajennus on asennettu. Asetukset ovat käytettävissä Lähetys-välilehdellä.',
	'PNG' => 'PNG',
	'SVG' => 'SVG',
));
