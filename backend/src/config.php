<?php
/**
 * 应用配置文件
 * PHP图片直播程序
 */

// 防止直接访问
if (!defined('APP_ROOT')) {
    die('Direct access not allowed');
}

// 应用基础配置
define('APP_NAME', '图片直播');
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', true);

// 路径配置
define('DATA_DIR', APP_ROOT . '/data');
define('UPLOAD_DIR', APP_ROOT . '/public/uploads');
define('LOG_DIR', APP_ROOT . '/logs');

// 会话配置
define('SESSION_NAME', 'image_live_session');
define('SESSION_LIFETIME', 86400); // 24小时

// 安全配置
define('PASSWORD_ALGO', PASSWORD_BCRYPT);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10MB

// 日志级别
define('LOG_LEVEL_DEBUG', 0);
define('LOG_LEVEL_INFO', 1);
define('LOG_LEVEL_WARNING', 2);
define('LOG_LEVEL_ERROR', 3);
define('CURRENT_LOG_LEVEL', APP_DEBUG ? LOG_LEVEL_DEBUG : LOG_LEVEL_INFO);

// 跨域配置（前后端分离）
define('CORS_ALLOWED_ORIGINS', ['http://localhost:3000', 'http://127.0.0.1:3000']);
define('CORS_ALLOWED_METHODS', ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']);
define('CORS_ALLOWED_HEADERS', ['Content-Type', 'Authorization', 'X-Requested-With']);
define('CORS_ALLOW_CREDENTIALS', true);

// 分页配置
define('DEFAULT_PAGE_SIZE', 12);
define('MAX_PAGE_SIZE', 100);

/**
 * 初始化目录
 */
function initDirectories() {
    $dirs = [DATA_DIR, UPLOAD_DIR, LOG_DIR];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}

/**
 * 生成UUID
 */
function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

/**
 * 获取当前时间戳（ISO格式）
 */
function getCurrentTimestamp() {
    return date('Y-m-d H:i:s');
}

/**
 * 安全输出JSON响应
 */
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * 错误响应
 */
function errorResponse($message, $code = 400) {
    jsonResponse(['success' => false, 'message' => $message], $code);
}

/**
 * 成功响应
 */
function successResponse($data = null, $message = '操作成功') {
    $response = ['success' => true, 'message' => $message];
    if ($data !== null) {
        $response['data'] = $data;
    }
    jsonResponse($response);
}
