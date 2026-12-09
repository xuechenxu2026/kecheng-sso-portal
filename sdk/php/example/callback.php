<?php

require_once __DIR__ . '/../src/SsoClient.php';
$client = new \SsoSdk\SsoClient(require __DIR__ . '/config.php');

try {
    $result = $client->handleCallback();
    session_start();
    $_SESSION['sso_user'] = $result['user'];
    $_SESSION['sso_access_token'] = $result['access_token'];
    $_SESSION['sso_user_id'] = (int)$result['user']['id'];
    header('Location: /index.php');
    exit;
} catch (\Exception $e) {
    http_response_code(400);
    echo '登录回调处理失败：' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
