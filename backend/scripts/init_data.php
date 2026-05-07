<?php
/**
 * 数据初始化脚本
 * 在应用启动时检查并修复测试用户的密码
 * 确保密码与当前PHP版本的BCrypt实现兼容
 */

// 定义应用根目录
define('APP_ROOT', dirname(__DIR__));

// 加载配置
require_once APP_ROOT . '/src/config.php';

echo "[DataInitializer] 开始初始化数据...\n";

// 确保目录存在
initDirectories();

// 用户数据文件路径
$usersFile = DATA_DIR . '/users.json';

// 默认测试用户配置
$defaultUsers = [
    [
        'id' => '550e8400-e29b-41d4-a716-446655440001',
        'username' => 'admin',
        'password' => '123456', // 明文密码，将被加密
        'role' => 'admin',
        'nickname' => '系统管理员',
        'avatar' => '',
        'createdAt' => '2026-01-01 00:00:00',
        'updatedAt' => getCurrentTimestamp()
    ],
    [
        'id' => '550e8400-e29b-41d4-a716-446655440002',
        'username' => 'broadcaster1',
        'password' => '123456',
        'role' => 'broadcaster',
        'nickname' => '主播小王',
        'avatar' => '',
        'createdAt' => '2026-01-01 00:00:00',
        'updatedAt' => getCurrentTimestamp()
    ],
    [
        'id' => '550e8400-e29b-41d4-a716-446655440003',
        'username' => 'user1',
        'password' => '123456',
        'role' => 'user',
        'nickname' => '普通用户',
        'avatar' => '',
        'createdAt' => '2026-01-01 00:00:00',
        'updatedAt' => getCurrentTimestamp()
    ]
];

// 检查用户数据文件是否存在
if (!file_exists($usersFile)) {
    echo "[DataInitializer] 用户数据文件不存在，创建默认用户...\n";
    
    // 加密密码
    foreach ($defaultUsers as &$user) {
        $user['password'] = password_hash($user['password'], PASSWORD_BCRYPT);
        echo "[DataInitializer] 创建用户: {$user['username']} (角色: {$user['role']})\n";
    }
    
    // 写入文件
    $data = json_encode(['users' => $defaultUsers], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    file_put_contents($usersFile, $data);
    
    echo "[DataInitializer] 用户数据文件创建完成\n";
} else {
    echo "[DataInitializer] 用户数据文件已存在，检查密码...\n";
    
    // 读取现有数据
    $content = file_get_contents($usersFile);
    $data = json_decode($content, true);
    $users = $data['users'] ?? [];
    $updated = false;
    
    // 检查每个默认用户的密码
    foreach ($defaultUsers as $defaultUser) {
        $found = false;
        
        foreach ($users as &$user) {
            if ($user['username'] === $defaultUser['username']) {
                $found = true;
                
                // 检查密码是否正确
                if (!password_verify('123456', $user['password'])) {
                    echo "[DataInitializer] 修复用户 {$user['username']} 的密码\n";
                    $user['password'] = password_hash('123456', PASSWORD_BCRYPT);
                    $user['updatedAt'] = getCurrentTimestamp();
                    $updated = true;
                } else {
                    echo "[DataInitializer] 用户 {$user['username']} 密码正确\n";
                }
                break;
            }
        }
        
        // 如果用户不存在，添加
        if (!$found) {
            echo "[DataInitializer] 添加缺失用户: {$defaultUser['username']}\n";
            $defaultUser['password'] = password_hash($defaultUser['password'], PASSWORD_BCRYPT);
            $users[] = $defaultUser;
            $updated = true;
        }
    }
    
    // 如果有更新，写回文件
    if ($updated) {
        $data['users'] = $users;
        $content = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        file_put_contents($usersFile, $content);
        echo "[DataInitializer] 用户数据已更新\n";
    }
}

// 检查直播间数据
$roomsFile = DATA_DIR . '/rooms.json';
if (!file_exists($roomsFile)) {
    echo "[DataInitializer] 创建默认直播间数据...\n";
    
    $defaultRooms = [
        [
            'id' => 'room-001-live-event',
            'title' => '2026年新年庆典',
            'description' => '欢迎来到2026年新年庆典直播间！这里将展示我们的精彩活动照片。',
            'cover' => '',
            'ownerId' => '550e8400-e29b-41d4-a716-446655440002',
            'ownerName' => '主播小王',
            'status' => 'active',
            'images' => [],
            'createdAt' => '2026-01-01 10:00:00',
            'updatedAt' => '2026-01-01 10:00:00'
        ],
        [
            'id' => 'room-002-wedding',
            'title' => '浪漫婚礼现场',
            'description' => '记录这美好的婚礼时刻，分享幸福与喜悦。',
            'cover' => '',
            'ownerId' => '550e8400-e29b-41d4-a716-446655440001',
            'ownerName' => '系统管理员',
            'status' => 'active',
            'images' => [],
            'createdAt' => '2026-01-02 14:00:00',
            'updatedAt' => '2026-01-02 14:00:00'
        ]
    ];
    
    $data = json_encode(['rooms' => $defaultRooms], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    file_put_contents($roomsFile, $data);
    echo "[DataInitializer] 直播间数据创建完成\n";
}

echo "[DataInitializer] 初始化完成!\n";
