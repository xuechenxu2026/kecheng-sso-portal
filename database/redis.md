# Redis 键设计与过期策略 / Redis Key Design and Expiration

PHP 使用 phpredis 扩展连接。所有键统一以 `sso:` 开头，便于隔离和清理。
PHP uses the phpredis extension. All keys are prefixed with `sso:` for isolation and easy cleanup.

| 键格式 / Key | 类型 / Type | TTL | 说明 / Description |
| --- | --- | --- | --- |
| `sso:ticket:{code}` | String(JSON) | 120 秒 | 一次性授权票据，验票后立即删除 / One-time ticket, deleted after consumption |
| `sso:token:{access_token}` | String(JSON) | 7200 秒 | 访问令牌 / Access token |
| `sso:refresh:{refresh_token}` | String(JSON) | 30 天 | 刷新令牌，刷新后轮换失效 / Refresh token with rotation |
| `sso:user_tokens:{user_id}` | Set | 随令牌 | 用户全部访问令牌，全局登出批量删除 / All access tokens of a user |
| `sso:user_sessions:{user_id}` | Set | 随会话 | 用户全部门户会话 sid / All portal session IDs |
| `sso:refresh_by_user:{user_id}` | Set | 30 天 | 用户全部刷新令牌 / All refresh tokens of a user |
| `sso:session:{sid}` | String(JSON) | 2 天 / 30 天 | 门户会话；勾选「记住我」为 30 天 / Portal session; 30 days with remember-me |
| `sso:consent:{token}` | String(JSON) | 300 秒 | 一次性确认令牌，绑定 sid/用户/应用/回调/state / One-time consent token bound to session, user, app, redirect and state |
| `sso:fail:{ip}:{username}` | String(整数) | 900 秒 | 登录失败计数，5 次锁定 15 分钟 / Login failure counter |
| `sso:rate:{app_id}:{ip}` | String | 60 秒 | 应用接口限流 / App API rate limit |
| `sso:nonce:{nonce}` | String | 300 秒 | 签名防重放，一次性 / One-time signature nonce |
| `sso:verify:last:{scene}:{md5(email)}` | String(时间戳) | 发送间隔 | 验证码发送间隔限制 / Verification code send interval |
| `sso:verify:ip:{md5(ip)}` | String | 60 秒 | 验证码 IP 限流 / Verification code IP rate limit |
| `sso:logout:user:{user_id}` | String(时间戳) | 长期 | 用户最后登出时间；早于它的令牌/会话失效 / Logout timestamp used to invalidate older tokens |

## 关键约定 / Key Conventions

1. 票据与令牌存 Redis，不使用自包含 JWT，以便门户主动失效，实现「一处登出、处处失效」。
   Tickets and tokens are stored in Redis (not self-contained JWT) so the portal can revoke them at any time.
2. `access_token` 为不透明随机串，用户资料仅通过 `/oauth/userinfo` 获取。
   Access tokens are opaque; user info is only available via `/oauth/userinfo`.
3. 会话 Cookie 仅属于门户域名：`HttpOnly + Secure + SameSite=Lax`，业务站无法读取。
   Session cookies are scoped to the portal domain only.
4. 全局登出顺序：删除会话 → 标记 `sso:logout:user:*` → 删除令牌 → 回调各站点 → 写日志。
   Global logout order: delete session → mark logout timestamp → delete tokens → notify sites → write log.
5. Redis 不可用认证接口返回 503，不降级放行，避免安全旁路。
   If Redis is unavailable, auth APIs return 503 without fallback to fail-open.

> 注意：服务端 Redis 默认使用 **db 0**（`REDIS_DB`）。测试脚本清理键时须连接相同库，否则限流残留会造成误报。
> Note: the server uses Redis **db 0** by default (`REDIS_DB`). Test cleanup scripts must connect to the same DB.
