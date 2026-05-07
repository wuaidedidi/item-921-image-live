<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="图片直播平台 - 实时分享精彩瞬间">
    <title>图片直播</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+SC:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div id="app">
        <!-- 加载动画 -->
        <div id="loading-overlay" class="loading-overlay">
            <div class="loading-spinner"></div>
        </div>
    </div>

    <!-- Toast 消息容器 -->
    <div id="toast-container"></div>

    <!-- 模态框容器 -->
    <div id="modal-container"></div>

    <!-- 页面模板 -->
    
    <!-- 登录页面模板 -->
    <template id="login-template">
        <div class="login-page">
            <div class="login-bg"></div>
            <div class="login-container glass-card">
                <div class="login-header">
                    <div class="logo-icon">📷</div>
                    <h1>图片直播</h1>
                    <p>实时分享精彩瞬间</p>
                </div>
                <form id="login-form" class="login-form">
                    <div class="form-group">
                        <label for="username">用户名</label>
                        <div class="input-wrapper">
                            <span class="input-icon">👤</span>
                            <input type="text" id="username" name="username" placeholder="请输入用户名" required autocomplete="username">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="password">密码</label>
                        <div class="input-wrapper">
                            <span class="input-icon">🔒</span>
                            <input type="password" id="password" name="password" placeholder="请输入密码" required autocomplete="current-password">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <span class="btn-text">登录</span>
                        <span class="btn-loading" style="display:none;">⏳</span>
                    </button>
                </form>

            </div>
        </div>
    </template>

    <!-- 主布局模板 -->
    <template id="main-layout-template">
        <div class="main-layout">
            <!-- 顶部导航 -->
            <header class="navbar">
                <div class="navbar-content">
                    <a href="#/" class="navbar-brand">
                        <span class="brand-icon">📷</span>
                        <span class="brand-text">图片直播</span>
                    </a>
                    <div class="navbar-search">
                        <input type="text" id="search-input" placeholder="搜索直播间..." class="search-input">
                    </div>
                    <div class="navbar-actions">
                        <button id="create-room-btn" class="btn btn-create" style="display:none;" title="创建直播间">
                            <span class="btn-icon">➕</span>
                        </button>
                        <div class="user-menu" id="user-menu">
                            <button class="user-avatar-btn" id="user-avatar-btn">
                                <span class="avatar">👤</span>
                                <span class="username" id="nav-username">用户</span>
                                <span class="dropdown-arrow">▼</span>
                            </button>
                            <div class="dropdown-menu" id="dropdown-menu">
                                <a href="#/dashboard" class="dropdown-item" id="dashboard-link" style="display:none;">
                                    <span>📊</span> 管理后台
                                </a>
                                <a href="#/my-rooms" class="dropdown-item" id="my-rooms-link" style="display:none;">
                                    <span>🏠</span> 我的直播间
                                </a>
                                <div class="dropdown-divider"></div>
                                <button class="dropdown-item" id="logout-btn">
                                    <span>🚪</span> 退出登录
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- 主内容区 -->
            <main class="main-content" id="main-content">
                <!-- 内容由路由加载 -->
            </main>

            <!-- 页脚 -->
            <footer class="footer">
                <p>© 2026 图片直播平台 · 实时分享精彩瞬间</p>
            </footer>
        </div>
    </template>

    <!-- 首页/直播间列表模板 -->
    <template id="home-template">
        <div class="home-page">
            <section class="hero-section">
                <div class="hero-content">
                    <h1>发现精彩直播</h1>
                    <p>浏览来自主播们的实时图片分享</p>
                </div>
            </section>
            <section class="rooms-section">
                <div class="section-header">
                    <h2>热门直播间</h2>
                    <div class="filter-tabs">
                        <button class="filter-tab active" data-status="all">全部</button>
                        <button class="filter-tab" data-status="active">进行中</button>
                    </div>
                </div>
                <div class="rooms-grid" id="rooms-grid">
                    <!-- 直播间卡片由JS加载 -->
                </div>
                <div class="load-more" id="load-more" style="display:none;">
                    <button class="btn btn-outline">加载更多</button>
                </div>
            </section>
        </div>
    </template>

    <!-- 直播间详情模板 -->
    <template id="room-detail-template">
        <div class="room-detail-page">
            <div class="room-header">
                <div class="room-info">
                    <a href="#/" class="back-btn">← 返回</a>
                    <h1 class="room-title" id="room-title">直播间标题</h1>
                    <p class="room-meta">
                        <span class="owner"><span class="owner-icon">👤</span> <span id="room-owner">主播</span></span>
                        <span class="image-count"><span class="count-icon">🖼️</span> <span id="image-count">0</span> 张图片</span>
                        <span class="room-status" id="room-status">进行中</span>
                    </p>
                    <p class="room-description" id="room-description">直播间描述</p>
                </div>
                <div class="room-actions" id="room-actions" style="display:none;">
                    <button class="btn btn-primary" id="upload-btn">
                        <span>📤</span> 上传图片
                    </button>
                    <button class="btn btn-outline" id="edit-room-btn">
                        <span>✏️</span> 编辑
                    </button>
                    <button class="btn btn-danger" id="delete-room-btn">
                        <span>🗑️</span> 删除
                    </button>
                </div>
            </div>
            <div class="images-section">
                <div class="images-grid" id="images-grid">
                    <!-- 图片由JS加载 -->
                </div>
                <div class="empty-state" id="empty-images" style="display:none;">
                    <div class="empty-icon">🖼️</div>
                    <p>暂无图片</p>
                    <p class="empty-hint">主播正在准备精彩内容...</p>
                </div>
            </div>
        </div>
    </template>

    <!-- 我的直播间模板 -->
    <template id="my-rooms-template">
        <div class="my-rooms-page">
            <div class="page-header">
                <h1>我的直播间</h1>
                <button class="btn btn-primary" id="create-my-room-btn">
                    <span>➕</span> 创建直播间
                </button>
            </div>
            <div class="rooms-grid" id="my-rooms-grid">
                <!-- 直播间卡片由JS加载 -->
            </div>
            <div class="empty-state" id="empty-my-rooms" style="display:none;">
                <div class="empty-icon">🏠</div>
                <p>您还没有创建直播间</p>
                <button class="btn btn-primary" id="create-first-room-btn">创建第一个直播间</button>
            </div>
        </div>
    </template>

    <!-- Dashboard布局模板 -->
    <template id="dashboard-layout-template">
        <div class="dashboard-layout">
            <aside class="dashboard-sidebar">
                <div class="sidebar-header">
                    <a href="#/" class="sidebar-brand">
                        <span class="brand-icon">📷</span>
                        <span class="brand-text">管理后台</span>
                    </a>
                </div>
                <nav class="sidebar-nav">
                    <a href="#/dashboard" class="nav-item" data-page="overview">
                        <span class="nav-icon">📊</span>
                        <span class="nav-text">数据概览</span>
                    </a>
                    <a href="#/dashboard/users" class="nav-item" data-page="users">
                        <span class="nav-icon">👥</span>
                        <span class="nav-text">用户管理</span>
                    </a>
                    <a href="#/dashboard/rooms" class="nav-item" data-page="rooms">
                        <span class="nav-icon">🏠</span>
                        <span class="nav-text">直播间管理</span>
                    </a>
                </nav>
                <div class="sidebar-footer">
                    <a href="#/" class="nav-item">
                        <span class="nav-icon">🏠</span>
                        <span class="nav-text">返回首页</span>
                    </a>
                    <button class="nav-item" id="sidebar-logout-btn">
                        <span class="nav-icon">🚪</span>
                        <span class="nav-text">退出登录</span>
                    </button>
                </div>
            </aside>
            <main class="dashboard-main">
                <header class="dashboard-header">
                    <h1 id="dashboard-page-title">数据概览</h1>
                    <div class="header-actions">
                        <span class="admin-badge">管理员</span>
                    </div>
                </header>
                <div class="dashboard-content" id="dashboard-content">
                    <!-- 内容由路由加载 -->
                </div>
            </main>
        </div>
    </template>

    <!-- Dashboard概览模板 -->
    <template id="dashboard-overview-template">
        <div class="overview-page">
            <div class="stats-grid">
                <div class="stat-card card-gradient-blue">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <div class="stat-value" id="stat-users">0</div>
                        <div class="stat-label">总用户数</div>
                    </div>
                </div>
                <div class="stat-card card-gradient-green">
                    <div class="stat-icon">🏠</div>
                    <div class="stat-info">
                        <div class="stat-value" id="stat-rooms">0</div>
                        <div class="stat-label">直播间数</div>
                    </div>
                </div>
                <div class="stat-card card-gradient-orange">
                    <div class="stat-icon">🖼️</div>
                    <div class="stat-info">
                        <div class="stat-value" id="stat-images">0</div>
                        <div class="stat-label">图片总数</div>
                    </div>
                </div>
                <div class="stat-card card-gradient-purple">
                    <div class="stat-icon">📡</div>
                    <div class="stat-info">
                        <div class="stat-value" id="stat-active">0</div>
                        <div class="stat-label">活跃直播间</div>
                    </div>
                </div>
            </div>
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>用户分布</h3>
                    </div>
                    <div class="card-body">
                        <div class="user-stats">
                            <div class="user-stat-item">
                                <span class="stat-dot admin"></span>
                                <span class="stat-name">管理员</span>
                                <span class="stat-num" id="stat-admin">0</span>
                            </div>
                            <div class="user-stat-item">
                                <span class="stat-dot broadcaster"></span>
                                <span class="stat-name">主播</span>
                                <span class="stat-num" id="stat-broadcaster">0</span>
                            </div>
                            <div class="user-stat-item">
                                <span class="stat-dot user"></span>
                                <span class="stat-name">普通用户</span>
                                <span class="stat-num" id="stat-user">0</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3>快捷操作</h3>
                    </div>
                    <div class="card-body">
                        <div class="quick-actions">
                            <a href="#/dashboard/users" class="quick-action-btn">
                                <span class="action-icon">👤</span>
                                <span>添加用户</span>
                            </a>
                            <a href="#/" class="quick-action-btn">
                                <span class="action-icon">📷</span>
                                <span>查看直播</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>

    <!-- Dashboard用户管理模板 -->
    <template id="dashboard-users-template">
        <div class="users-page">
            <div class="page-toolbar">
                <div class="toolbar-left">
                    <select id="role-filter" class="form-select">
                        <option value="">全部角色</option>
                        <option value="admin">管理员</option>
                        <option value="broadcaster">主播</option>
                        <option value="user">普通用户</option>
                    </select>
                </div>
                <div class="toolbar-right">
                    <button class="btn btn-primary" id="add-user-btn">
                        <span>➕</span> 添加用户
                    </button>
                </div>
            </div>
            <div class="data-table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>用户名</th>
                            <th>昵称</th>
                            <th>角色</th>
                            <th>创建时间</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody id="users-table-body">
                        <!-- 用户数据由JS加载 -->
                    </tbody>
                </table>
            </div>
            <div class="pagination" id="users-pagination">
                <!-- 分页由JS生成 -->
            </div>
        </div>
    </template>

    <!-- Dashboard直播间管理模板 -->
    <template id="dashboard-rooms-template">
        <div class="rooms-manage-page">
            <div class="page-toolbar">
                <div class="toolbar-left">
                    <select id="status-filter" class="form-select">
                        <option value="">全部状态</option>
                        <option value="active">进行中</option>
                        <option value="inactive">已结束</option>
                    </select>
                </div>
                <div class="toolbar-right">
                    <button class="btn btn-primary" id="add-room-btn">
                        <span>➕</span> 创建直播间
                    </button>
                </div>
            </div>
            <div class="data-table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>标题</th>
                            <th>所有者</th>
                            <th>图片数</th>
                            <th>状态</th>
                            <th>创建时间</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody id="rooms-table-body">
                        <!-- 直播间数据由JS加载 -->
                    </tbody>
                </table>
            </div>
            <div class="pagination" id="rooms-pagination">
                <!-- 分页由JS生成 -->
            </div>
        </div>
    </template>

    <!-- 脚本 -->
    <script src="/js/api.js"></script>
    <script src="/js/components.js"></script>
    <script src="/js/app.js"></script>
</body>
</html>
