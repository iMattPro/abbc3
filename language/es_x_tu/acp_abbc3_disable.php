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
	'ABBC3_DISABLE_WARNING'		=> 'Advertencia: Los archivos adjuntos ocultos pueden quedar visibles.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Mientras Advanced [BBCode] Box esté desactivada, phpBB puede mostrar los adjuntos dentro de [hidden] como adjuntos normales de los mensajes. Para actualizar, desactiva primero el foro en General → Configuración del sitio del Panel de Administración. Vuelve a activar Advanced [BBCode] Box antes de reabrir el foro. Los administradores y moderadores pueden seguir entrando en un foro desactivado.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Si vas a quitar Advanced [BBCode] Box, revisa los mensajes afectados y quita los adjuntos confidenciales o limita el acceso a ellos antes de reabrir el foro. Borrar o cambiar la definición del BBCode [hidden] también puede mostrar texto de mensajes ya publicados.',
]);
