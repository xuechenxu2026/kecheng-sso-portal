# 开发日志 / Development Log

> 科城信息统一登录门户 / Kecheng SSO Portal
> 作者 / Author：科城信息 / Kecheng Information · QQ：2878979481

---

## 2026-12-07 — 项目初始化 / Project Initialization

**需求 / Requirement**
基于 FastAdmin 搭建统一登录门户，支持多业务站点通过 HTTPS API 接入，前后端同域部署。
Build a unified login portal on FastAdmin, supporting multi-site HTTPS API integration with co-deployed frontend and backend.

**实现 / Implementation**
- 设计 `ssoapi` 独立模块，避免覆盖 FastAdmin 原生 `api`；定义统一响应结构与业务异常。
- 实现 Redis 票据（120 秒一次性）、访问令牌、刷新令牌、HMAC-SHA256 应用签名。
- 完成 React + Ant Design 前台与 FastAdmin 后台管理界面。
- 产出 `database/install.sql`、`docs/API.md`、`docs/DEPLOY.md` 与 PHP SDK。

**验证 / Validation**
- 登录、注册、令牌换取与业务站回调端到端通过。

---

## 2026-12-08 — 确认登录与退出分离 / Consent Login and Logout Separation

**需求 / Requirement**
已登录门户用户访问业务系统时不得静默授权，必须人工点击「确认登录」；业务系统退出不能影响门户登录态。
Signed-in users must explicitly confirm before authorizing a business system; site logout must not affect the portal session.

**实现 / Implementation**
- `Service::createConsent()` / `consumeConsent()`：一次性确认令牌，强绑定 `sid / user_id / app_id / redirect_uri / state`，默认 TTL 300 秒并加兜底。
- `frontend/src/pages/Confirm.jsx`：确认登录页；`Login.jsx` 检测到已登录时跳转 `/confirm` 而非静默授权。
- `Oauth::authorize()` 强制消费确认令牌，防绕过、防重放。
- Demo 与可道云退出逻辑改为仅清本站会话，门户 `/logout` 仍为全局登出。

**验证 / Validation**
- `tests/test_confirm_flow.py` 18/18 通过；`tests/test_kodbox_confirm.py` 7/7 通过。

---

## 2026-12-09（上午）— 邮箱验证能力 / Email Verification Capability

**需求 / Requirement**
增加找回密码功能，使用企业邮箱发送验证码；邮箱账号密码后台可配置；注册必须填写邮箱并验证真实性。
Add password recovery via corporate email verification codes; make mail credentials admin-configurable; require and verify email at registration.

**实现 / Implementation**
- 新增 `Verify\Email` 驱动与工厂，使用 `Tx\Mailer` 走 `smtp.exmail.qq.com:465 SSL`。
- `Service::mailConfig()` 优先读 `fa_config` 中的 `sso_mail_*`，文件配置兜底。
- 新增 `Ssosetting` 后台邮件设置页，密码脱敏显示，留空保留原值，支持测试发信。
- 找回密码：发送验证码 → 校验并重置 → 调用 `logoutUser()` 撤销全部会话与令牌。
- 注册：新增邮箱与验证码字段；密码规则 8-32 位、含大小写、不得与账号相同。
- 邮箱唯一由应用层 `checkEmailUnique()` 校验，数据库唯一索引改为普通索引，为多邮箱扩展留空间。
- 后台 `Ssouser` 增加邮箱列、改邮箱、重置密码。

**验证 / Validation**
- `tests/test_forgot_password.php`、`test_user_rules.php`、`test_forgot_ui.py` 全部通过。

---

## 2026-12-09（中午）— 注册弹窗验证 / Registration Modal Verification

**需求 / Requirement**
注册页验证码字段占用容器高度、与其他页面视觉割裂；改为点击注册后弹窗验证。
The verification field increased the form height and looked inconsistent with other pages; move verification into a modal triggered by registration.

**实现 / Implementation**
- `Register.jsx` 主表单移除邮箱与验证码字段；点击注册先校验主表单，再打开验证弹窗。
- 弹窗内填写邮箱、获取验证码（60 秒倒计时/重发）、填写验证码并确认注册。
- `RegisterLayout` 支持数值型 `offsetForm`；校准后登录/注册/找回三页卡片顶部均位于 y≈198。

**验证 / Validation**
- `tests/test_register_modal.py` 全部通过；修复测试脚本 Redis 清理库号（db 2 → db 0）。

---

## 2026-12-09（下午）— 账号或邮箱找回 / Recovery by Username or Email

**需求 / Requirement**
找回密码支持填写账号或邮箱其中一个；账号/邮箱不存在时明确提示；账号存在但未绑定邮箱时提示联系管理员。
Password recovery accepts either username or email; clearly report non-existent accounts/emails; prompt to contact admin when the account exists but has no bound email.

**实现 / Implementation**
- `Service::resolveResetAccount()`：含 `@` 按邮箱查找，否则按账号查找；新增错误码 1513 / 1514。
- `Oauth::forgot()` 接收 `account`（兼容旧 `email` 参数），返回实际接收邮箱。
- `Forgot.jsx` 第一步改为单输入框，步骤名改为「验证身份」，重发使用邮箱。

**验证 / Validation**
- 后端 16/16 通过，前端交互测试全部通过，注册流程回归通过。

---

## 2026-12-09（晚）— 注释规范与文档体系 / Code Headers and Documentation

**需求 / Requirement**
自研文件统一添加项目注释头；补齐总文档与开发日志，说明基于 FastAdmin、自研文件及职责；文档中英双语。
Add standard project headers to custom code files; provide a master document and development log describing the FastAdmin base, custom files and their roles; documentation in both Chinese and English.

**实现 / Implementation**
- 为 36 个核心代码文件添加文件头注释：Project（项目名 + 中英文件职责）、Author、QQ。
- 重写 `README.md` 为中英双语总文档，含架构、功能、自研文件清单、快速开始与测试。
- 新增本开发日志 `DEVELOPMENT_LOG.md`。
- 完善 `docs/API.md`、`docs/DEPLOY.md`、`database/redis.md` 为中英双语。

**验证 / Validation**
- 注释格式抽查通过；前端构建与自动化测试回归通过；压缩包重新打包校验。

---

## 附：错误码速查 / Error Code Quick Reference

| 码 / Code | 含义 / Meaning |
| --- | --- |
| 1501-1512 | 参数、账号、邮箱、验证码、邮件配置相关错误 / Parameter, account, email, code and mail configuration errors |
| 1513 | 账号或邮箱不存在 / Username or email does not exist |
| 1514 | 账号未绑定邮箱，请联系管理员 / Account has no bound email, contact administrator |
