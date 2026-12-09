<?php

// 门户发起全局登出时回调本站：/sso/notify.php
// 需在后台「接入站点」的 logout_url 中登记此地址。
require_once __DIR__ . '/../src/SsoClient.php';
$client = new \SsoSdk\SsoClient(require __DIR__ . '/config.php');

if (!$client->verifyLogoutNotify($_POST)) {
    http_response_code(403);
    exit('签名校验失败');
}

// 示例：仅清理当前会话。生产环境应按 user_id 清理对应用户的会话存储。
session_start();
$_SESSION = [];
session_destroy();

echo 'ok';
