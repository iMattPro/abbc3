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
	'ABBC3_DISABLE_WARNING'		=> 'Varoitus: Piilotettu teksti ja piilotetut liitteet saattavat tulla näkyviin.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Kun Advanced [BBCode] Box on poistettu käytöstä, phpBB saattaa näyttää [hidden]-tunnisteen sisällä olevat liitteet tavallisina viestin liitteinä. Jos vieraat voivat vastata, he saattavat nähdä [hidden]-tunnisteen sisällä olevan tekstin lainatessaan viestiä tai tarkastellessaan aiheen yhteenvetoa vastauslomakkeen alla. Poista keskustelualue käytöstä ennen päivitystä ylläpidon hallintapaneelin kohdassa Yleiset → Keskustelualueen asetukset. Ota Advanced [BBCode] Box takaisin käyttöön ennen keskustelualueen avaamista. Ylläpitäjät ja valvojat pääsevät edelleen käytöstä poistetulle keskustelualueelle.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Jos poistat Advanced [BBCode] Box -laajennuksen, tarkista kyseiset viestit ja poista arkaluonteinen teksti tai liitteet tai rajoita pääsyä kyseisiin viesteihin ennen keskustelualueen avaamista. BBCode-tunnisteen [hidden] määritelmän poistaminen tai muuttaminen voi paljastaa myös aiempien viestien tekstiä.',
]);
