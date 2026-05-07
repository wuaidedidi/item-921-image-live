<?php
/**
 * API入口文件
 * 处理所有API请求
 */

// 定义应用根目录
define('APP_ROOT', dirname(__DIR__));

// 加载核心文件
require_once APP_ROOT . '/src/config.php';
require_once APP_ROOT . '/src/Logger.php';
require_once APP_ROOT . '/src/JsonStorage.php';
require_once APP_ROOT . '/src/Auth.php';
require_once APP_ROOT . '/src/Router.php';
require_once APP_ROOT . '/src/validators/Validator.php';

// 加载控制器
require_once APP_ROOT . '/src/controllers/AuthController.php';
require_once APP_ROOT . '/src/controllers/UserController.php';
require_once APP_ROOT . '/src/controllers/RoomController.php';
require_once APP_ROOT . '/src/controllers/ImageController.php';

// 初始化目录
initDirectories();

// 错误处理
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $logger = Logger::getInstance();
    $logger->error("PHP Error: {$errstr}", [
        'file' => $errfile,
        'line' => $errline,
        'errno' => $errno
    ]);
    
    if (APP_DEBUG) {
        errorResponse("Error: {$errstr} in {$errfile}:{$errline}", 500);
    } else {
        errorResponse('服务器内部错误', 500);
    }
});

set_exception_handler(function($e) {
    $logger = Logger::getInstance();
    $logger->error("Uncaught Exception: " . $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
    
    if (APP_DEBUG) {
        errorResponse($e->getMessage(), 500);
    } else {
        errorResponse('服务器内部错误', 500);
    }
});

// 创建路由器
$router = new Router();

// 实例化控制器
$authController = new AuthController();
$userController = new UserController();
$roomController = new RoomController();
$imageController = new ImageController();

// ======== 认证相关路由 ========
$router->post('/auth/login', [$authController, 'login']);
$router->post('/auth/logout', [$authController, 'logout']);
$router->get('/auth/me', [$authController, 'me']);

// ======== 用户管理路由（仅管理员） ========
$router->get('/users/stats', [$userController, 'stats']);
$router->get('/users', [$userController, 'index']);
$router->get('/users/{id}', [$userController, 'show']);
$router->post('/users', [$userController, 'create']);
$router->put('/users/{id}', [$userController, 'update']);
$router->delete('/users/{id}', [$userController, 'delete']);

// ======== 直播间路由 ========
$router->get('/rooms/stats', [$roomController, 'stats']);
$router->get('/rooms', [$roomController, 'index']);
$router->get('/rooms/{id}', [$roomController, 'show']);
$router->post('/rooms', [$roomController, 'create']);
$router->put('/rooms/{id}', [$roomController, 'update']);
$router->delete('/rooms/{id}', [$roomController, 'delete']);

// ======== 图片相关路由 ========
$router->get('/rooms/{roomId}/images', [$imageController, 'index']);
$router->post('/rooms/{roomId}/images', [$imageController, 'upload']);
$router->post('/rooms/{roomId}/images/batch', [$imageController, 'batchUpload']);
$router->delete('/rooms/{roomId}/images/{imageId}', [$imageController, 'delete']);

// 分发请求
$router->dispatch();
