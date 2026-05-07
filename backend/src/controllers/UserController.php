<?php
/**
 * 用户管理控制器
 * 仅管理员可访问的用户CRUD操作
 */

class UserController {
    private $auth;
    private $storage;
    private $logger;
    
    public function __construct() {
        $this->auth = Auth::getInstance();
        $this->storage = new JsonStorage();
        $this->logger = Logger::getInstance();
    }
    
    /**
     * 获取用户列表
     * GET /api/users
     */
    public function index($request) {
        $this->auth->requireAdmin();
        
        $query = $request['query'];
        $page = max(1, intval($query['page'] ?? 1));
        $limit = min(MAX_PAGE_SIZE, max(1, intval($query['limit'] ?? DEFAULT_PAGE_SIZE)));
        $offset = ($page - 1) * $limit;
        
        $conditions = [];
        if (!empty($query['role'])) {
            $conditions['role'] = $query['role'];
        }
        
        $users = $this->storage->find('users', $conditions, [
            'orderBy' => 'createdAt',
            'order' => 'desc'
        ]);
        
        $total = count($users);
        
        // 分页
        $users = array_slice($users, $offset, $limit);
        
        // 移除敏感信息
        $users = array_map(function($user) {
            unset($user['password']);
            return $user;
        }, $users);
        
        successResponse([
            'list' => $users,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => ceil($total / $limit)
            ]
        ]);
    }
    
    /**
     * 获取单个用户
     * GET /api/users/{id}
     */
    public function show($request) {
        $this->auth->requireAdmin();
        
        $id = $request['params']['id'];
        $user = $this->storage->findById('users', $id);
        
        if (!$user) {
            errorResponse('用户不存在', 404);
        }
        
        unset($user['password']);
        successResponse($user);
    }
    
    /**
     * 创建用户
     * POST /api/users
     */
    public function create($request) {
        $this->auth->requireAdmin();
        
        $body = $request['body'];
        
        // 验证输入
        Validator::make($body)
            ->required('username', '请输入用户名')
            ->username('username', '用户名只能包含字母、数字和下划线，长度3-20位')
            ->required('password', '请输入密码')
            ->minLength('password', 6, '密码长度至少6位')
            ->required('role', '请选择角色')
            ->in('role', ['admin', 'broadcaster', 'user'], '角色类型无效')
            ->validate();
        
        // 检查用户名是否已存在
        $existing = $this->storage->findOne('users', 'username', $body['username']);
        if ($existing) {
            errorResponse('用户名已存在', 400);
        }
        
        $user = [
            'id' => generateUUID(),
            'username' => $body['username'],
            'password' => $this->auth->hashPassword($body['password']),
            'role' => $body['role'],
            'nickname' => $body['nickname'] ?? $body['username'],
            'avatar' => $body['avatar'] ?? '',
            'createdAt' => getCurrentTimestamp(),
            'updatedAt' => getCurrentTimestamp()
        ];
        
        $this->storage->insert('users', $user);
        
        $this->logger->info("用户创建成功", ['user_id' => $user['id'], 'username' => $user['username']]);
        
        unset($user['password']);
        successResponse($user, '用户创建成功');
    }
    
    /**
     * 更新用户
     * PUT /api/users/{id}
     */
    public function update($request) {
        $this->auth->requireAdmin();
        
        $id = $request['params']['id'];
        $body = $request['body'];
        
        $user = $this->storage->findById('users', $id);
        if (!$user) {
            errorResponse('用户不存在', 404);
        }
        
        $updates = [];
        
        // 更新昵称
        if (isset($body['nickname'])) {
            $updates['nickname'] = $body['nickname'];
        }
        
        // 更新角色（不能将自己的角色改掉）
        if (isset($body['role'])) {
            $currentUser = $this->auth->getCurrentUser();
            if ($id === $currentUser['id']) {
                errorResponse('不能修改自己的角色', 400);
            }
            Validator::make($body)->in('role', ['admin', 'broadcaster', 'user'], '角色类型无效')->validate();
            $updates['role'] = $body['role'];
        }
        
        // 更新密码
        if (!empty($body['password'])) {
            Validator::make($body)->minLength('password', 6, '密码长度至少6位')->validate();
            $updates['password'] = $this->auth->hashPassword($body['password']);
        }
        
        // 更新头像
        if (isset($body['avatar'])) {
            $updates['avatar'] = $body['avatar'];
        }
        
        if (!empty($updates)) {
            $this->storage->update('users', $id, $updates);
            $this->logger->info("用户更新成功", ['user_id' => $id]);
        }
        
        $user = $this->storage->findById('users', $id);
        unset($user['password']);
        successResponse($user, '用户更新成功');
    }
    
    /**
     * 删除用户
     * DELETE /api/users/{id}
     */
    public function delete($request) {
        $this->auth->requireAdmin();
        
        $id = $request['params']['id'];
        
        // 不能删除自己
        $currentUser = $this->auth->getCurrentUser();
        if ($id === $currentUser['id']) {
            errorResponse('不能删除自己', 400);
        }
        
        $user = $this->storage->findById('users', $id);
        if (!$user) {
            errorResponse('用户不存在', 404);
        }
        
        // 检查用户是否有直播间
        $rooms = $this->storage->find('rooms', ['ownerId' => $id]);
        if (!empty($rooms)) {
            errorResponse('该用户有关联的直播间，无法删除', 400);
        }
        
        $this->storage->delete('users', $id);
        $this->logger->info("用户删除成功", ['user_id' => $id]);
        
        successResponse(null, '用户删除成功');
    }
    
    /**
     * 获取用户统计
     * GET /api/users/stats
     */
    public function stats($request) {
        $this->auth->requireAdmin();
        
        $users = $this->storage->read('users');
        
        $stats = [
            'total' => count($users),
            'admin' => 0,
            'broadcaster' => 0,
            'user' => 0
        ];
        
        foreach ($users as $user) {
            if (isset($stats[$user['role']])) {
                $stats[$user['role']]++;
            }
        }
        
        successResponse($stats);
    }
}
