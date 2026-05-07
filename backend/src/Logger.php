<?php
/**
 * 日志服务类
 * 提供结构化日志记录功能
 */

class Logger {
    private static $instance = null;
    private $logFile;
    
    private function __construct() {
        $this->logFile = LOG_DIR . '/app_' . date('Y-m-d') . '.log';
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 记录日志
     */
    private function log($level, $levelName, $message, $context = []) {
        if ($level < CURRENT_LOG_LEVEL) {
            return;
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logLine = "[{$timestamp}] [{$levelName}] {$message}{$contextStr}" . PHP_EOL;
        
        // 同时输出到标准错误（用于Docker日志）
        error_log(trim($logLine));
        
        // 写入日志文件
        file_put_contents($this->logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * 调试日志
     */
    public function debug($message, $context = []) {
        $this->log(LOG_LEVEL_DEBUG, 'DEBUG', $message, $context);
    }
    
    /**
     * 信息日志
     */
    public function info($message, $context = []) {
        $this->log(LOG_LEVEL_INFO, 'INFO', $message, $context);
    }
    
    /**
     * 警告日志
     */
    public function warning($message, $context = []) {
        $this->log(LOG_LEVEL_WARNING, 'WARNING', $message, $context);
    }
    
    /**
     * 错误日志
     */
    public function error($message, $context = []) {
        $this->log(LOG_LEVEL_ERROR, 'ERROR', $message, $context);
    }
    
    /**
     * 记录API请求
     */
    public function logRequest($method, $uri, $userId = null) {
        $this->info("API请求: {$method} {$uri}", [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_id' => $userId
        ]);
    }
    
    /**
     * 记录API响应
     */
    public function logResponse($statusCode, $duration = null) {
        $this->debug("API响应: {$statusCode}", [
            'duration_ms' => $duration
        ]);
    }
}
