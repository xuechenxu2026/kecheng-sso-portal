<?php

require_once __DIR__ . '/../src/SsoClient.php';
$client = new \SsoSdk\SsoClient(require __DIR__ . '/config.php');
session_start();

if (empty($_SESSION['sso_user'])) {
    header('Location: ' . $client->loginUrl());
    exit;
}

// 每次请求向门户确认令牌仍然有效，实现全局登出的兜底校验
if (!empty($_SESSION['sso_access_token'])) {
    try {
        if (!$client->introspect($_SESSION['sso_access_token'])) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . $client->loginUrl());
            exit;
        }
    } catch (\Exception $e) {
        // 门户暂时不可用时放行本地会话，避免业务站整体不可用
    }
}

$user = $_SESSION['sso_user'];
echo '<h1>业务站点首页</h1>';
echo '<p>当前登录用户：' . htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') . '</p>';
echo '<p>用户 ID：' . (int)$user['id'] . '</p>';
echo '<p><a href="/sso/logout.php">退出登录</a></p>';
