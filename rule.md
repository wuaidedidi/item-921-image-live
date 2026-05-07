# 项目开发规范 (Rule.md)

## 1. 技术栈规范

- **前端**：HTML5 + CSS3 + Vanilla JavaScript (无框架依赖)
- **后端**：PHP 8.2 + Nginx
- **数据存储**：纯 JSON 文件存储 (NoSQL风格)，无需 MySQL
- **容器化**：单 Dockerfile

## 2. 端口规范

- **Web服务**：宿主机端口 **3000**
- **后端API**：同源路径 **/api**
- **容器通信**：Nginx 直接转发到本容器 PHP-FPM

## 3. 代码规范

- **命名**：
  - PHP 类名：`PascalCase` (e.g., `RoomController`)
  - PHP 方法/变量：`camelCase` (e.g., `getUser`)
  - JS 变量/函数：`camelCase`
  - CSS 类名：`kebab-case` (e.g., `dashboard-header`)

- **文件结构**：
  - 前端：`frontend/css`, `frontend/js`, `frontend/index.html`
  - 后端：`backend/src`, `backend/public`, `backend/data`

## 4. 安全规范

- **密码**：必须使用 `password_hash` (BCrypt) 加密
- **上传**：必须校验文件类型 (Image only) 和大小 (Server-side)
- **路径**：后端使用绝对 URL 或通过 Nginx 代理处理资源路径
- **鉴权**：Session 基于 Cookie (HttpOnly, SameSite=Lax/None)

## 5. UI/UX 规范

- **响应式**：适配移动端和桌面端
- **主题**：深色模式 (Dark Theme) 为主
- **交互**：操作需有反馈 (Logoasting/Loading/Toast)
