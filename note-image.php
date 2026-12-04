<?php
/**
 * 纸条附图输出端点。
 * 图片文件存放在 notes/img/ 下，该目录不对外直接可读；本端点负责
 * 校验「纸条存在 / 未过期 / 已验证密码」后才输出字节。
 */
session_start();
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Content-Disposition: inline');

$noteId = isset($_GET['id']) ? preg_replace('/[^a-f0-9]/', '', (string)$_GET['id']) : '';
if ($noteId === '' || strlen($noteId) < 8) {
    http_response_code(400);
    exit('invalid id');
}

$file = __DIR__ . '/notes/' . $noteId . '.json';
if (!is_file($file)) {
    http_response_code(404);
    exit('not found');
}

$note = json_decode((string)file_get_contents($file), true);
if (!is_array($note)) {
    http_response_code(500);
    exit('corrupted');
}

if (!empty($note['expiry']) && time() > (int)$note['expiry']) {
    http_response_code(410);
    exit('expired');
}

if (!empty($note['has_password']) && empty($_SESSION['note_auth_' . $noteId])) {
    http_response_code(403);
    exit('auth required');
}

$imageFile = isset($note['image_file']) ? basename((string)$note['image_file']) : '';
if ($imageFile === '' || !is_file(__DIR__ . '/notes/img/' . $imageFile)) {
    http_response_code(404);
    exit('no image');
}

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];
$mime = isset($note['image_mime'], $allowed[$note['image_mime']]) ? $note['image_mime'] : '';
if ($mime === '') {
    http_response_code(415);
    exit('unsupported type');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize(__DIR__ . '/notes/img/' . $imageFile));
readfile(__DIR__ . '/notes/img/' . $imageFile);
