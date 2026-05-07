<?php
/**
 * 轻量级路由器类
 * 支持RESTful路由和参数捕获
 */

class Router {
    private $routes = [];
    private $logger;
    
    public function __construct() {
        $this->logger = Logger::getInstance();
    }
    
    /**
     * 注册GET路由
     */
    public function get($path, $handler) {
        $this->addRoute('GET', $path, $handler);
    }
    
    /**
     * 注册POST路由
     */
    public function post($path, $handler) {
        $this->addRoute('POST', $path, $handler);
    }
    
    /**
     * 注册PUT路由
     */
    public function put($path, $handler) {
        $this->addRoute('PUT', $path, $handler);
    }
    
    /**
     * 注册DELETE路由
     */
    public function delete($path, $handler) {
        $this->addRoute('DELETE', $path, $handler);
    }
    
    /**
     * 添加路由
     */
    private function addRoute($method, $path, $handler) {
        // 转换路径参数为正则表达式
        $pattern = preg_replace('/\{([^}]+)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';
        
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'pattern' => $pattern,
            'handler' => $handler
        ];
    }
    
    /**
     * 处理CORS预检请求
     */
    private function handleCors() {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: ' . implode(', ', CORS_ALLOWED_METHODS));
        header('Access-Control-Allow-Headers: ' . implode(', ', CORS_ALLOWED_HEADERS));
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400');
        
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
    
    /**
     * 获取请求体数据
     */
    private function getRequestBody() {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (strpos($contentType, 'application/json') !== false) {
            $body = file_get_contents('php://input');
            return json_decode($body, true) ?? [];
        }
        
        if (strpos($contentType, 'multipart/form-data') !== false) {
            return $_POST;
        }
        
        return $_POST;
    }
    
    /**
     * 分发请求
     */
    public function dispatch() {
        $startTime = microtime(true);
        
        // 处理CORS
        $this->handleCors();
        
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // 移除/api前缀
        $uri = preg_replace('#^/api#', '', $uri);
        if (empty($uri)) {
            $uri = '/';
        }
        
        $this->logger->logRequest($method, $uri, $_SESSION['user_id'] ?? null);
        
        // 查找匹配的路由
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            
            if (preg_match($route['pattern'], $uri, $matches)) {
                // 提取命名参数
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                // 获取请求体
                $body = $this->getRequestBody();
                
                // 构建请求对象
                $request = [
                    'params' => $params,
                    'body' => $body,
                    'query' => $_GET,
                    'files' => $_FILES
                ];
                
                try {
                    // 调用处理器
                    $handler = $route['handler'];
                    if (is_array($handler)) {
                        [$controller, $action] = $handler;
                        $result = $controller->$action($request);
                    } else {
                        $result = $handler($request);
                    }
                    
                    $duration = round((microtime(true) - $startTime) * 1000, 2);
                    $this->logger->logResponse(http_response_code(), $duration);
                    
                    return $result;
                } catch (Exception $e) {
                    $this->logger->error("路由处理异常: " . $e->getMessage(), [
                        'uri' => $uri,
                        'trace' => $e->getTraceAsString()
                    ]);
                    errorResponse('服务器内部错误', 500);
                }
            }
        }
        
        // 未找到路由
        $this->logger->warning("路由未找到", ['method' => $method, 'uri' => $uri]);
        errorResponse('接口不存在', 404);
    }
}
