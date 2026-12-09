<?php

require_once __DIR__ . '/../src/SsoClient.php';
$client = new \SsoSdk\SsoClient(require __DIR__ . '/config.php');
session_start();

$userId = isset($_SESSION['sso_user_id']) ? (int)$_SESSION['sso_user_id'] : 0;
$_SESSION = [];
session_destroy();

// 跳到门户登出页，门户会撤销全部站点的登录态后跳回本站
header('Location: ' . $client->logoutUrl('https://demo.example.com/index.php'));
exit;
