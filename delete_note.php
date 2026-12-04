<?php
// 设置安全头部
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// 会话用于「已看过纸条的人可以销毁」这条规则
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 错误处理函数
function sendError($message, $code = 400) {
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}

// 成功响应函数
function sendSuccess($message) {
    echo json_encode([
        'success' => true,
        'message' => $message
    ]);
    exit;
}

// 获取参数
$noteId = isset($_GET['id']) ? $_GET['id'] : '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

// 验证ID格式
if (empty($noteId) || !preg_match('/^[a-f0-9]{16}$/', $noteId)) {
    sendError('无效的纸条ID');
}

// 检查文件是否存在
$filePath = "notes/$noteId.json";
if (!file_exists($filePath)) {
    sendError('纸条不存在或已被销毁', 404);
}

// 读取纸条数据
try {
    $noteContent = file_get_contents($filePath);
    if ($noteContent === false) {
        sendError('无法读取纸条数据', 500);
    }
    
    $noteData = json_decode($noteContent, true);
    if (!$noteData) {
        sendError('纸条数据格式无效', 500);
    }
} catch (Exception $e) {
    sendError('读取纸条时发生错误: ' . $e->getMessage(), 500);
}

// 验证权限：要么持有正确的销毁令牌（sha256 哈希比对），要么是刚看过这张纸条的会话
$tokenOk = isset($noteData['destroy_token_hash'])
    && $token !== ''
    && hash_equals($noteData['destroy_token_hash'], hash('sha256', $token));
$viewedOk = !empty($_SESSION['note_viewed_' . $noteId]);

if (!$tokenOk && !$viewedOk) {
    sendError('无权销毁该纸条：请先打开纸条页面，或使用创建时返回的销毁令牌', 403);
}

// 删除文件（连同附图）
try {
    if (!empty($noteData['image_file'])) {
        @unlink(__DIR__ . '/notes/img/' . basename($noteData['image_file']));
    }
    unset($_SESSION['note_viewed_' . $noteId]);
    if (unlink($filePath)) {
        sendSuccess('纸条已成功销毁');
    } else {
        sendError('销毁纸条失败', 500);
    }
} catch (Exception $e) {
    sendError('销毁纸条时发生错误: ' . $e->getMessage(), 500);
}
?>