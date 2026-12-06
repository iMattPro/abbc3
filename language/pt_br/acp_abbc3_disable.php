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
	'ABBC3_DISABLE_WARNING'		=> 'Aviso: anexos ocultos podem ficar visíveis.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Enquanto a extensão Advanced [BBCode] Box estiver desativada, o phpBB poderá exibir os anexos dentro de [hidden] como anexos comuns das mensagens. Para atualizar, desative primeiro o fórum em Geral → Configurações do fórum no Painel de Controle da Administração. Reative Advanced [BBCode] Box antes de reabrir o fórum. Administradores e moderadores ainda podem acessar um fórum desativado.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Se estiver removendo Advanced [BBCode] Box, revise as mensagens afetadas e remova os anexos confidenciais ou restrinja o acesso a eles antes de reabrir o fórum. Excluir ou alterar a definição do BBCode [hidden] também pode expor texto em mensagens existentes.',
]);
