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
	'ABBC3_DISABLE_WARNING'		=> 'Cảnh báo: Tệp đính kèm ẩn có thể hiển thị.',
	'ABBC3_DISABLE_FOR_UPDATE'	=> 'Khi Advanced [BBCode] Box bị tắt, phpBB có thể hiển thị tệp đính kèm bên trong [hidden] như tệp đính kèm thông thường của bài viết. Để cập nhật, trước tiên hãy tắt diễn đàn trong mục Tổng quan → Cài đặt diễn đàn của Bảng điều khiển quản trị. Bật lại Advanced [BBCode] Box trước khi mở lại diễn đàn. Quản trị viên và điều hành viên vẫn có thể truy cập diễn đàn đã tắt.',
	'ABBC3_DISABLE_FOR_REMOVAL'	=> 'Nếu gỡ bỏ Advanced [BBCode] Box, hãy xem lại các bài viết bị ảnh hưởng rồi xóa tệp đính kèm nhạy cảm hoặc hạn chế quyền truy cập vào chúng trước khi mở lại diễn đàn. Việc xóa hoặc thay đổi định nghĩa BBCode [hidden] cũng có thể làm lộ văn bản trong các bài viết hiện có.',
]);
