<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - SSO 配置文件 / SSO Configuration
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


// 统一登录门户配置：可在使用环境变量的部署环境中覆盖
return [
    'redis' => [
        'host'     => \think\Env::get('REDIS_HOST', '127.0.0.1'),
        'port'     => (int)\think\Env::get('REDIS_PORT', '6379'),
        'password' => \think\Env::get('REDIS_PASSWORD', ''),
        'db'       => (int)\think\Env::get('REDIS_DB', '0'),
    ],
    'ticket_ttl'   => 120,       // 授权票据有效期（秒）
    'consent_ttl'  => 300,       // 人工授权确认令牌有效期（秒），一次性使用
    'access_ttl'   => 7200,      // 访问令牌有效期（秒）
    'refresh_ttl'  => 2592000,   // 刷新令牌有效期（秒）
    'session_ttl'  => 172800,    // 门户登录会话有效期（秒）
    'remember_ttl' => 2592000,   // 勾选记住我时的会话有效期（秒）
    'max_fail'     => 5,         // 允许连续登录失败次数
    'fail_ttl'     => 900,       // 失败计数窗口（秒）
    'rate_limit'   => 60,        // 应用接口每分钟请求上限
    'rate_ttl'     => 60,        // 限流窗口（秒）
    'sign_ttl'     => 300,       // 签名时间戳容差（秒）
    'cookie_name'  => 'sso_sid',
    'issuer'       => 'sso-portal',
    // 前端 dev server 的源；生产环境前端与 API 同域时留空即可
    'cors_origins' => array_filter(explode(',', (string)\think\Env::get('SSO_CORS_ORIGINS', 'http://localhost:5173'))),
    // 验证码通道：email 走下方 SMTP 配置发送邮箱验证码
    'verify' => [
        'channel' => \think\Env::get('SSO_VERIFY_CHANNEL', 'email'),
    ],
    'verify_code_ttl'  => 600,       // 验证码有效期（秒）
    'reset_send_interval' => 60,     // 同一邮箱两次发信最小间隔（秒）

    // 邮件服务器配置（腾讯企业邮箱）
    // 账号密码可用环境变量 SSO_MAIL_USER / SSO_MAIL_PASS 覆盖，避免明文写在文件里
    'mail' => [
        'host'         => \think\Env::get('SSO_MAIL_HOST', 'smtp.exmail.qq.com'),
        'port'         => (int)\think\Env::get('SSO_MAIL_PORT', 465),
        'secure'       => \think\Env::get('SSO_MAIL_SECURE', 'ssl'),
        'username'     => \think\Env::get('SSO_MAIL_USER', 'admin@example.com'),
        'password'     => \think\Env::get('SSO_MAIL_PASS', 'YOUR_MAIL_PASSWORD_OR_TOKEN'),
        'from_name'    => \think\Env::get('SSO_MAIL_FROM_NAME', '科城信息统一登录门户'),
        'from_address' => \think\Env::get('SSO_MAIL_FROM', 'admin@example.com'),
        // 收件服务器配置留档；找回密码只需 SMTP 发信，IMAP 暂不使用
        'imap_host'    => 'imap.exmail.qq.com',
        'imap_port'    => 993,
        'imap_secure'  => 'ssl',
    ],
];
