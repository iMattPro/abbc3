<?php
/**
*
* Advanced BBCode Box [German]
* Translated by wintstar - http://www.wintstar.de and Scanialady (https://ladyscommunity.de)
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
	'ABBC3_BBCODE_GROUP'		=> 'Gruppen verwalten, die diesen BBCode verwenden können.',
	'ABBC3_BBCODE_GROUP_INFO'	=> 'Wenn keine Gruppen ausgewählt sind, können alle Benutzer diesen BBCode verwenden.',
	'ABBC3_SETTINGS_EXPLAIN'	=> 'Hier kannst du die Einstellungen für die Advanced [BBCode] Box verändern.',
	'ABBC3_GOOGLE_FONTS_INFO'	=> 'Füge <strong><a href="https://fonts.google.com" target="_blank" rel="noopener noreferrer">Google Fonts</a></strong> zum <samp class="error">[font]</samp> BBCode hinzu. Achte auf genaue Schreibweise und Groß-/Kleinschreibung. Setze jeden Schriftartnamen in eine eigene Zeile.',
	'ABBC3_GOOGLE_FONTS_NOTE'	=> '„Nutzung von Drittanbieter-Servern zulassen“ muss aktiviert sein unter den “Serverlast”-Einstellungen, um diese Funktion zu nutzen.',
	'ABBC3_FONT_SEARCH'			=> 'Google Fonts durchsuchen',
	'ABBC3_FONT_SEARCH_LOADING'	=> 'Schriftnamen werden geladen…',
	'ABBC3_FONT_SEARCH_EMPTY'	=> 'Keine passenden Schriftarten.',
	'ABBC3_FONT_SEARCH_UNAVAILABLE'	=> 'Der Schriftkatalog ist nicht verfügbar. Gib die Namen manuell ein.',
	'ABBC3_FONT_CHECK_FAILED'	=> 'Die Google-Schriftart „%s“ konnte nicht überprüft werden. Überprüfen Sie die Serververbindung und versuchen Sie es erneut.',
	'ABBC3_INVALID_FONT'		=> 'Ungültiger Schriftname „%s“',
	'ABBC3_SAVE_FONTS'			=> 'Schriftarten speichern',
	'ABBC3_FONTS_CHECKING'		=> 'Schriftarten werden geprüft und gespeichert…',
	'ABBC3_FONTS_SAVED'			=> 'Schriftarten gespeichert.',
	'ABBC3_PIPES'				=> 'Aktiviere das „Pipe Table“-Plug-in.',
	'ABBC3_PIPES_EXPLAIN'		=> 'Mit dem „Pipe Table“-Plug-in können Benutzer Tabellen in ihren Beiträgen und Privaten Nachrichten mit Hilfe der Markdown-Syntax erstellen.',
	'ABBC3_BBCODE_BAR'			=> 'Aktiviere die BBCode-Menüleiste',
	'ABBC3_BBCODE_BAR_EXPLAIN'	=> 'Damit wird eine symbolbasierte BBCode-Leiste angezeigt. Deaktiviere diese Option, um die standardmäßigen BBCode-Schaltflächen von phpBB anzuzeigen.',
	'ABBC3_QR_BBCODES'			=> 'Aktiviere BBCodes bei der Schnellantwort',
	'ABBC3_QR_BBCODES_EXPLAIN'	=> 'Falls aktiviert, wird bei der Schnellantwort die BBCode-Menüleiste angezeigt.',
	'ABBC3_ICONS_TYPE'			=> 'Bevorzugtes Symbolformat',
	'ABBC3_ICONS_TYPE_EXPLAIN'	=> 'Mitgelieferte Symbole verwenden das bevorzugte Format, sofern es verfügbar ist. Zusätzliche SVG- oder PNG-Symbole kannst du in das Verzeichnis <samp class="error">/images/abbc3/icons/</samp> deines Forums hochladen.',
	'ABBC3_LEGEND_ICON_BAR'		=> 'BBCode-Menüleiste',
	'ABBC3_LEGEND_ADD_ONS'		=> 'Add-Ons',
	'ABBC3_TOOLBAR_COMPOSER'	=> 'Editor für die BBCode-Leiste',
	'ABBC3_TOOLBAR_COMPOSER_EXPLAIN' => 'Ziehe Schaltflächen zwischen „Hauptleiste“, „Mehr“ und „Ausgeblendet“. Wähle eine Schaltfläche zum Anpassen aus. Ein Font-Awesome-Symbol hat Vorrang vor dem Bild. Wähle kein Bild, um den BBCode-Namen anzuzeigen.',
	'ABBC3_TOOLBAR_DIVIDER'		=> 'Trennlinie',
	'ABBC3_ADD_DIVIDER'			=> 'Trennlinie hinzufügen',
	'ABBC3_REMOVE_DIVIDER'		=> 'Trennlinie entfernen',
	'ABBC3_TOOLBAR_PRIMARY'		=> 'Hauptleiste',
	'ABBC3_TOOLBAR_MORE'		=> 'Mehr',
	'ABBC3_TOOLBAR_HIDDEN'		=> 'Ausgeblendet',
	'ABBC3_FONT_ICON'			=> 'Font-Awesome-Symbol',
	'ABBC3_IMAGE_ICON'			=> 'Bildsymbol',
	'ABBC3_ICON_NONE'			=> 'Kein Symbol (Text verwenden)',
	'ABBC3_BUNDLED_ICONS'		=> 'Mitgelieferte Symbole',
	'ABBC3_CUSTOM_ICON_FILES'	=> 'Eigene Dateien',
	'ABBC3_ICON_UNAVAILABLE'	=> '%s (nicht verfügbar)',
	'ABBC3_PLACEMENT'			=> 'Position',
	'ABBC3_TOOLBAR_DISABLED'	=> 'Die BBCode-Symbolleiste ist deaktiviert. Du kannst die Anordnung weiter bearbeiten. Sie wird beim erneuten Aktivieren übernommen.',
	'ABBC3_LIVE_PREVIEW'		=> 'Live-Vorschau',
	'ABBC3_AUTOSAVE_SAVING'		=> 'Wird gespeichert…',
	'ABBC3_AUTOSAVE_SAVED'		=> 'Gespeichert',
	'ABBC3_AUTOSAVE_ERROR'		=> 'Die Änderungen konnten nicht gespeichert werden.',
	'ABBC3_TOOLBAR_RELOAD'		=> 'Die Schaltflächen der BBCode-Leiste stimmen nicht mehr mit dieser Seite überein. Lade die Seite neu, bevor du die BBCode-Leiste erneut bearbeitest.',
	'ABBC3_AUTOSAVE_RETRY'		=> 'Erneut versuchen',
	'ABBC3_JAVASCRIPT_REQUIRED' => 'Zum Ändern der Einstellungen von Advanced [BBCode] Box ist JavaScript erforderlich.',
	'ABBC3_DRAG_BUTTON'			=> '%s ziehen',
	'ABBC3_AUTO_VIDEO'			=> 'Aktiviere Auto Video PlugIn',
	'ABBC3_AUTO_VIDEO_EXPLAIN'	=> 'Dieses PlugIn konvertiert plain-text Videodatei-URLs in abspielbare Videos. Nur URLs, welche mit <samp class="error">http://</samp> or <samp class="error">https://</samp> beginnen, und mit <samp class="error">.mp4</samp>, <samp class="error">.ogg</samp> oder <samp class="error">.webm</samp> enden, werden konvertiert.',
	'ABBC3_BBVIDEO_EXPLAIN'		=> 'Installiere die optionale Erweiterung „phpBB Media Embed“, um auf Einstellungen und Verwaltungsoptionen für eingebettete Rich Media-Inhalte zuzugreifen.',
	'ABBC3_MEDIA_EMBED_STATUS'	=> 'BBVideo und Media Embed',
	'ABBC3_MEDIA_EMBED_NOT_INSTALLED'	=> 'phpBB Media Embed-Erweiterung ist nicht installiert. %s.',
	'ABBC3_MEDIA_EMBED_INSTALLED'		=> 'phpBB Media Embed-Erweiterung ist installiert. Auf die Einstellungen kann über den Tab „Beiträge“ zugegriffen werden.',
	'PNG' => 'PNG',
	'SVG' => 'SVG',
));
