# 科城信息统一登录门户 / Kecheng SSO Portal

> 基于 **FastAdmin（ThinkPHP 5.x）** 二次开发的统一身份认证中心，为多个业务系统提供集中登录、授权确认与账号管理能力。
> A centralized identity and access management portal built on **FastAdmin (ThinkPHP 5.x)**, providing unified login, consent-based authorization, and account management for multiple business systems.

| 项目 / Item | 说明 / Description |
| --- | --- |
| 作者 / Author | 科城信息 / Kecheng Information |
| QQ | 2878979481 |
| 后端 / Backend | FastAdmin 1.x / ThinkPHP 5.x + MySQL + Redis |
| 前端 / Frontend | React 18 + Ant Design 5 + Vite + antd-style |
| 协议 / Protocol | OAuth2 风格授权码流程（含一次性票据与访问令牌）/ OAuth2-style code flow with one-time ticket and access token |

---

## 一、项目概述 / Overview

门户与各业务站点**域名可不同**：业务站通过 HTTPS API 与门户通信，不依赖跨域 Cookie。用户在门户完成登录后，访问业务系统时必须**人工点击「确认登录」**，门户签发一次性票据，业务站用密钥与签名换取访问令牌，建立本站会话。

The portal and business sites may use **different domains**. Sites communicate with the portal over HTTPS APIs without relying on cross-domain cookies. After signing in to the portal, the user must **explicitly click "Confirm Login"** before a one-time ticket is issued; the site then exchanges it with its secret and signature for an access token and creates a local session.

**业务退出与门户退出严格分离**：业务站退出仅清理本站会话，门户 `/logout` 才是全局登出并回调所有已登记站点。

**Site logout and portal logout are strictly separated**: logging out of a business site only clears its local session, while `/logout` on the portal performs a global sign-out and notifies all registered sites.

---

## 二、功能清单 / Features

| 功能 / Feature | 说明 / Description |
| --- | --- |
| 账号密码登录 / Password login | 支持记住我、失败锁定、IP 与应用限流 / Remember-me, failure lockout, IP and app rate limiting |
| 人工确认登录 / Consent login | 已登录用户访问业务系统仍需人工确认，一次性令牌防绕过与重放 / Explicit consent required even for signed-in users; one-time token prevents bypass and replay |
| 注册 / Registration | 邮箱验证码弹窗验证；密码 8-32 位、含大小写、不得与账号相同 / Modal-based email code verification; password 8-32 chars with upper/lower case, not equal to username |
| 找回密码 / Password recovery | 账号或邮箱二选一输入；账号存在但未绑定邮箱时提示联系管理员 / Accepts username or email; prompts to contact admin when the account has no bound email |
| 邮箱验证码 / Email verification | SMTP 驱动，后台可配置，密码脱敏保存，含有效期与发送间隔 / SMTP driver, admin-configurable, masked password, TTL and send interval |
| 个人中心 / Profile | 查看与修改昵称、头像、绑定邮箱、修改密码 / Update nickname, avatar, bound email and password |
| 后台管理 / Admin | 接入站点管理、登录日志、用户管理（邮箱/密码）、邮件设置、邮件测试 / App management, login logs, user management, mail settings and test sending |
| 接入 SDK / SDK | PHP SDK 与四个示例入口，含登出回调验签 / PHP SDK with four example entry pages and signed logout callback |

---

## 三、目录结构与自研文件清单 / Structure and Custom Files

本项目**基于 FastAdmin 原生框架**，以下文件为**自研或大幅改造**，均添加统一文件头注释（Project / Author / QQ）。其余 `vendor/`、`node_modules/`、FastAdmin 原生文件未改动。

This project is **based on the stock FastAdmin framework**. The files listed below are **custom-developed or substantially modified**, each carrying a standard file header (Project / Author / QQ). Files under `vendor/`, `node_modules/`, and untouched FastAdmin core files remain unchanged.

### 3.1 后端核心服务 / Backend core services

| 文件 / File | 作用 / Purpose |
| --- | --- |
| `backend/extend/sso/Service.php` | SSO 核心服务：应用校验、票据/令牌签发与消费、会话、确认令牌、验证码、密码规则、邮箱查找、密码重置 / Core service: app validation, ticket/token issuing and consumption, sessions, consent token, verification codes, password rules, email lookup and reset |
| `backend/extend/sso/Crypto.php` | 密码哈希与校验工具 / Password hashing and verification |
| `backend/extend/sso/Redis.php` | Redis 连接与键值封装 / Redis connection and key-value wrapper |
| `backend/extend/sso/RateLimiter.php` | 基于 Redis 的请求频率限制 / Redis-based request rate limiting |
| `backend/extend/sso/Exception/SsoException.php` | 统一业务异常与错误码 / Unified business exception and error codes |
| `backend/extend/sso/Verify/VerifyInterface.php` | 验证码驱动接口 / Verification driver interface |
| `backend/extend/sso/Verify/Factory.php` | 验证码驱动工厂（email / sms 占位）/ Verification driver factory (email / sms placeholder) |
| `backend/extend/sso/Verify/Email.php` | 邮箱验证码发送驱动，读取后台邮件配置 / Email verification driver reading admin mail settings |
| `backend/extend/sso/Verify/Placeholder.php` | 短信等未启用通道的占位驱动 / Placeholder driver for disabled channels |

### 3.2 后端 API 与后台 / Backend APIs and admin

| 文件 / File | 作用 / Purpose |
| --- | --- |
| `backend/application/ssoapi/controller/Base.php` | API 控制器基类：统一响应、异常捕获、客户端 IP / API base controller: unified response, exception handling, client IP |
| `backend/application/ssoapi/controller/Oauth.php` | OAuth API：登录、注册、确认授权、验证码、找回密码、票据换令牌、用户信息、登出 / OAuth APIs: login, register, consent, codes, recovery, token exchange, userinfo, logout |
| `backend/application/ssoapi/controller/User.php` | 个人中心 API：资料、邮箱绑定、修改密码 / Profile APIs: profile, email binding, password change |
| `backend/application/admin/controller/SsoBase.php` | 后台统一登录模块基类 / Admin module base controller |
| `backend/application/admin/controller/Ssoapp.php` | 接入站点管理 / Registered application management |
| `backend/application/admin/controller/Ssolog.php` | 登录日志查看 / Login log viewer |
| `backend/application/admin/controller/Ssouser.php` | 门户用户管理：查看邮箱、修改邮箱、重置密码 / Portal user management: view/edit email, reset password |
| `backend/application/admin/controller/Ssosetting.php` | 邮件设置与测试发信 / Mail settings and test sending |
| `backend/application/admin/view/ssouser/*.html` | 用户列表、改邮箱、重置密码视图 / User list, email edit and password reset views |
| `backend/application/admin/view/ssosetting/index.html` | 邮件设置表单视图 / Mail settings form view |
| `backend/application/admin/view/ssoapp/*.html` | 接入站点增删改视图 / Application CRUD views |
| `backend/application/admin/view/ssolog/index.html` | 登录日志列表视图 / Login log list view |
| `backend/application/extra/sso.php` | SSO 配置：TTL、验证码、邮件默认值、限流参数 / SSO configuration: TTLs, verification, mail defaults, rate limits |

### 3.3 前端 / Frontend

| 文件 / File | 作用 / Purpose |
| --- | --- |
| `frontend/src/main.jsx` / `App.jsx` | 应用启动与路由注册 / App bootstrap and route registration |
| `frontend/src/api/index.js` | 前端 API 请求封装与错误拦截 / Frontend API client with error interception |
| `frontend/src/theme.js` | Ant Design 主题配置 / Ant Design theme config |
| `frontend/src/utils/params.js` | 授权参数解析与保留 / Auth parameter parsing and propagation |
| `frontend/src/pages/Login.jsx` | 登录页 / Login page |
| `frontend/src/pages/Confirm.jsx` | 确认登录页 / Consent page |
| `frontend/src/pages/Register.jsx` | 注册页（邮箱验证弹窗）/ Registration page with email verification modal |
| `frontend/src/pages/Forgot.jsx` | 找回密码页（账号或邮箱）/ Password recovery page (username or email) |
| `frontend/src/pages/Profile.jsx` | 个人中心页 / Profile page |
| `frontend/src/pages/Logout.jsx` | 退出登录页 / Logout page |
| `frontend/src/components/RegisterLayout.jsx` | 注册/找回页共用布局 / Shared layout for register and recovery |
| `frontend/src/components/ConfirmLayout.jsx` | 确认页布局 / Consent page layout |
| `frontend/src/components/AuthLayout.jsx` | 认证页布局 / Authentication layout |
| `frontend/src/components/BrandLockup.jsx` / `BrandMark.jsx` / `TechIllustration.jsx` | 品牌与插画组件 / Branding and illustration components |
| `frontend/src/styles/global.css` | 全局样式 / Global styles |

### 3.4 数据库、SDK、部署与测试 / Database, SDK, deployment and tests

| 文件 / File | 作用 / Purpose |
| --- | --- |
| `database/install.sql` | 全新安装：SSO 表、后台菜单、示例应用 / Fresh install: SSO tables, admin menu, sample app |
| `database/menu_patch.sql` | 旧环境增量菜单补丁 / Incremental menu patch for existing installs |
| `database/redis.md` | Redis 键设计与说明 / Redis key design and notes |
| `sdk/php/src/SsoClient.php` | PHP 业务站接入 SDK（登录 URL、换票、验签、验票、登出）/ PHP SDK for site integration |
| `sdk/php/example/*.php` | 接入示例：首页、回调、退出、通知、配置 / Integration examples: index, callback, logout, notify, config |
| `deploy/nginx.example.conf` / `apache.htaccess.example` | Web 服务器重写示例 / Web server rewrite examples |
| `deploy/install.php` / `deploy/build/` | 一键安装与预构建产物 / One-click installer and prebuilt artifacts |
| `tests/*.py` / `tests/*.php` | 端到端自动化测试脚本 / End-to-end automated test scripts |
| `docs/API.md` / `docs/DEPLOY.md` / `DEVELOPMENT_LOG.md` | 接口文档、部署文档、开发日志 / API docs, deployment guide, development log |

---

## 四、快速开始 / Quick Start

1. 准备 FastAdmin（ThinkPHP 5.x）环境，PHP 7.4+，安装 `phpredis` 扩展。
   Prepare a FastAdmin (ThinkPHP 5.x) environment with PHP 7.4+ and `phpredis`.
2. 将 `backend/` 内文件复制到 FastAdmin 项目根目录，保持目录结构；`/api/xxx` 重写到 `index.php?s=/ssoapi/xxx`，示例见 `local-nginx/conf/nginx.conf`。
   Copy `backend/` into the FastAdmin project root; rewrite `/api/xxx` to `index.php?s=/ssoapi/xxx`.
3. 导入 `database/install.sql`；旧环境执行 `database/menu_patch.sql`。
   Import `database/install.sql`; run `database/menu_patch.sql` for existing installs.
4. 在 `.env` 配置 `REDIS_HOST`、`REDIS_PORT`、`REDIS_PASSWORD`、`REDIS_DB`。
   Configure Redis in `.env`.
5. 构建前台：`cd frontend && npm install && npm run build`，把 `dist/` 内容复制到 FastAdmin 的 `public/`。
   Build the frontend and copy `dist/` into FastAdmin's `public/`.
6. 后台 → 统一登录 → 接入站点，登记 `app_id`、回调地址与登出通知地址。
   In admin, register each site with `app_id`, callback URL and logout notification URL.
7. 业务站引入 `sdk/php/src/SsoClient.php`，按 `sdk/php/example/` 部署四个入口。
   Integrate the PHP SDK and deploy the four example entry pages.

详见 `docs/DEPLOY.md`。See `docs/DEPLOY.md` for details.

---

## 五、测试 / Testing

| 脚本 / Script | 覆盖 / Coverage |
| --- | --- |
| `tests/test_confirm_flow.py` | 人工确认授权全流程、一次性令牌防重放 / Consent flow and token replay protection |
| `tests/test_kodbox_confirm.py` | 可道云接入与业务退出回归 / Kodbox integration and site logout |
| `tests/test_register_modal.py` | 注册弹窗邮箱验证 / Registration modal email verification |
| `tests/test_forgot_password.php` / `test_forgot_ui.py` | 账号或邮箱找回密码端到端 / Password recovery end-to-end |
| `tests/test_user_rules.php` | 密码规则、邮箱唯一、后台配置与用户管理 / Password rules, email uniqueness, admin config and users |

本地演示环境可通过 `start-local.bat` 启动（Nginx 8088/8089，两个 PHP-CGI 20086/20087，Redis 6379）。
The local demo environment can be started with `start-local.bat`.

---

## 六、联系方式 / Contact

**科城信息 / Kecheng Information** · QQ：2878979481
