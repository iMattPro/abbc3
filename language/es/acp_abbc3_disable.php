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
	'ABBC3_DISABLE_WARNING'		=> 'Advertencia: El texto y los archivos adjuntos ocultos pueden quedar visibles.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Mientras Advanced [BBCode] Box esté desactivada, phpBB puede mostrar los adjuntos dentro de [hidden] como adjuntos normales de los mensajes. Si los invitados pueden responder, pueden ver el texto dentro de [hidden] al citar un mensaje o al consultar la revisión del tema debajo del formulario de respuesta. Para actualizar, desactive primero el foro desde General → Configuración del sitio en el Panel de Administración. Vuelva a activar Advanced [BBCode] Box antes de reabrir el foro. Los administradores y moderadores pueden seguir accediendo a un foro desactivado.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Si va a eliminar Advanced [BBCode] Box, revise los mensajes afectados y elimine el texto o los adjuntos confidenciales, o restrinja el acceso a los mensajes afectados, antes de reabrir el foro. Eliminar o cambiar la definición del BBCode [hidden] también puede dejar visible texto de mensajes existentes.',
]);
