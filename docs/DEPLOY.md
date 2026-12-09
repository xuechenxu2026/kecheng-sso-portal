# 部署说明 / Deployment Guide

## 1. 环境要求 / Requirements

- PHP 7.4+（推荐 8.0+），phpredis、curl、mbstring 扩展 / PHP 7.4+ with phpredis, curl, mbstring
- MySQL 5.7+ / MariaDB 10.2+
- Redis 5.0+
- FastAdmin 1.x（ThinkPHP 5.x）已正常安装 / An installed FastAdmin 1.x
- Node.js 18+（仅构建前端时需要）/ Node.js 18+ for frontend build only

## 2. 后端部署 / Backend Deployment

1. 将 `backend/application/ssoapi`、`backend/application/admin/controller`、`backend/application/admin/view`、`backend/application/common/model`、`backend/application/extra/sso.php` 复制到 FastAdmin 对应目录。**不要覆盖 FastAdmin 自带的 `application/api`**；Web 服务器需把 `/api/xxx` 重写到 `index.php?s=/ssoapi/xxx`。
   Copy backend files into the matching FastAdmin directories. Do **not** overwrite the built-in `application/api`; rewrite `/api/xxx` to `index.php?s=/ssoapi/xxx`.
2. 将 `backend/extend/sso/` 复制到 FastAdmin 的 `extend/` 下。
   Copy `backend/extend/sso/` into FastAdmin's `extend/`.
3. 导入数据库：`mysql -u root -p dbname < database/install.sql`；旧环境执行 `database/menu_patch.sql`。
   Import the SQL; run the menu patch for existing installs.
4. 在 `.env` 配置 Redis：
   Configure Redis in `.env`:
   ```
   REDIS_HOST=127.0.0.1
   REDIS_PORT=6379
   REDIS_PASSWORD=
   REDIS_DB=0
   ```
5. 确认后台出现「统一登录」菜单；首次使用请修改示例应用密钥或删除示例应用。
   Confirm the admin menu appears; change or remove the sample app secret.
6. 进入后台「统一登录 → 邮件设置」，填写 SMTP 主机、端口、加密方式、账号与授权码，点击「测试发送」验证。
   In admin, open "SSO → Mail Settings", fill in SMTP credentials and test sending.

## 3. 前端部署 / Frontend Deployment

```bash
cd frontend
cp .env.example .env
npm install
npm run build
```

将 `dist/` 内所有文件复制到 FastAdmin 的 `public/` 目录，与 `index.php` 同级。前端与 API 同域：`/login`、`/register` 等走前端路由，`/api/xxx` 重写到 `ssoapi` 模块。无需单独部署前端，也无需配置跨域。
Copy `dist/` into FastAdmin's `public/`. Frontend and API share one domain; no separate frontend deployment or CORS setup is required.

本地开发可用 `npm run dev`，Vite 会把 `/api` 代理到 `VITE_PROXY_TARGET`。
For local development, Vite proxies `/api` to `VITE_PROXY_TARGET`.

## 4. Web 服务器配置 / Web Server Configuration

`deploy/nginx.example.conf` 与 `deploy/apache.htaccess.example` 均为**单一站点根目录**配置，根目录指向 FastAdmin 的 `public/`。要点：
Both examples target a single site root pointing to FastAdmin's `public/`. Key points:

- `/api/xxx` 重写到 `index.php?s=/ssoapi/xxx`，对外接口保持 `/api/xxx`。
  Rewrite `/api/xxx` internally while keeping the public URL unchanged.
- 其余路径先找静态文件，找不到回退 `index.html`（SPA 路由）。
  Serve static files first, then fall back to `index.html` for SPA routes.
- 必须启用 HTTPS，门户 Cookie 带 `Secure` 属性。
  HTTPS is mandatory; portal cookies carry the `Secure` flag.

## 5. 业务站点接入 / Site Integration

1. 后台创建应用，登记回调地址（精确匹配，含协议、域名、路径）和登出通知地址。
   Register the app with exact callback and logout notification URLs.
2. 复制 `sdk/php/src/SsoClient.php` 到业务站，按 `sdk/php/example/config.php` 填写配置。
   Copy the SDK and fill in the config.
3. 部署四个入口：`index.php`（检查会话）、`callback.php`（验票建会话）、`logout.php`（**仅清本站会话**）、`notify.php`（接收登出回调）。
   Deploy four entry pages; note that `logout.php` clears only the local session.
4. 业务站自己的权限仍在本地维护，门户只回答"你是谁"。
   The site keeps its own authorization; the portal only answers "who you are".

## 6. 安全清单 / Security Checklist

- 全站 HTTPS，密钥不要提交 Git / Enforce HTTPS; never commit secrets
- 定期轮换应用密钥并同步各站 / Rotate app secrets regularly
- Redis 不要对公网开放 / Do not expose Redis publicly
- 登录失败 5 次锁定 15 分钟；接口按应用/IP 限流 / Failure lockout and rate limiting
- 密码规则 8-32 位含大小写且不等于账号 / Password complexity rules
- 邮件授权码只在后台配置，页面脱敏显示 / Mail credentials are admin-only and masked
- 确认令牌一次性且绑定会话，防止静默授权 / Consent tokens are one-time and session-bound

## 7. 本地演示环境 / Local Demo

双击 `start-local.bat` 启动 Nginx 8088/8089、PHP-CGI 20086/20087、Redis 6379。
Run `start-local.bat` to start the local demo environment.

- 门户 / Portal: `http://127.0.0.1:8088/`
- 后台 / Admin: `http://127.0.0.1:8088/UWiGjIJxuE.php`
- 业务站 / Demo site: `http://127.0.0.1:8089/`
