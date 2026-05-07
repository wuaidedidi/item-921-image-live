<?php
/**
 * 直播间控制器
 * 处理直播间的CRUD操作
 */

class RoomController {
    private $auth;
    private $storage;
    private $logger;
    
    public function __construct() {
        $this->auth = Auth::getInstance();
        $this->storage = new JsonStorage();
        $this->logger = Logger::getInstance();
    }
    
    /**
     * 获取直播间列表
     * GET /api/rooms
     */
    public function index($request) {
        $query = $request['query'];
        $page = max(1, intval($query['page'] ?? 1));
        $limit = min(MAX_PAGE_SIZE, max(1, intval($query['limit'] ?? DEFAULT_PAGE_SIZE)));
        $offset = ($page - 1) * $limit;
        
        $conditions = [];
        
        // 状态筛选
        if (!empty($query['status'])) {
            $conditions['status'] = $query['status'];
        }
        
        // 我的直播间
        if (!empty($query['mine']) && $this->auth->isLoggedIn()) {
            $conditions['ownerId'] = $this->auth->getCurrentUser()['id'];
        }
        
        $rooms = $this->storage->find('rooms', $conditions, [
            'orderBy' => 'createdAt',
            'order' => 'desc'
        ]);
        
        // 搜索筛选
        if (!empty($query['search'])) {
            $searchTerm = strtolower(trim($query['search']));
            $rooms = array_filter($rooms, function($room) use ($searchTerm) {
                return stripos($room['title'], $searchTerm) !== false ||
                       stripos($room['description'] ?? '', $searchTerm) !== false;
            });
            $rooms = array_values($rooms);
        }
        
        $total = count($rooms);
        
        // 分页
        $rooms = array_slice($rooms, $offset, $limit);
        
        // 添加图片数量和封面信息
        $rooms = array_map(function($room) {
            $room['imageCount'] = count($room['images'] ?? []);
            // 如果有图片,第一张作为封面
            if (!empty($room['images'])) {
                $firstImage = $room['images'][0];
                $room['cover'] = '/uploads/' . $firstImage['filename'];
            }
            return $room;
        }, $rooms);
        
        successResponse([
            'list' => $rooms,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => ceil($total / $limit)
            ]
        ]);
    }
    
    /**
     * 获取单个直播间
     * GET /api/rooms/{id}
     */
    public function show($request) {
        $id = $request['params']['id'];
        $room = $this->storage->findById('rooms', $id);
        
        if (!$room) {
            errorResponse('直播间不存在', 404);
        }
        
        // 检查当前用户是否可以管理
        $room['canManage'] = $this->auth->canManageRoom($room);
        $room['imageCount'] = count($room['images'] ?? []);
        
        successResponse($room);
    }
    
    /**
     * 创建直播间
     * POST /api/rooms
     */
    public function create($request) {
        $this->auth->requireRoomCreator();
        
        $body = $request['body'];
        $currentUser = $this->auth->getCurrentUser();
        
        // 验证输入
        Validator::make($body)
            ->required('title', '请输入直播间标题')
            ->minLength('title', 2, '标题至少2个字符')
            ->maxLength('title', 50, '标题最多50个字符')
            ->validate();
        
        $room = [
            'id' => generateUUID(),
            'title' => trim($body['title']),
            'description' => trim($body['description'] ?? ''),
            'cover' => $body['cover'] ?? '',
            'ownerId' => $currentUser['id'],
            'ownerName' => $currentUser['nickname'] ?? $currentUser['username'],
            'status' => 'active',
            'images' => [],
            'createdAt' => getCurrentTimestamp(),
            'updatedAt' => getCurrentTimestamp()
        ];
        
        $this->storage->insert('rooms', $room);
        
        $this->logger->info("直播间创建成功", [
            'room_id' => $room['id'],
            'title' => $room['title'],
            'owner_id' => $currentUser['id']
        ]);
        
        $room['canManage'] = true;
        $room['imageCount'] = 0;
        
        successResponse($room, '直播间创建成功');
    }
    
    /**
     * 更新直播间
     * PUT /api/rooms/{id}
     */
    public function update($request) {
        $this->auth->requireLogin();
        
        $id = $request['params']['id'];
        $body = $request['body'];
        
        $room = $this->storage->findById('rooms', $id);
        if (!$room) {
            errorResponse('直播间不存在', 404);
        }
        
        // 检查权限
        if (!$this->auth->canManageRoom($room)) {
            errorResponse('没有权限操作此直播间', 403);
        }
        
        $updates = [];
        
        // 更新标题
        if (isset($body['title'])) {
            Validator::make($body)
                ->minLength('title', 2, '标题至少2个字符')
                ->maxLength('title', 50, '标题最多50个字符')
                ->validate();
            $updates['title'] = trim($body['title']);
        }
        
        // 更新描述
        if (isset($body['description'])) {
            $updates['description'] = trim($body['description']);
        }
        
        // 更新封面
        if (isset($body['cover'])) {
            $updates['cover'] = $body['cover'];
        }
        
        // 更新状态
        if (isset($body['status'])) {
            Validator::make($body)->in('status', ['active', 'inactive'], '状态值无效')->validate();
            $updates['status'] = $body['status'];
        }
        
        if (!empty($updates)) {
            $this->storage->update('rooms', $id, $updates);
            $this->logger->info("直播间更新成功", ['room_id' => $id]);
        }
        
        $room = $this->storage->findById('rooms', $id);
        $room['canManage'] = true;
        $room['imageCount'] = count($room['images'] ?? []);
        
        successResponse($room, '直播间更新成功');
    }
    
    /**
     * 删除直播间
     * DELETE /api/rooms/{id}
     */
    public function delete($request) {
        $this->auth->requireLogin();
        
        $id = $request['params']['id'];
        
        $room = $this->storage->findById('rooms', $id);
        if (!$room) {
            errorResponse('直播间不存在', 404);
        }
        
        // 检查权限
        if (!$this->auth->canManageRoom($room)) {
            errorResponse('没有权限操作此直播间', 403);
        }
        
        // 删除关联的图片文件
        if (!empty($room['images'])) {
            foreach ($room['images'] as $image) {
                $filePath = UPLOAD_DIR . '/' . $image['filename'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
        }
        
        $this->storage->delete('rooms', $id);
        $this->logger->info("直播间删除成功", ['room_id' => $id]);
        
        successResponse(null, '直播间删除成功');
    }
    
    /**
     * 获取直播间统计
     * GET /api/rooms/stats
     */
    public function stats($request) {
        $this->auth->requireAdmin();
        
        $rooms = $this->storage->read('rooms');
        
        $totalImages = 0;
        $activeRooms = 0;
        
        foreach ($rooms as $room) {
            $totalImages += count($room['images'] ?? []);
            if (($room['status'] ?? 'active') === 'active') {
                $activeRooms++;
            }
        }
        
        successResponse([
            'totalRooms' => count($rooms),
            'activeRooms' => $activeRooms,
            'inactiveRooms' => count($rooms) - $activeRooms,
            'totalImages' => $totalImages
        ]);
    }
}
