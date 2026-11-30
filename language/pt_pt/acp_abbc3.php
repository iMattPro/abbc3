<?php
/**
*
* Advanced BBCode Box [European Portuguese]
*
* Translation by Gwyneth Llewelyn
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
	'ABBC3_BBCODE_GROUP'		=> 'Gerir os grupos que podem usar este BBCode',
	'ABBC3_BBCODE_GROUP_INFO'	=> 'Se nenhum grupo for seleccionado, então todos os utilizadores podem usar estes BBCode.',
	'ABBC3_SETTINGS_EXPLAIN'	=> 'Aqui pode alterar as configurações do «Advanced [BBCode] Box».',
	'ABBC3_GOOGLE_FONTS_INFO'	=> 'Adicione <strong><a href="https://fonts.google.com" target="_blank" rel="noopener noreferrer">Google Fonts</a></strong> ao <samp class="error">[font]</samp> BBCode. Use ortografia exata e distinção entre maiúsculas e minúsculas. Coloque cada nome de fonte em uma linha separada.',
	'ABBC3_GOOGLE_FONTS_NOTE'	=> '“Permitir uso de redes de entrega de conteúdo de terceiros” deve estar habilitado em “Configurações de carregamento” para usar este recurso.',
	'ABBC3_FONT_SEARCH'			=> 'Pesquisar no Google Fonts',
	'ABBC3_FONT_SEARCH_LOADING'	=> 'A carregar nomes de tipos de letra…',
	'ABBC3_FONT_SEARCH_EMPTY'	=> 'Não foram encontrados tipos de letra correspondentes.',
	'ABBC3_FONT_SEARCH_UNAVAILABLE'	=> 'O catálogo de tipos de letra está indisponível. Introduza os nomes manualmente.',
	'ABBC3_FONT_CHECK_FAILED'	=> 'Não foi possível verificar a fonte do Google “%s”. Verifique a conexão do servidor e tente novamente.',
	'ABBC3_INVALID_FONT'		=> 'Nome de fonte inválido para “%s”',
	'ABBC3_SAVE_FONTS'			=> 'Guardar tipos de letra',
	'ABBC3_FONTS_CHECKING'		=> 'A verificar e a guardar os tipos de letra…',
	'ABBC3_FONTS_SAVED'			=> 'Tipos de letra guardados.',
	'ABBC3_PIPES'				=> 'Activar o plugin «Pipe Table PlugIn»',
	'ABBC3_PIPES_EXPLAIN'		=> 'O «Pipes Table PlugIn» permite aos utilizadores criarem tabelas nos seus posts e mensagens privadas usando a sintaxe <a href="https://pt.wikipedia.org/wiki/Markdown" target="_blank" rel="noopener noreferrer">markdown</a>.',
	'ABBC3_BBCODE_BAR'			=> 'Activar este BBCode na barra de ícones',
	'ABBC3_BBCODE_BAR_EXPLAIN'	=> 'Esta opção mostra uma barra de ferramentas de BBCode com ícones. Desactive-a para mostrar os botões de BBCode predefinidos do phpBB.',
	'ABBC3_QR_BBCODES'			=> 'Activar BBCodes na Resposta Rápida',
	'ABBC3_QR_BBCODES_EXPLAIN'	=> 'Esta opção irá acrescentar botões BBCode à Resposta Rápida.',
	'ABBC3_ICONS_TYPE'			=> 'Formato de ícone preferido',
	'ABBC3_ICONS_TYPE_EXPLAIN'	=> 'Os ícones incluídos utilizam o formato preferido quando disponível. Pode carregar ícones SVG ou PNG adicionais para a pasta <samp class="error">/images/abbc3/icons/</samp> do seu fórum.',
	'ABBC3_LEGEND_ICON_BAR'		=> 'Barra de ícones BBCode',
	'ABBC3_LEGEND_ADD_ONS'		=> 'Extras',
	'ABBC3_TOOLBAR_COMPOSER'	=> 'Editor da barra de ferramentas',
	'ABBC3_TOOLBAR_COMPOSER_EXPLAIN' => 'Arraste os botões entre Principais, Mais e Ocultos. Seleccione um botão para o personalizar. O ícone do Font Awesome tem prioridade sobre a imagem. Sem imagem, será apresentado o nome do BBCode.',
	'ABBC3_TOOLBAR_DIVIDER'		=> 'Separador',
	'ABBC3_ADD_DIVIDER'			=> 'Adicionar separador',
	'ABBC3_REMOVE_DIVIDER'		=> 'Remover separador',
	'ABBC3_TOOLBAR_PRIMARY'		=> 'Principais',
	'ABBC3_TOOLBAR_MORE'		=> 'Mais',
	'ABBC3_TOOLBAR_HIDDEN'		=> 'Ocultos',
	'ABBC3_FONT_ICON'			=> 'Ícone do Font Awesome',
	'ABBC3_IMAGE_ICON'			=> 'Ícone de imagem',
	'ABBC3_ICON_NONE'			=> 'Nenhum (usar texto)',
	'ABBC3_BUNDLED_ICONS'		=> 'Ícones incluídos',
	'ABBC3_CUSTOM_ICON_FILES'	=> 'Ficheiros personalizados',
	'ABBC3_ICON_UNAVAILABLE'	=> '%s (indisponível)',
	'ABBC3_PLACEMENT'			=> 'Posição',
	'ABBC3_TOOLBAR_DISABLED'	=> 'A barra de ícones de BBCode está desactivada. Pode continuar a editar a disposição, que será aplicada quando a barra for reactivada.',
	'ABBC3_LIVE_PREVIEW'		=> 'Pré-visualização em tempo real',
	'ABBC3_AUTOSAVE_SAVING'		=> 'A guardar…',
	'ABBC3_AUTOSAVE_SAVED'		=> 'Guardado',
	'ABBC3_AUTOSAVE_ERROR'		=> 'Não foi possível guardar as alterações.',
	'ABBC3_TOOLBAR_RELOAD'		=> 'A lista de botões da barra de ferramentas já não corresponde à lista apresentada nesta página. Recarregue a página antes de voltar a editar a barra de ferramentas.',
	'ABBC3_AUTOSAVE_RETRY'		=> 'Tentar novamente',
	'ABBC3_JAVASCRIPT_REQUIRED' => 'É necessário JavaScript para alterar as configurações do Advanced [BBCode] Box.',
	'ABBC3_DRAG_BUTTON'			=> 'Arrastar %s',
	'ABBC3_AUTO_VIDEO'			=> 'Ativar plug-in de vídeo automático',
	'ABBC3_AUTO_VIDEO_EXPLAIN'	=> 'Este plugin converte URLs de arquivos de vídeo de texto simples em vídeos reproduzíveis. Somente URLs começando com <samp class="error">http://</samp> ou <samp class="error">https://</samp> e terminando com <samp class="error">.mp4</samp>, <samp class="error">.ogg</samp> ou <samp class="error">.webm</samp>.',
	'ABBC3_BBVIDEO_EXPLAIN'		=> 'Instale a extensão opcional phpBB Media Embed para acessar configurações e opções de gerenciamento de conteúdo rich media incorporado.',
	'ABBC3_MEDIA_EMBED_STATUS'	=> 'BBVideo e Media Embed',
	'ABBC3_MEDIA_EMBED_NOT_INSTALLED'	=> 'A extensão phpBB Media Embed não está instalada. %s.',
	'ABBC3_MEDIA_EMBED_INSTALLED'		=> 'A extensão phpBB Media Embed está instalada. As configurações estão acessíveis na guia Postagem.',
	'PNG' => 'PNG',
	'SVG' => 'SVG',
));
