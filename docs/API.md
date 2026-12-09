# 统一登录 API 文档 / SSO API Reference

Base URL：`https://sso.example.com/api`

所有响应均为 JSON：`{ "code": 0, "msg": "ok", "time": 1234567890, "data": {...} }`。`code=0` 为成功，非 0 为失败，详情见 `msg`。
All responses are JSON in this format; `code=0` means success, otherwise see `msg`.

---

## 一、面向浏览器的接口 / Browser-facing APIs

### GET /oauth/app
校验应用并获取站点名称。参数：`app_id`。
Validate the application and return its display name.

### GET /oauth/session
查询门户当前登录状态，依赖 Cookie `sso_sid`。返回：`{ "logged_in": true, "user": {...} }`。
Query the portal login state using cookie `sso_sid`.

### POST /oauth/login
账号密码登录。参数：`username`、`password`、`app_id`、`redirect_uri`（须在白名单）、`state`、`remember`。成功返回 `data.redirect_url`。
Password login. Returns `data.redirect_url` on success.

### POST /oauth/consent
签发一次性确认令牌。参数：`app_id`、`redirect_uri`、`state`。返回应用名称、用户信息与 `consent_token`。
Issue a one-time consent token bound to the current session.

### POST /oauth/authorize
人工确认授权。参数：`app_id`、`redirect_uri`、`state`、`consent_token`。返回 `redirect_url`。**必须携带有效确认令牌**，不能静默授权。
Consent-based authorization. A valid `consent_token` is mandatory; silent authorization is not allowed.

### POST /oauth/switchAccount
切换账号：仅清除当前门户会话并跳转登录页。
Switch account: clears only the current portal session.

### POST /oauth/register
注册。参数：`username`（3-32 位字母数字下划线）、`password`（8-32 位，含大小写，不得等于账号）、`nickname`（选填）、`email`、`code`（邮箱验证码）。
Registration with email verification code and password complexity rules.

### POST /oauth/sendCode
发送邮箱验证码。参数：`email`、`scene`（`register` / `reset`）。注册场景要求邮箱未被占用，重置场景要求邮箱已绑定账号。
Send an email verification code for registration or password reset.

### POST /oauth/forgot
找回密码第一步。参数：`account`（**账号或邮箱二选一**，含 `@` 按邮箱处理）。成功返回 `data.email`（实际接收邮箱）。
Step one of password recovery. Accepts a username or email; returns the actual receiving email.

错误码：`1513` 账号或邮箱不存在；`1514` 账号存在但未绑定邮箱，请联系管理员。
Error codes: `1513` username/email not found; `1514` account exists but has no bound email.

### POST /oauth/resetPassword
找回密码第二步。参数：`email`（第一步返回）、`code`、`password`。成功后撤销该用户全部会话与令牌。
Step two: verify code and reset password; revokes all sessions and tokens.

### GET /user/profile / POST /user/profile
个人中心。GET 返回用户信息（含 `email`）；POST 可更新 `nickname`、`avatar`、`email`。依赖门户会话。
Profile APIs; POST can update nickname, avatar and bound email.

### POST /user/password
修改密码。参数：`old_password`、`new_password`，新密码同样执行复杂度规则。
Change password with the same complexity rules.

### POST /oauth/logout
门户全局登出。撤销该用户全部令牌与会话，并回调各站点 `logout_url`。
Global sign-out; revokes all tokens/sessions and notifies registered sites.

---

## 二、服务端到服务端接口 / Server-to-Server APIs

以下接口需要应用签名。公共参数 / Common parameters:

| 字段 / Field | 说明 / Description |
| --- | --- |
| app_id | 应用标识 / Application ID |
| app_secret | 应用密钥 / Application secret |
| timestamp | Unix 秒级时间戳，误差不超过 300 秒 / Unix timestamp, within 300s |
| nonce | 随机串 8-64 位，一次性 / One-time random string, 8-64 chars |
| sign | HMAC-SHA256 签名 / HMAC-SHA256 signature |

签名算法：排除 `sign`、`app_secret`、`password`、`_url`、`callback`，去掉数组与 null，按参数名升序拼成 `k1=v1&k2=v2`，以 `app_secret` 为密钥做 `hash_hmac('sha256', ..., app_secret)`，结果小写 hex。PHP SDK 已实现。
Signature algorithm is implemented in the PHP SDK; no manual assembly required.

### POST /oauth/token
票据换令牌。额外字段：`code`、`redirect_uri`。返回 `access_token`、`refresh_token`、`expires_in`、`token_type`、`user_id`。票据 120 秒一次性。
Exchange a one-time ticket (120s) for tokens.

### GET /oauth/userinfo
Header：`Authorization: Bearer <access_token>`。返回用户基础信息，不含密码。
Return basic user info; never returns the password.

### POST /oauth/refresh
刷新令牌。字段：`refresh_token`。旧刷新令牌轮换失效。
Refresh tokens with rotation.

### POST /oauth/introspect
令牌校验。字段：`token`。返回 `{ valid, user_id, expire }`，供业务站兜底判断登出。
Token introspection for site-side logout fallback.

### POST /oauth/logout
应用代用户登出。字段：`user_id`，需应用签名。
Application-initiated sign-out with signature.

---

## 三、登出回调 / Logout Callback

门户全局登出时向应用登记的 `logout_url` POST：`app_id, user_id, timestamp, nonce, sign`。
业务站验签后清理本地会话，PHP SDK 的 `verifyLogoutNotify($_POST)` 已封装。
On global sign-out, the portal POSTs signed data to each site's `logout_url`; the PHP SDK provides `verifyLogoutNotify()`.

---

## 四、错误码 / Error Codes

| 码 / Code | 含义 / Meaning | 码 / Code | 含义 / Meaning |
| --- | --- | --- | --- |
| 1001-1004 | 应用不存在/密钥错误/回调地址/签名 / App errors | 1011-1013 | 限流/失败过多/账号密码错误 / Rate limit, too many failures, bad credentials |
| 1020-1022 | 注册参数错误 / Registration parameter errors | 1101-1104 | 票据无效/已用/不匹配/过期 / Ticket errors |
| 1201-1205 | 令牌无效或过期 / Token errors | 1301-1303 | 登录态/登出参数错误 / Session and logout errors |
| 1401-1402 | 修改密码失败 / Password change errors | 1501-1514 | 邮箱、验证码、密码规则与账号找回相关 / Email, code, password rules and recovery |
| 500 | 服务内部异常 / Internal server error | | |
