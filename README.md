# 📷 图片直播平台

> **实时分享精彩瞬间** —— 一个现代化的图片直播管理系统

## 📋 项目摘要

图片直播平台是一个商业级的实时图片分享系统，专为活动直播、婚礼现场、会议展览等场景设计。平台支持多角色用户管理、直播间创建与管理、图片实时上传与展示，采用轻量级JSON文件存储，无需数据库依赖。

---

## 🏗️ 系统架构（单容器部署）

```mermaid
graph TB
    subgraph 用户端
        A[普通用户] --> D[浏览直播间]
        B[主播] --> E[创建/管理直播间]
        C[管理员] --> F[Dashboard后台]
    end
    
    subgraph Web服务 - 端口3000
        G[Nginx静态服务]
        H[HTML/CSS/JS SPA]
        I[PHP-FPM]
        J[RESTful API]
        K[JsonStorage]
    end
    
    subgraph 数据存储
        L[(users.json)]
        M[(rooms.json)]
        N[(uploads/)]
    end
    
    D & E & F --> G --> H
    H -->|同源 /api| I --> J --> K
    K --> L & M & N
```

---

## 🛠 技术栈

| 层级 | 技术 | 端口 |
|------|------|------|
| **Web** | HTML5 + CSS3 + Vanilla JavaScript (SPA) | **3000** |
| **Backend** | PHP 8.2 + PHP-FPM + Nginx | **3000/api** |
| **Storage** | JSON 文件存储 (无数据库) | - |
| **Container** | 单 Dockerfile | - |

---

## 🚀 快速启动 (Docker)

### 前提条件
- 确保已安装 [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- Docker Desktop 已启动运行

### 启动步骤

1. **在交付目录执行构建**：
   ```bash
   docker build -t image-live-921 .
   ```

2. **启动容器**：
   ```bash
   docker run --rm -p 3000:3000 image-live-921
   ```

3. **访问应用**：
   - 🌐 **前端地址**：http://localhost:3000
   - 🔧 **后端API**：http://localhost:3000/api
   - 📊 **管理后台**：http://localhost:3000/#/dashboard

> 💡 prompt中要求只需要用json保存数据，因此采用PHP-FPM + Nginx + JSON文件存储的轻量部署方式

---

## 🧪 测试账号

| 用户名 | 密码 | 角色 | 权限说明 |
|--------|------|------|----------|
| **admin** | 123456 | 管理员 | 可访问Dashboard、管理所有用户和直播间 |
| **broadcaster1** | 123456 | 主播 | 可创建直播间、上传管理自己的图片 |
| **user1** | 123456 | 普通用户 | 可浏览直播间和图片 |

---

## 📱 功能介绍

### 👥 用户角色与权限

| 功能 | 普通用户 | 主播 | 管理员 |
|------|:--------:|:----:|:------:|
| 浏览直播间/图片 | ✅ | ✅ | ✅ |
| 创建直播间 (主页面"+"按钮) | ❌ | ✅ | ✅ |
| 管理自己的直播间 | ❌ | ✅ | ✅ |
| 上传/删除自己直播间的图片 | ❌ | ✅ | ✅ |
| 管理所有直播间 | ❌ | ❌ | ✅ |
| 访问 /dashboard 后台 | ❌ | ❌ | ✅ |
| 创建/管理用户 | ❌ | ❌ | ✅ |

### 🖼️ 核心功能

1. **直播间管理**
   - 创建/编辑/删除直播间
   - 设置直播间状态（进行中/已结束）
   - 直播间封面和描述

2. **图片管理**
   - 单张/批量上传图片
   - 支持拖拽上传
   - 图片预览和删除
   - 支持 JPG/PNG/GIF/WebP 格式

3. **管理后台 (/dashboard)**
   - 数据统计概览
   - 用户管理（创建/编辑/删除）
   - 直播间全局管理

---

## 📂 项目结构

```
图片直播程序921/
├── README.md               # 项目文档
├── frontend/               # 原始前端静态资源
│   ├── index.html          # SPA入口
│   ├── css/style.css       # 样式文件
│   └── js/                 # JavaScript模块
│       ├── api.js          # API封装
│       ├── components.js   # UI组件库
│       └── app.js          # 主应用逻辑
└── backend/                # 后端服务与单容器入口资源
    ├── nginx.conf          # 单容器 Nginx 配置
    ├── scripts/            # 初始化脚本
    │   └── init_data.php   # 密码修复与数据初始化
    ├── data/               # JSON数据存储 (持久化)
    │   ├── users.json
    │   └── rooms.json
    ├── public/             # 公开访问目录
    │   ├── api.php         # API入口
    │   └── uploads/        # 上传图片 (持久化)
    └── src/                # PHP后端源码
        ├── config.php      # 配置文件（含CORS）
        ├── Router.php      # 路由类
        ├── Auth.php        # 认证类
        ├── Logger.php      # 日志类
        ├── JsonStorage.php # JSON存储类
        ├── controllers/    # 控制器
        └── validators/     # 数据校验
```

---

## 🔧 专业工程实践

### 1. 单容器同源架构
- 页面：Nginx静态服务，端口3000
- 接口：同源 `/api` 路由转发到 PHP-FPM
- 上传资源：同源 `/uploads` 访问，避免跨域配置漂移

### 2. 日志系统
- 结构化日志输出到 `stdout/stderr`
- 支持 `docker logs` 查看
- 按日期分割日志文件

### 3. 错误处理
- 统一的错误响应格式
- 友好的用户错误提示
- 全局异常捕获

### 4. 数据校验
- 服务端输入验证
- 密码强度校验
- 文件类型和大小校验

### 5. 生产级特性

| 特性 | 状态 |
|------|------|
| 前后端分离 | ✅ |
| 响应式设计 | ✅ |
| 深色主题 | ✅ |
| 数据持久化 | ✅ |
| 模块化架构 | ✅ |
| 安全防护 | ✅ |

---

## 🔒 安全特性

- **密码加密**：使用 BCrypt 算法加密存储，启动时自动校验修复
- **会话管理**：安全的 PHP Session 配置，跨域Cookie支持
- **文件保护**：禁止直接访问 `/data`、`/src`、`/logs` 目录
- **上传验证**：严格的文件类型和大小校验
- **JSON安全**：数据文件不会传输到用户浏览器

---

## ❓ 常见问题

### Q: 端口被占用怎么办？
启动时改宿主机端口映射，例如：
```bash
docker run --rm -p 3001:3000 image-live-921
```

### Q: 数据如何持久化？
数据存储在容器内 `/app/backend/data/` 和 `/app/backend/public/uploads/`。需要持久化时可挂载这两个目录。

### Q: 如何重置数据？
删除 `backend/data/` 目录下的 JSON 文件，重新启动容器即可恢复初始数据。

---

## 📝 版本信息

- **版本**：1.2.0
- **更新日期**：2026-02-09
- **架构**：前后端分离

---

© 2026 图片直播平台 · 实时分享精彩瞬间
