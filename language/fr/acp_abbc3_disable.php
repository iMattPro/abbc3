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
	'ABBC3_DISABLE_WARNING'		=> 'Attention : le texte et les pièces jointes masqués peuvent devenir visibles.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Lorsque Advanced [BBCode] Box est désactivée, phpBB peut afficher les pièces jointes placées dans [hidden] comme des pièces jointes ordinaires. Si les invités peuvent répondre, ils peuvent voir le texte placé dans [hidden] en citant un message ou en consultant la revue du sujet sous le formulaire de réponse. Pour une mise à jour, désactivez d’abord le forum dans Général → Paramètres du forum du panneau d’administration. Réactivez Advanced [BBCode] Box avant de rouvrir le forum. Les administrateurs et modérateurs peuvent toujours accéder à un forum désactivé.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Si vous supprimez Advanced [BBCode] Box, vérifiez les messages concernés et supprimez le texte ou les pièces jointes sensibles, ou limitez l’accès aux messages concernés, avant de rouvrir le forum. Supprimer ou modifier la définition du BBCode [hidden] peut aussi rendre visible du texte dans les messages existants.',
]);
