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

## 三、快速开始 / Quick Start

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

## 四、测试 / Testing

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

## 五、联系方式 / Contact

**科城信息 / Kecheng Information** · QQ：2878979481
