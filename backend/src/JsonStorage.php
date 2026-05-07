<?php
/**
 * JSON数据存储服务类
 * 提供文件锁定和原子操作的JSON数据存储
 */

class JsonStorage {
    private $dataDir;
    private $logger;
    
    public function __construct() {
        $this->dataDir = DATA_DIR;
        $this->logger = Logger::getInstance();
        $this->ensureDataDir();
    }
    
    /**
     * 确保数据目录存在
     */
    private function ensureDataDir() {
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
    }
    
    /**
     * 获取文件路径
     */
    private function getFilePath($collection) {
        return $this->dataDir . '/' . $collection . '.json';
    }
    
    /**
     * 读取集合数据
     */
    public function read($collection) {
        $filePath = $this->getFilePath($collection);
        
        if (!file_exists($filePath)) {
            $this->logger->debug("集合文件不存在，返回空数组: {$collection}");
            return [];
        }
        
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            $this->logger->error("无法打开文件: {$filePath}");
            return [];
        }
        
        // 获取共享锁
        flock($handle, LOCK_SH);
        $content = file_get_contents($filePath);
        flock($handle, LOCK_UN);
        fclose($handle);
        
        $data = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->logger->error("JSON解析错误: " . json_last_error_msg(), ['file' => $filePath]);
            return [];
        }
        
        return $data[$collection] ?? [];
    }
    
    /**
     * 写入集合数据
     */
    public function write($collection, $data) {
        $filePath = $this->getFilePath($collection);
        
        $content = json_encode(
            [$collection => $data],
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );
        
        $handle = fopen($filePath, 'c+');
        if (!$handle) {
            $this->logger->error("无法打开文件进行写入: {$filePath}");
            return false;
        }
        
        // 获取排他锁
        flock($handle, LOCK_EX);
        ftruncate($handle, 0);
        fwrite($handle, $content);
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        
        $this->logger->debug("数据已写入: {$collection}", ['count' => count($data)]);
        return true;
    }
    
    /**
     * 查找单个记录
     */
    public function findOne($collection, $field, $value) {
        $data = $this->read($collection);
        foreach ($data as $item) {
            if (isset($item[$field]) && $item[$field] === $value) {
                return $item;
            }
        }
        return null;
    }
    
    /**
     * 根据ID查找
     */
    public function findById($collection, $id) {
        return $this->findOne($collection, 'id', $id);
    }
    
    /**
     * 插入记录
     */
    public function insert($collection, $item) {
        $data = $this->read($collection);
        $data[] = $item;
        return $this->write($collection, $data);
    }
    
    /**
     * 更新记录
     */
    public function update($collection, $id, $updates) {
        $data = $this->read($collection);
        $found = false;
        
        foreach ($data as &$item) {
            if (isset($item['id']) && $item['id'] === $id) {
                foreach ($updates as $key => $value) {
                    $item[$key] = $value;
                }
                $item['updatedAt'] = getCurrentTimestamp();
                $found = true;
                break;
            }
        }
        
        if ($found) {
            return $this->write($collection, $data);
        }
        
        return false;
    }
    
    /**
     * 删除记录
     */
    public function delete($collection, $id) {
        $data = $this->read($collection);
        $newData = array_values(array_filter($data, function($item) use ($id) {
            return !isset($item['id']) || $item['id'] !== $id;
        }));
        
        if (count($newData) < count($data)) {
            return $this->write($collection, $newData);
        }
        
        return false;
    }
    
    /**
     * 条件查询
     */
    public function find($collection, $conditions = [], $options = []) {
        $data = $this->read($collection);
        
        // 过滤
        if (!empty($conditions)) {
            $data = array_filter($data, function($item) use ($conditions) {
                foreach ($conditions as $field => $value) {
                    if (!isset($item[$field]) || $item[$field] !== $value) {
                        return false;
                    }
                }
                return true;
            });
        }
        
        // 排序
        if (isset($options['orderBy'])) {
            $field = $options['orderBy'];
            $order = $options['order'] ?? 'asc';
            usort($data, function($a, $b) use ($field, $order) {
                $aVal = $a[$field] ?? '';
                $bVal = $b[$field] ?? '';
                $result = strcmp($aVal, $bVal);
                return $order === 'desc' ? -$result : $result;
            });
        }
        
        // 分页
        if (isset($options['limit'])) {
            $offset = $options['offset'] ?? 0;
            $data = array_slice(array_values($data), $offset, $options['limit']);
        }
        
        return array_values($data);
    }
    
    /**
     * 统计数量
     */
    public function count($collection, $conditions = []) {
        $data = $this->find($collection, $conditions);
        return count($data);
    }
}
