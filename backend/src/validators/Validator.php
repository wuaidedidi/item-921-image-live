<?php
/**
 * 数据校验器类
 * 提供常用的数据验证功能
 */

class Validator {
    private $errors = [];
    private $data = [];
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    /**
     * 必填字段验证
     */
    public function required($field, $message = null) {
        $value = $this->data[$field] ?? null;
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            $this->errors[$field] = $message ?? "{$field}不能为空";
        }
        return $this;
    }
    
    /**
     * 最小长度验证
     */
    public function minLength($field, $min, $message = null) {
        $value = $this->data[$field] ?? '';
        if (strlen($value) < $min) {
            $this->errors[$field] = $message ?? "{$field}长度不能少于{$min}个字符";
        }
        return $this;
    }
    
    /**
     * 最大长度验证
     */
    public function maxLength($field, $max, $message = null) {
        $value = $this->data[$field] ?? '';
        if (strlen($value) > $max) {
            $this->errors[$field] = $message ?? "{$field}长度不能超过{$max}个字符";
        }
        return $this;
    }
    
    /**
     * 邮箱格式验证
     */
    public function email($field, $message = null) {
        $value = $this->data[$field] ?? '';
        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $message ?? "邮箱格式不正确";
        }
        return $this;
    }
    
    /**
     * 用户名格式验证（字母数字下划线）
     */
    public function username($field, $message = null) {
        $value = $this->data[$field] ?? '';
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $value)) {
            $this->errors[$field] = $message ?? "用户名只能包含字母、数字和下划线，长度3-20位";
        }
        return $this;
    }
    
    /**
     * 枚举值验证
     */
    public function in($field, $allowed, $message = null) {
        $value = $this->data[$field] ?? '';
        if (!in_array($value, $allowed)) {
            $this->errors[$field] = $message ?? "{$field}的值无效";
        }
        return $this;
    }
    
    /**
     * 自定义规则验证
     */
    public function custom($field, $callback, $message = null) {
        $value = $this->data[$field] ?? null;
        if (!$callback($value, $this->data)) {
            $this->errors[$field] = $message ?? "{$field}验证失败";
        }
        return $this;
    }
    
    /**
     * 检查是否验证通过
     */
    public function passes() {
        return empty($this->errors);
    }
    
    /**
     * 检查是否验证失败
     */
    public function fails() {
        return !$this->passes();
    }
    
    /**
     * 获取第一个错误
     */
    public function firstError() {
        return reset($this->errors) ?: null;
    }
    
    /**
     * 获取所有错误
     */
    public function errors() {
        return $this->errors;
    }
    
    /**
     * 验证失败时直接返回错误响应
     */
    public function validate() {
        if ($this->fails()) {
            errorResponse($this->firstError(), 400);
        }
    }
    
    /**
     * 静态创建方法
     */
    public static function make($data) {
        return new self($data);
    }
}
