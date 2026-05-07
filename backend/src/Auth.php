<?php
/**
 * 认证服务类
 * 处理用户会话管理和权限验证
 */

class Auth {
    private static $instance = null;
    private $storage;
    private $logger;
    private $currentUser = null;
    
    private function __construct() {
        $this->storage = new JsonStorage();
        $this->logger = Logger::getInstance();
        $this->initSession();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 初始化会话
     */
    private function initSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            session_start();
        }
        
        // 从会话中恢复用户
        if (isset($_SESSION['user_id'])) {
            $this->currentUser = $this->storage->findById('users', $_SESSION['user_id']);
            if ($this->currentUser) {
                // 移除敏感信息
                unset($this->currentUser['password']);
            }
        }
    }
    
    /**
     * 用户登录
     */
    public function login($username, $password) {
        $user = $this->storage->findOne('users', 'username', $username);
        
        if (!$user) {
            $this->logger->warning("登录失败：用户不存在", ['username' => $username]);
            return ['success' => false, 'message' => '用户名或密码错误'];
        }
        
        if (!password_verify($password, $user['password'])) {
            $this->logger->warning("登录失败：密码错误", ['username' => $username]);
            return ['success' => false, 'message' => '用户名或密码错误'];
        }
        
        // 设置会话
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['login_time'] = time();
        
        // 移除敏感信息
        unset($user['password']);
        $this->currentUser = $user;
        
        $this->logger->info("用户登录成功", ['user_id' => $user['id'], 'username' => $username]);
        
        return ['success' => true, 'user' => $user];
    }
    
    /**
     * 用户登出
     */
    public function logout() {
        $userId = $_SESSION['user_id'] ?? null;
        
        $_SESSION = [];
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        
        session_destroy();
        $this->currentUser = null;
        
        $this->logger->info("用户登出", ['user_id' => $userId]);
        
        return true;
    }
    
    /**
     * 获取当前用户
     */
    public function getCurrentUser() {
        return $this->currentUser;
    }
    
    /**
     * 检查是否已登录
     */
    public function isLoggedIn() {
        return $this->currentUser !== null;
    }
    
    /**
     * 检查是否是管理员
     */
    public function isAdmin() {
        return $this->currentUser && $this->currentUser['role'] === 'admin';
    }
    
    /**
     * 检查是否是主播
     */
    public function isBroadcaster() {
        return $this->currentUser && $this->currentUser['role'] === 'broadcaster';
    }
    
    /**
     * 检查是否可以创建直播间（主播或管理员）
     */
    public function canCreateRoom() {
        return $this->isAdmin() || $this->isBroadcaster();
    }
    
    /**
     * 检查是否可以管理直播间（创建者或管理员）
     */
    public function canManageRoom($room) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        if ($this->isAdmin()) {
            return true;
        }
        
        return $room['ownerId'] === $this->currentUser['id'];
    }
    
    /**
     * 验证密码强度
     */
    public function validatePassword($password) {
        if (strlen($password) < 6) {
            return ['valid' => false, 'message' => '密码长度至少6个字符'];
        }
        return ['valid' => true];
    }
    
    /**
     * 哈希密码
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ALGO);
    }
    
    /**
     * 要求登录中间件
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            errorResponse('请先登录', 401);
        }
    }
    
    /**
     * 要求管理员权限中间件
     */
    public function requireAdmin() {
        $this->requireLogin();
        if (!$this->isAdmin()) {
            errorResponse('需要管理员权限', 403);
        }
    }
    
    /**
     * 要求创建直播间权限中间件
     */
    public function requireRoomCreator() {
        $this->requireLogin();
        if (!$this->canCreateRoom()) {
            errorResponse('需要主播或管理员权限', 403);
        }
    }
}
