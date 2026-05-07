/**
 * 主应用逻辑
 * 处理路由、页面渲染和用户交互
 */

const App = {
    // 当前用户
    currentUser: null,
    
    // 当前路由
    currentRoute: null,
    
    /**
     * 初始化应用
     */
    async init() {
        console.log('[App] 初始化应用...');
        
        // 检查登录状态
        await this.checkAuth();
        
        // 监听路由变化
        window.addEventListener('hashchange', () => this.handleRoute());
        
        // 处理初始路由
        this.handleRoute();
        
        // 隐藏加载动画
        Components.loading.hide();
    },
    
    /**
     * 检查认证状态
     */
    async checkAuth() {
        try {
            const response = await API.auth.me();
            this.currentUser = response.data;
            console.log('[App] 用户已登录:', this.currentUser.username);
        } catch (error) {
            this.currentUser = null;
            console.log('[App] 用户未登录');
        }
    },
    
    /**
     * 处理路由
     */
    handleRoute() {
        const hash = window.location.hash.slice(1) || '/';
        console.log('[App] 路由变化:', hash);
        
        // 解析路由
        const [path, query] = hash.split('?');
        const segments = path.split('/').filter(Boolean);
        
        // 路由匹配
        if (!this.currentUser) {
            // 未登录，显示登录页
            if (path !== '/login') {
                window.location.hash = '#/login';
                return;
            }
            this.renderLogin();
        } else if (path === '/login') {
            // 已登录，跳转首页
            window.location.hash = '#/';
        } else if (segments[0] === 'dashboard') {
            // Dashboard路由
            if (this.currentUser.role !== 'admin') {
                Components.toast.error('需要管理员权限');
                window.location.hash = '#/';
                return;
            }
            this.renderDashboard(segments.slice(1));
        } else if (segments[0] === 'room' && segments[1]) {
            // 直播间详情
            this.renderRoomDetail(segments[1]);
        } else if (segments[0] === 'my-rooms') {
            // 我的直播间
            if (!this.canCreateRoom()) {
                Components.toast.error('需要主播或管理员权限');
                window.location.hash = '#/';
                return;
            }
            this.renderMyRooms();
        } else {
            // 首页
            this.renderHome();
        }
        
        this.currentRoute = path;
    },
    
    /**
     * 检查是否可以创建直播间
     */
    canCreateRoom() {
        return this.currentUser && (this.currentUser.role === 'admin' || this.currentUser.role === 'broadcaster');
    },
    
    /**
     * 渲染登录页
     */
    renderLogin() {
        const app = document.getElementById('app');
        const template = document.getElementById('login-template');
        app.innerHTML = template.innerHTML;
        
        // 绑定登录表单
        const form = document.getElementById('login-form');
        form.onsubmit = async (e) => {
            e.preventDefault();
            
            const username = form.username.value.trim();
            const password = form.password.value;
            
            const btn = form.querySelector('button[type="submit"]');
            const btnText = btn.querySelector('.btn-text');
            const btnLoading = btn.querySelector('.btn-loading');
            
            btn.disabled = true;
            btnText.style.display = 'none';
            btnLoading.style.display = 'inline';
            
            try {
                const response = await API.auth.login(username, password);
                this.currentUser = response.data;
                Components.toast.success('登录成功');
                window.location.hash = '#/';
            } catch (error) {
                Components.toast.error(error.message);
                btn.disabled = false;
                btnText.style.display = 'inline';
                btnLoading.style.display = 'none';
            }
        };
    },
    
    /**
     * 渲染主布局
     */
    renderMainLayout() {
        const app = document.getElementById('app');
        const template = document.getElementById('main-layout-template');
        app.innerHTML = template.innerHTML;
        
        // 更新用户信息
        document.getElementById('nav-username').textContent = this.currentUser.nickname || this.currentUser.username;
        
        // 显示/隐藏创建按钮
        const createBtn = document.getElementById('create-room-btn');
        if (this.canCreateRoom()) {
            createBtn.style.display = 'flex';
            createBtn.onclick = () => this.showCreateRoomModal();
        }
        
        // 显示/隐藏管理菜单
        if (this.currentUser.role === 'admin') {
            document.getElementById('dashboard-link').style.display = 'flex';
        }
        
        if (this.canCreateRoom()) {
            document.getElementById('my-rooms-link').style.display = 'flex';
        }
        
        // 用户菜单下拉
        const userMenu = document.getElementById('user-menu');
        const userAvatarBtn = document.getElementById('user-avatar-btn');
        userAvatarBtn.onclick = (e) => {
            e.stopPropagation();
            userMenu.classList.toggle('open');
        };
        
        document.addEventListener('click', (e) => {
            if (!userMenu.contains(e.target)) {
                userMenu.classList.remove('open');
            }
        });
        
        // 登出
        document.getElementById('logout-btn').onclick = async () => {
            try {
                await API.auth.logout();
                this.currentUser = null;
                window.location.hash = '#/login';
                Components.toast.success('已退出登录');
            } catch (error) {
                Components.toast.error(error.message);
            }
        };
        
        // 搜索
        const searchInput = document.getElementById('search-input');
        let searchTimeout;
        searchInput.oninput = () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                if (this.currentRoute === '/' || this.currentRoute === '') {
                    this.loadRooms({ search: searchInput.value });
                }
            }, 300);
        };
        
        return document.getElementById('main-content');
    },
    
    /**
     * 渲染首页
     */
    async renderHome() {
        const container = this.renderMainLayout();
        const template = document.getElementById('home-template');
        container.innerHTML = template.innerHTML;
        
        // 绑定筛选
        const filterTabs = container.querySelectorAll('.filter-tab');
        filterTabs.forEach(tab => {
            tab.onclick = () => {
                filterTabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                this.loadRooms({ status: tab.dataset.status === 'all' ? '' : tab.dataset.status });
            };
        });
        
        // 加载直播间
        await this.loadRooms();
    },
    
    /**
     * 加载直播间列表
     */
    async loadRooms(params = {}) {
        const grid = document.getElementById('rooms-grid');
        
        try {
            const response = await API.rooms.list(params);
            const rooms = response.data.list;
            
            if (rooms.length === 0) {
                grid.innerHTML = `
                    <div class="empty-state" style="grid-column: 1/-1;">
                        <div class="empty-icon">🏠</div>
                        <p>暂无直播间</p>
                    </div>
                `;
                return;
            }
            
            grid.innerHTML = rooms.map(room => this.renderRoomCard(room)).join('');
            
            // 绑定点击事件
            grid.querySelectorAll('.room-card').forEach(card => {
                card.onclick = () => {
                    window.location.hash = `#/room/${card.dataset.id}`;
                };
            });
        } catch (error) {
            Components.toast.error('加载直播间失败');
            console.error(error);
        }
    },
    
    /**
     * 渲染直播间卡片
     */
    renderRoomCard(room) {
        const statusClass = room.status === 'active' ? '' : 'inactive';
        const statusText = room.status === 'active' ? '进行中' : '已结束';
        const coverHtml = room.cover 
            ? `<img src="${room.cover}" alt="${room.title}">`
            : `<span class="placeholder-icon">📷</span>`;
        
        return `
            <div class="room-card" data-id="${room.id}">
                <div class="room-card-cover">
                    ${coverHtml}
                    <span class="room-status-badge ${statusClass}">${statusText}</span>
                </div>
                <div class="room-card-content">
                    <h3 class="room-card-title">${this.escapeHtml(room.title)}</h3>
                    <div class="room-card-meta">
                        <span class="room-owner">
                            <span>👤</span>
                            ${this.escapeHtml(room.ownerName)}
                        </span>
                        <span class="image-count">
                            <span>🖼️</span>
                            ${room.imageCount || 0}
                        </span>
                    </div>
                </div>
            </div>
        `;
    },
    
    /**
     * 渲染直播间详情
     */
    async renderRoomDetail(roomId) {
        const container = this.renderMainLayout();
        const template = document.getElementById('room-detail-template');
        container.innerHTML = template.innerHTML;
        
        try {
            const response = await API.rooms.get(roomId);
            const room = response.data;
            
            // 填充信息
            document.getElementById('room-title').textContent = room.title;
            document.getElementById('room-owner').textContent = room.ownerName;
            document.getElementById('image-count').textContent = room.imageCount || 0;
            document.getElementById('room-description').textContent = room.description || '暂无描述';
            
            const statusEl = document.getElementById('room-status');
            statusEl.textContent = room.status === 'active' ? '进行中' : '已结束';
            if (room.status !== 'active') {
                statusEl.classList.add('inactive');
            }
            
            // 显示管理按钮
            if (room.canManage) {
                const actionsEl = document.getElementById('room-actions');
                actionsEl.style.display = 'flex';
                
                // 上传按钮
                document.getElementById('upload-btn').onclick = () => this.showUploadModal(roomId);
                
                // 编辑按钮
                document.getElementById('edit-room-btn').onclick = () => this.showEditRoomModal(room);
                
                // 删除按钮
                document.getElementById('delete-room-btn').onclick = async () => {
                    const confirmed = await Components.modal.confirm({
                        title: '删除直播间',
                        message: `确定要删除直播间"${room.title}"吗？此操作不可恢复。`,
                        icon: '🗑️',
                        dangerous: true,
                        confirmText: '删除'
                    });
                    
                    if (confirmed) {
                        try {
                            await API.rooms.delete(roomId);
                            Components.toast.success('直播间已删除');
                            window.location.hash = '#/';
                        } catch (error) {
                            Components.toast.error(error.message);
                        }
                    }
                };
            }
            
            // 加载图片
            await this.loadRoomImages(roomId, room.canManage);
        } catch (error) {
            Components.toast.error('加载直播间失败');
            console.error(error);
        }
    },
    
    /**
     * 加载直播间图片
     */
    async loadRoomImages(roomId, canManage = false) {
        const grid = document.getElementById('images-grid');
        const emptyState = document.getElementById('empty-images');
        
        try {
            const response = await API.images.list(roomId);
            const images = response.data.list;
            
            // 更新图片计数
            document.getElementById('image-count').textContent = images.length;
            
            if (images.length === 0) {
                grid.style.display = 'none';
                emptyState.style.display = 'block';
                return;
            }
            
            grid.style.display = 'grid';
            emptyState.style.display = 'none';
            
            grid.innerHTML = images.map(img => `
                <div class="image-card" data-id="${img.id}">
                    <img src="${img.url}" alt="${this.escapeHtml(img.originalName)}" loading="lazy">
                    ${canManage ? `
                        <div class="image-overlay">
                            <button class="image-delete-btn" data-delete="${img.id}" title="删除">🗑️</button>
                        </div>
                    ` : ''}
                </div>
            `).join('');
            
            // 绑定点击预览
            grid.querySelectorAll('.image-card').forEach(card => {
                card.querySelector('img').onclick = (e) => {
                    if (!e.target.closest('.image-overlay')) {
                        Components.imagePreview.show(card.querySelector('img').src);
                    }
                };
            });
            
            // 绑定删除
            if (canManage) {
                grid.querySelectorAll('[data-delete]').forEach(btn => {
                    btn.onclick = async (e) => {
                        e.stopPropagation();
                        const imageId = btn.dataset.delete;
                        
                        const confirmed = await Components.modal.confirm({
                            title: '删除图片',
                            message: '确定要删除这张图片吗？',
                            icon: '🗑️',
                            dangerous: true,
                            confirmText: '删除'
                        });
                        
                        if (confirmed) {
                            try {
                                await API.images.delete(roomId, imageId);
                                Components.toast.success('图片已删除');
                                this.loadRoomImages(roomId, canManage);
                            } catch (error) {
                                Components.toast.error(error.message);
                            }
                        }
                    };
                });
            }
        } catch (error) {
            Components.toast.error('加载图片失败');
            console.error(error);
        }
    },
    
    /**
     * 渲染我的直播间
     */
    async renderMyRooms() {
        const container = this.renderMainLayout();
        const template = document.getElementById('my-rooms-template');
        container.innerHTML = template.innerHTML;
        
        // 绑定创建按钮
        document.getElementById('create-my-room-btn').onclick = () => this.showCreateRoomModal();
        
        await this.loadMyRooms();
    },
    
    /**
     * 加载我的直播间
     */
    async loadMyRooms() {
        const grid = document.getElementById('my-rooms-grid');
        const emptyState = document.getElementById('empty-my-rooms');
        
        try {
            const response = await API.rooms.list({ mine: 1 });
            const rooms = response.data.list;
            
            if (rooms.length === 0) {
                grid.style.display = 'none';
                emptyState.style.display = 'block';
                
                document.getElementById('create-first-room-btn').onclick = () => this.showCreateRoomModal();
                return;
            }
            
            grid.style.display = 'grid';
            emptyState.style.display = 'none';
            
            grid.innerHTML = rooms.map(room => this.renderRoomCard(room)).join('');
            
            grid.querySelectorAll('.room-card').forEach(card => {
                card.onclick = () => {
                    window.location.hash = `#/room/${card.dataset.id}`;
                };
            });
        } catch (error) {
            Components.toast.error('加载直播间失败');
            console.error(error);
        }
    },
    
    /**
     * 显示创建直播间模态框
     */
    showCreateRoomModal() {
        Components.modal.form({
            title: '创建直播间',
            fields: [
                { name: 'title', label: '直播间标题', placeholder: '请输入标题', required: true },
                { name: 'description', label: '描述', type: 'textarea', placeholder: '请输入描述' }
            ],
            submitText: '创建',
            onSubmit: async (data) => {
                const response = await API.rooms.create(data);
                Components.toast.success('直播间创建成功');
                window.location.hash = `#/room/${response.data.id}`;
            }
        });
    },
    
    /**
     * 显示编辑直播间模态框
     */
    showEditRoomModal(room) {
        Components.modal.form({
            title: '编辑直播间',
            fields: [
                { name: 'title', label: '直播间标题', placeholder: '请输入标题', required: true },
                { name: 'description', label: '描述', type: 'textarea', placeholder: '请输入描述' },
                { 
                    name: 'status', 
                    label: '状态', 
                    type: 'select',
                    options: [
                        { value: 'active', label: '进行中' },
                        { value: 'inactive', label: '已结束' }
                    ]
                }
            ],
            data: room,
            submitText: '保存',
            onSubmit: async (data) => {
                await API.rooms.update(room.id, data);
                Components.toast.success('直播间更新成功');
                this.renderRoomDetail(room.id);
            }
        });
    },
    
    /**
     * 显示上传图片模态框
     */
    showUploadModal(roomId) {
        const modal = Components.modal.show({
            title: '上传图片',
            content: `
                <div class="upload-zone" id="upload-zone">
                    <div class="upload-icon">📤</div>
                    <p class="upload-text">点击或拖拽图片到此区域</p>
                    <p class="upload-hint">支持 JPG、PNG、GIF、WebP 格式，单张最大 10MB</p>
                    <input type="file" id="file-input" class="upload-input" accept="image/*" multiple>
                </div>
                <div id="upload-progress" style="margin-top: 16px;"></div>
            `
        });
        
        const zone = document.getElementById('upload-zone');
        const input = document.getElementById('file-input');
        const progress = document.getElementById('upload-progress');
        
        // 点击上传
        zone.onclick = () => input.click();
        
        // 拖拽上传
        zone.ondragover = (e) => {
            e.preventDefault();
            zone.classList.add('dragover');
        };
        
        zone.ondragleave = () => {
            zone.classList.remove('dragover');
        };
        
        zone.ondrop = async (e) => {
            e.preventDefault();
            zone.classList.remove('dragover');
            const files = Array.from(e.dataTransfer.files).filter(f => f.type.startsWith('image/'));
            if (files.length > 0) {
                await this.uploadFiles(roomId, files, progress, modal);
            }
        };
        
        // 选择文件
        input.onchange = async () => {
            const files = Array.from(input.files);
            if (files.length > 0) {
                await this.uploadFiles(roomId, files, progress, modal);
            }
        };
    },
    
    /**
     * 上传文件
     */
    async uploadFiles(roomId, files, progressEl, modal) {
        progressEl.innerHTML = '<p>上传中...</p>';
        
        let successCount = 0;
        let failCount = 0;
        
        for (const file of files) {
            try {
                await API.images.upload(roomId, file);
                successCount++;
            } catch (error) {
                failCount++;
                console.error('上传失败:', file.name, error);
            }
        }
        
        if (successCount > 0) {
            Components.toast.success(`成功上传 ${successCount} 张图片`);
            this.loadRoomImages(roomId, true);
        }
        
        if (failCount > 0) {
            Components.toast.error(`${failCount} 张图片上传失败`);
        }
        
        modal.close();
    },
    
    // ======== Dashboard相关 ========
    
    /**
     * 渲染Dashboard
     */
    renderDashboard(segments) {
        const app = document.getElementById('app');
        const template = document.getElementById('dashboard-layout-template');
        app.innerHTML = template.innerHTML;
        
        // 绑定登出
        document.getElementById('sidebar-logout-btn').onclick = async () => {
            try {
                await API.auth.logout();
                this.currentUser = null;
                window.location.hash = '#/login';
                Components.toast.success('已退出登录');
            } catch (error) {
                Components.toast.error(error.message);
            }
        };
        
        // 高亮当前菜单
        const page = segments[0] || 'overview';
        document.querySelectorAll('.sidebar-nav .nav-item').forEach(item => {
            item.classList.toggle('active', item.dataset.page === page);
        });
        
        // 加载对应页面
        const container = document.getElementById('dashboard-content');
        const pageTitle = document.getElementById('dashboard-page-title');
        
        switch (page) {
            case 'users':
                pageTitle.textContent = '用户管理';
                this.renderDashboardUsers(container);
                break;
            case 'rooms':
                pageTitle.textContent = '直播间管理';
                this.renderDashboardRooms(container);
                break;
            default:
                pageTitle.textContent = '数据概览';
                this.renderDashboardOverview(container);
        }
    },
    
    /**
     * 渲染Dashboard概览
     */
    async renderDashboardOverview(container) {
        const template = document.getElementById('dashboard-overview-template');
        container.innerHTML = template.innerHTML;
        
        try {
            // 加载用户统计
            const userStats = await API.users.stats();
            document.getElementById('stat-users').textContent = userStats.data.total;
            document.getElementById('stat-admin').textContent = userStats.data.admin;
            document.getElementById('stat-broadcaster').textContent = userStats.data.broadcaster;
            document.getElementById('stat-user').textContent = userStats.data.user;
            
            // 加载直播间统计
            const roomStats = await API.rooms.stats();
            document.getElementById('stat-rooms').textContent = roomStats.data.totalRooms;
            document.getElementById('stat-images').textContent = roomStats.data.totalImages;
            document.getElementById('stat-active').textContent = roomStats.data.activeRooms;
        } catch (error) {
            Components.toast.error('加载统计数据失败');
            console.error(error);
        }
    },
    
    /**
     * 渲染用户管理
     */
    async renderDashboardUsers(container) {
        const template = document.getElementById('dashboard-users-template');
        container.innerHTML = template.innerHTML;
        
        let currentPage = 1;
        let currentRole = '';
        
        const loadUsers = async () => {
            const tbody = document.getElementById('users-table-body');
            const pagination = document.getElementById('users-pagination');
            
            try {
                const response = await API.users.list({ page: currentPage, role: currentRole });
                const { list, pagination: paging } = response.data;
                
                if (list.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);">暂无数据</td></tr>';
                    return;
                }
                
                tbody.innerHTML = list.map(user => {
                    const roleLabels = { admin: '管理员', broadcaster: '主播', user: '普通用户' };
                    const isCurrentUser = user.id === this.currentUser.id;
                    
                    return `
                        <tr>
                            <td>${this.escapeHtml(user.username)}</td>
                            <td>${this.escapeHtml(user.nickname)}</td>
                            <td><span class="role-badge ${user.role}">${roleLabels[user.role]}</span></td>
                            <td>${user.createdAt}</td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn btn-sm btn-outline" data-edit="${user.id}">编辑</button>
                                    ${!isCurrentUser ? `<button class="btn btn-sm btn-danger" data-delete="${user.id}">删除</button>` : ''}
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
                
                // 绑定编辑
                tbody.querySelectorAll('[data-edit]').forEach(btn => {
                    btn.onclick = () => this.showEditUserModal(list.find(u => u.id === btn.dataset.edit), loadUsers);
                });
                
                // 绑定删除
                tbody.querySelectorAll('[data-delete]').forEach(btn => {
                    btn.onclick = async () => {
                        const user = list.find(u => u.id === btn.dataset.delete);
                        const confirmed = await Components.modal.confirm({
                            title: '删除用户',
                            message: `确定要删除用户"${user.username}"吗？`,
                            icon: '🗑️',
                            dangerous: true,
                            confirmText: '删除'
                        });
                        
                        if (confirmed) {
                            try {
                                await API.users.delete(user.id);
                                Components.toast.success('用户已删除');
                                loadUsers();
                            } catch (error) {
                                Components.toast.error(error.message);
                            }
                        }
                    };
                });
                
                // 分页
                Components.pagination.render(pagination, {
                    page: paging.page,
                    totalPages: paging.totalPages,
                    onChange: (page) => {
                        currentPage = page;
                        loadUsers();
                    }
                });
            } catch (error) {
                Components.toast.error('加载用户列表失败');
                console.error(error);
            }
        };
        
        // 角色筛选
        document.getElementById('role-filter').onchange = (e) => {
            currentRole = e.target.value;
            currentPage = 1;
            loadUsers();
        };
        
        // 添加用户
        document.getElementById('add-user-btn').onclick = () => {
            this.showAddUserModal(loadUsers);
        };
        
        await loadUsers();
    },
    
    /**
     * 显示添加用户模态框
     */
    showAddUserModal(callback) {
        Components.modal.form({
            title: '添加用户',
            fields: [
                { name: 'username', label: '用户名', placeholder: '3-20位字母、数字、下划线', required: true },
                { name: 'password', label: '密码', type: 'password', placeholder: '至少6位', required: true },
                { name: 'nickname', label: '昵称', placeholder: '显示名称' },
                {
                    name: 'role',
                    label: '角色',
                    type: 'select',
                    required: true,
                    options: [
                        { value: 'user', label: '普通用户' },
                        { value: 'broadcaster', label: '主播' },
                        { value: 'admin', label: '管理员' }
                    ]
                }
            ],
            submitText: '创建',
            onSubmit: async (data) => {
                await API.users.create(data);
                Components.toast.success('用户创建成功');
                callback();
            }
        });
    },
    
    /**
     * 显示编辑用户模态框
     */
    showEditUserModal(user, callback) {
        const isCurrentUser = user.id === this.currentUser.id;
        
        Components.modal.form({
            title: '编辑用户',
            fields: [
                { name: 'nickname', label: '昵称', placeholder: '显示名称' },
                { name: 'password', label: '新密码', type: 'password', placeholder: '留空则不修改' },
                ...(isCurrentUser ? [] : [{
                    name: 'role',
                    label: '角色',
                    type: 'select',
                    options: [
                        { value: 'user', label: '普通用户' },
                        { value: 'broadcaster', label: '主播' },
                        { value: 'admin', label: '管理员' }
                    ]
                }])
            ],
            data: user,
            submitText: '保存',
            onSubmit: async (data) => {
                // 过滤空密码
                if (!data.password) delete data.password;
                
                await API.users.update(user.id, data);
                Components.toast.success('用户更新成功');
                callback();
            }
        });
    },
    
    /**
     * 渲染直播间管理
     */
    async renderDashboardRooms(container) {
        const template = document.getElementById('dashboard-rooms-template');
        container.innerHTML = template.innerHTML;
        
        let currentPage = 1;
        let currentStatus = '';
        
        const loadRooms = async () => {
            const tbody = document.getElementById('rooms-table-body');
            const pagination = document.getElementById('rooms-pagination');
            
            try {
                const response = await API.rooms.list({ page: currentPage, status: currentStatus });
                const { list, pagination: paging } = response.data;
                
                if (list.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);">暂无数据</td></tr>';
                    return;
                }
                
                tbody.innerHTML = list.map(room => {
                    const statusClass = room.status === 'active' ? 'success' : 'muted';
                    const statusText = room.status === 'active' ? '进行中' : '已结束';
                    
                    return `
                        <tr>
                            <td><a href="#/room/${room.id}" style="color:var(--primary-color);">${this.escapeHtml(room.title)}</a></td>
                            <td>${this.escapeHtml(room.ownerName)}</td>
                            <td>${room.imageCount || 0}</td>
                            <td><span class="role-badge" style="background:var(--${statusClass}-color);color:white;">${statusText}</span></td>
                            <td>${room.createdAt}</td>
                            <td>
                                <div class="action-btns">
                                    <button class="btn btn-sm btn-outline" data-view="${room.id}">查看</button>
                                    <button class="btn btn-sm btn-danger" data-delete="${room.id}">删除</button>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
                
                // 绑定查看
                tbody.querySelectorAll('[data-view]').forEach(btn => {
                    btn.onclick = () => {
                        window.location.hash = `#/room/${btn.dataset.view}`;
                    };
                });
                
                // 绑定删除
                tbody.querySelectorAll('[data-delete]').forEach(btn => {
                    btn.onclick = async () => {
                        const room = list.find(r => r.id === btn.dataset.delete);
                        const confirmed = await Components.modal.confirm({
                            title: '删除直播间',
                            message: `确定要删除直播间"${room.title}"吗？此操作不可恢复。`,
                            icon: '🗑️',
                            dangerous: true,
                            confirmText: '删除'
                        });
                        
                        if (confirmed) {
                            try {
                                await API.rooms.delete(room.id);
                                Components.toast.success('直播间已删除');
                                loadRooms();
                            } catch (error) {
                                Components.toast.error(error.message);
                            }
                        }
                    };
                });
                
                // 分页
                Components.pagination.render(pagination, {
                    page: paging.page,
                    totalPages: paging.totalPages,
                    onChange: (page) => {
                        currentPage = page;
                        loadRooms();
                    }
                });
            } catch (error) {
                Components.toast.error('加载直播间列表失败');
                console.error(error);
            }
        };
        
        // 状态筛选
        document.getElementById('status-filter').onchange = (e) => {
            currentStatus = e.target.value;
            currentPage = 1;
            loadRooms();
        };
        
        // 添加直播间
        document.getElementById('add-room-btn').onclick = () => {
            this.showCreateRoomModal();
        };
        
        await loadRooms();
    },
    
    // ======== 工具方法 ========
    
    /**
     * HTML转义
     */
    escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
};

// 页面加载完成后初始化
document.addEventListener('DOMContentLoaded', () => App.init());
