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
	'ABBC3_DISABLE_WARNING'		=> 'Aviso: o texto e os anexos ocultos podem ficar visíveis.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Enquanto a extensão Advanced [BBCode] Box estiver desativada, o phpBB pode apresentar os anexos dentro de [hidden] como anexos normais das mensagens. Se os visitantes puderem responder, poderão ver o texto dentro de [hidden] ao citar uma mensagem ou na revisão do tópico abaixo do formulário de resposta. Para atualizar, desative primeiro o fórum em Geral → Configuração do fórum no Painel de Controlo da Administração. Reative Advanced [BBCode] Box antes de reabrir o fórum. Os administradores e moderadores continuam a poder aceder a um fórum desativado.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Se estiver a remover Advanced [BBCode] Box, reveja as mensagens afetadas e elimine o texto ou os anexos confidenciais, ou restrinja o acesso às mensagens afetadas, antes de reabrir o fórum. Eliminar ou alterar a definição do BBCode [hidden] também pode revelar texto em mensagens existentes.',
]);
