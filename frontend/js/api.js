/**
 * API封装模块
 * 处理所有与后端的HTTP通信
 */

const API = {
    // 单容器同源 API 地址
    baseUrl: '/api',
    
    /**
     * 通用请求方法
     */
    async request(endpoint, options = {}) {
        const url = this.baseUrl + endpoint;
        const config = {
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            },
            credentials: 'same-origin',
            ...options
        };
        
        // 如果是FormData，移除Content-Type让浏览器自动设置
        if (options.body instanceof FormData) {
            delete config.headers['Content-Type'];
        }
        
        try {
            const response = await fetch(url, config);
            const data = await response.json();
            
            if (!response.ok) {
                throw new Error(data.message || '请求失败');
            }
            
            return data;
        } catch (error) {
            if (error.name === 'SyntaxError') {
                throw new Error('服务器响应异常');
            }
            throw error;
        }
    },
    
    /**
     * GET请求
     */
    async get(endpoint, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const url = queryString ? `${endpoint}?${queryString}` : endpoint;
        return this.request(url, { method: 'GET' });
    },
    
    /**
     * POST请求
     */
    async post(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    },
    
    /**
     * PUT请求
     */
    async put(endpoint, data = {}) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },
    
    /**
     * DELETE请求
     */
    async delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    },
    
    /**
     * 上传文件
     */
    async upload(endpoint, formData) {
        return this.request(endpoint, {
            method: 'POST',
            body: formData
        });
    },
    
    // ======== 认证相关 ========
    
    auth: {
        /**
         * 登录
         */
        async login(username, password) {
            return API.post('/auth/login', { username, password });
        },
        
        /**
         * 登出
         */
        async logout() {
            return API.post('/auth/logout');
        },
        
        /**
         * 获取当前用户
         */
        async me() {
            return API.get('/auth/me');
        }
    },
    
    // ======== 用户管理 ========
    
    users: {
        /**
         * 获取用户列表
         */
        async list(params = {}) {
            return API.get('/users', params);
        },
        
        /**
         * 获取单个用户
         */
        async get(id) {
            return API.get(`/users/${id}`);
        },
        
        /**
         * 创建用户
         */
        async create(data) {
            return API.post('/users', data);
        },
        
        /**
         * 更新用户
         */
        async update(id, data) {
            return API.put(`/users/${id}`, data);
        },
        
        /**
         * 删除用户
         */
        async delete(id) {
            return API.delete(`/users/${id}`);
        },
        
        /**
         * 获取用户统计
         */
        async stats() {
            return API.get('/users/stats');
        }
    },
    
    // ======== 直播间管理 ========
    
    rooms: {
        /**
         * 获取直播间列表
         */
        async list(params = {}) {
            return API.get('/rooms', params);
        },
        
        /**
         * 获取单个直播间
         */
        async get(id) {
            return API.get(`/rooms/${id}`);
        },
        
        /**
         * 创建直播间
         */
        async create(data) {
            return API.post('/rooms', data);
        },
        
        /**
         * 更新直播间
         */
        async update(id, data) {
            return API.put(`/rooms/${id}`, data);
        },
        
        /**
         * 删除直播间
         */
        async delete(id) {
            return API.delete(`/rooms/${id}`);
        },
        
        /**
         * 获取直播间统计
         */
        async stats() {
            return API.get('/rooms/stats');
        }
    },
    
    // ======== 图片管理 ========
    
    images: {
        /**
         * 获取直播间图片列表
         */
        async list(roomId) {
            return API.get(`/rooms/${roomId}/images`);
        },
        
        /**
         * 上传图片
         */
        async upload(roomId, file) {
            const formData = new FormData();
            formData.append('image', file);
            return API.upload(`/rooms/${roomId}/images`, formData);
        },
        
        /**
         * 批量上传图片
         */
        async batchUpload(roomId, files) {
            const formData = new FormData();
            for (let i = 0; i < files.length; i++) {
                formData.append('images[]', files[i]);
            }
            return API.upload(`/rooms/${roomId}/images/batch`, formData);
        },
        
        /**
         * 删除图片
         */
        async delete(roomId, imageId) {
            return API.delete(`/rooms/${roomId}/images/${imageId}`);
        }
    }
};

// 导出到全局
window.API = API;
