<?php
/**
 * 图片管理控制器
 * 处理直播间图片的上传、删除和列表
 */

class ImageController {
    private $auth;
    private $storage;
    private $logger;
    
    public function __construct() {
        $this->auth = Auth::getInstance();
        $this->storage = new JsonStorage();
        $this->logger = Logger::getInstance();
    }
    
    /**
     * 获取直播间图片列表
     * GET /api/rooms/{roomId}/images
     */
    public function index($request) {
        $roomId = $request['params']['roomId'];
        
        $room = $this->storage->findById('rooms', $roomId);
        if (!$room) {
            errorResponse('直播间不存在', 404);
        }
        
        $images = $room['images'] ?? [];
        
        // 按上传时间倒序
        usort($images, function($a, $b) {
            return strcmp($b['uploadedAt'] ?? '', $a['uploadedAt'] ?? '');
        });
        
        // 添加URL
        $images = array_map(function($image) {
            $image['url'] = '/uploads/' . $image['filename'];
            return $image;
        }, $images);
        
        successResponse([
            'list' => $images,
            'total' => count($images),
            'canUpload' => $this->auth->canManageRoom($room)
        ]);
    }
    
    /**
     * 上传图片
     * POST /api/rooms/{roomId}/images
     */
    public function upload($request) {
        $this->auth->requireLogin();
        
        $roomId = $request['params']['roomId'];
        
        $room = $this->storage->findById('rooms', $roomId);
        if (!$room) {
            errorResponse('直播间不存在', 404);
        }
        
        // 检查权限
        if (!$this->auth->canManageRoom($room)) {
            errorResponse('没有权限操作此直播间', 403);
        }
        
        // 检查文件
        if (empty($_FILES['image'])) {
            errorResponse('请选择要上传的图片', 400);
        }
        
        $file = $_FILES['image'];
        
        // 检查上传错误
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors = [
                UPLOAD_ERR_INI_SIZE => '文件大小超过服务器限制',
                UPLOAD_ERR_FORM_SIZE => '文件大小超过表单限制',
                UPLOAD_ERR_PARTIAL => '文件只有部分被上传',
                UPLOAD_ERR_NO_FILE => '没有文件被上传',
                UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
                UPLOAD_ERR_CANT_WRITE => '文件写入失败',
                UPLOAD_ERR_EXTENSION => '文件上传被扩展阻止'
            ];
            $message = $errors[$file['error']] ?? '文件上传失败';
            errorResponse($message, 400);
        }
        
        // 检查文件类型
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        
        if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
            errorResponse('只允许上传 JPG、PNG、GIF、WebP 格式的图片', 400);
        }
        
        // 检查文件大小
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            errorResponse('文件大小不能超过 ' . (MAX_UPLOAD_SIZE / 1024 / 1024) . 'MB', 400);
        }
        
        // 生成文件名
        $ext = $this->getExtension($mimeType);
        $filename = $roomId . '_' . generateUUID() . '.' . $ext;
        $targetPath = UPLOAD_DIR . '/' . $filename;
        
        // 确保上传目录存在
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }
        
        // 移动文件
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $this->logger->error("文件移动失败", ['target' => $targetPath]);
            errorResponse('文件保存失败', 500);
        }
        
        // 添加图片记录
        $image = [
            'id' => generateUUID(),
            'filename' => $filename,
            'originalName' => $file['name'],
            'size' => $file['size'],
            'mimeType' => $mimeType,
            'uploadedAt' => getCurrentTimestamp()
        ];
        
        $images = $room['images'] ?? [];
        $images[] = $image;
        
        $this->storage->update('rooms', $roomId, ['images' => $images]);
        
        $this->logger->info("图片上传成功", [
            'room_id' => $roomId,
            'image_id' => $image['id'],
            'filename' => $filename
        ]);
        
        $image['url'] = '/uploads/' . $filename;
        
        successResponse($image, '图片上传成功');
    }
    
    /**
     * 批量上传图片
     * POST /api/rooms/{roomId}/images/batch
     */
    public function batchUpload($request) {
        $this->auth->requireLogin();
        
        $roomId = $request['params']['roomId'];
        
        $room = $this->storage->findById('rooms', $roomId);
        if (!$room) {
            errorResponse('直播间不存在', 404);
        }
        
        // 检查权限
        if (!$this->auth->canManageRoom($room)) {
            errorResponse('没有权限操作此直播间', 403);
        }
        
        // 检查文件
        if (empty($_FILES['images'])) {
            errorResponse('请选择要上传的图片', 400);
        }
        
        $files = $_FILES['images'];
        $uploadedImages = [];
        $errors = [];
        $images = $room['images'] ?? [];
        
        // 确保上传目录存在
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0755, true);
        }
        
        // 处理每个文件
        $fileCount = count($files['name']);
        for ($i = 0; $i < $fileCount; $i++) {
            $file = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];
            
            // 检查上传错误
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "{$file['name']}: 上传失败";
                continue;
            }
            
            // 检查文件类型
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            
            if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
                $errors[] = "{$file['name']}: 格式不支持";
                continue;
            }
            
            // 检查文件大小
            if ($file['size'] > MAX_UPLOAD_SIZE) {
                $errors[] = "{$file['name']}: 文件过大";
                continue;
            }
            
            // 生成文件名
            $ext = $this->getExtension($mimeType);
            $filename = $roomId . '_' . generateUUID() . '.' . $ext;
            $targetPath = UPLOAD_DIR . '/' . $filename;
            
            // 移动文件
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                $errors[] = "{$file['name']}: 保存失败";
                continue;
            }
            
            // 添加图片记录
            $image = [
                'id' => generateUUID(),
                'filename' => $filename,
                'originalName' => $file['name'],
                'size' => $file['size'],
                'mimeType' => $mimeType,
                'uploadedAt' => getCurrentTimestamp()
            ];
            
            $images[] = $image;
            $image['url'] = '/uploads/' . $filename;
            $uploadedImages[] = $image;
        }
        
        // 更新直播间
        $this->storage->update('rooms', $roomId, ['images' => $images]);
        
        $this->logger->info("批量上传完成", [
            'room_id' => $roomId,
            'success' => count($uploadedImages),
            'failed' => count($errors)
        ]);
        
        successResponse([
            'uploaded' => $uploadedImages,
            'errors' => $errors,
            'successCount' => count($uploadedImages),
            'errorCount' => count($errors)
        ], count($uploadedImages) > 0 ? '上传完成' : '上传失败');
    }
    
    /**
     * 删除图片
     * DELETE /api/rooms/{roomId}/images/{imageId}
     */
    public function delete($request) {
        $this->auth->requireLogin();
        
        $roomId = $request['params']['roomId'];
        $imageId = $request['params']['imageId'];
        
        $room = $this->storage->findById('rooms', $roomId);
        if (!$room) {
            errorResponse('直播间不存在', 404);
        }
        
        // 检查权限
        if (!$this->auth->canManageRoom($room)) {
            errorResponse('没有权限操作此直播间', 403);
        }
        
        $images = $room['images'] ?? [];
        $targetImage = null;
        
        foreach ($images as $image) {
            if ($image['id'] === $imageId) {
                $targetImage = $image;
                break;
            }
        }
        
        if (!$targetImage) {
            errorResponse('图片不存在', 404);
        }
        
        // 删除文件
        $filePath = UPLOAD_DIR . '/' . $targetImage['filename'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // 移除记录
        $newImages = array_values(array_filter($images, function($img) use ($imageId) {
            return $img['id'] !== $imageId;
        }));
        
        $this->storage->update('rooms', $roomId, ['images' => $newImages]);
        
        $this->logger->info("图片删除成功", [
            'room_id' => $roomId,
            'image_id' => $imageId
        ]);
        
        successResponse(null, '图片删除成功');
    }
    
    /**
     * 根据MIME类型获取扩展名
     */
    private function getExtension($mimeType) {
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp'
        ];
        return $map[$mimeType] ?? 'jpg';
    }
}
