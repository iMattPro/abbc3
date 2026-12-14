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
	'ABBC3_DISABLE_WARNING'		=> 'Attenzione: il testo e gli allegati nascosti potrebbero diventare visibili.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Quando Advanced [BBCode] Box è disattivata, phpBB può mostrare gli allegati all’interno di [hidden] come normali allegati dei messaggi. Se gli ospiti possono rispondere, potrebbero vedere il testo racchiuso in [hidden] quando citano un messaggio o consultano il riepilogo dell’argomento sotto il modulo di risposta. Per un aggiornamento, disattiva prima il forum da Generale → Impostazioni della board nel Pannello di Controllo Amministratore. Riattiva Advanced [BBCode] Box prima di riaprire il forum. Gli amministratori e i moderatori possono comunque accedere a un forum disattivato.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Se stai rimuovendo Advanced [BBCode] Box, controlla i messaggi interessati e rimuovi il testo o gli allegati riservati, oppure limita l’accesso ai messaggi interessati, prima di riaprire il forum. Eliminare o modificare la definizione del BBCode [hidden] può anche rendere visibile il testo nei messaggi esistenti.',
]);
