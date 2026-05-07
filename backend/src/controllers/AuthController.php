<?php
/**
 * 认证控制器
 * 处理用户登录、登出和获取当前用户信息
 */

class AuthController {
    private $auth;
    private $logger;
    
    public function __construct() {
        $this->auth = Auth::getInstance();
        $this->logger = Logger::getInstance();
    }
    
    /**
     * 用户登录
     * POST /api/auth/login
     */
    public function login($request) {
        $body = $request['body'];
        
        // 验证输入
        $validator = Validator::make($body)
            ->required('username', '请输入用户名')
            ->required('password', '请输入密码');
        
        $validator->validate();
        
        $result = $this->auth->login($body['username'], $body['password']);
        
        if ($result['success']) {
            successResponse($result['user'], '登录成功');
        } else {
            errorResponse($result['message'], 401);
        }
    }
    
    /**
     * 用户登出
     * POST /api/auth/logout
     */
    public function logout($request) {
        $this->auth->logout();
        successResponse(null, '已退出登录');
    }
    
    /**
     * 获取当前用户信息
     * GET /api/auth/me
     */
    public function me($request) {
        $user = $this->auth->getCurrentUser();
        
        if ($user) {
            successResponse($user);
        } else {
            errorResponse('未登录', 401);
        }
    }
}
