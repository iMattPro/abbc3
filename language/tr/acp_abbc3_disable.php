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
	'ABBC3_DISABLE_WARNING'		=> 'Uyarı: Gizli ekler görünür hâle gelebilir.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Advanced [BBCode] Box devre dışıyken phpBB, [hidden] içindeki dosya eklerini normal ileti ekleri olarak gösterebilir. Güncelleme yapmadan önce Yönetim Kontrol Panelinde Genel → Forum ayarları bölümünden forumu devre dışı bırakın. Forumu yeniden açmadan önce Advanced [BBCode] Box eklentisini tekrar etkinleştirin. Yöneticiler ve moderatörler devre dışı bırakılmış bir foruma erişmeye devam edebilir.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Advanced [BBCode] Box eklentisini kaldırıyorsanız forumu yeniden açmadan önce etkilenen iletileri inceleyin ve hassas ekleri kaldırın veya bunlara erişimi kısıtlayın. [hidden] BBCode tanımının silinmesi veya değiştirilmesi, mevcut iletilerdeki metni de açığa çıkarabilir.',
]);
