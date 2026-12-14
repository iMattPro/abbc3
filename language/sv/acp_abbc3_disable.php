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
	'ABBC3_DISABLE_WARNING'		=> 'Varning: Dold text och dolda bilagor kan bli synliga.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'När Advanced [BBCode] Box är inaktiverat kan phpBB visa bilagor inuti [hidden] som vanliga bilagor till inlägg. Om gäster får svara kan de se text innanför [hidden] när de citerar ett inlägg eller i trådöversikten under svarsformuläret. Inför en uppdatering ska du först inaktivera forumet under Allmänt → Foruminställningar i administratörspanelen. Aktivera Advanced [BBCode] Box igen innan du öppnar forumet. Administratörer och moderatorer har fortfarande tillgång till ett inaktiverat forum.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Om du tar bort Advanced [BBCode] Box bör du granska berörda inlägg och ta bort känslig text eller bilagor eller begränsa åtkomsten till berörda inlägg innan du öppnar forumet igen. Om du tar bort eller ändrar BBCode-definitionen för [hidden] kan även text i befintliga inlägg bli synlig.',
]);
