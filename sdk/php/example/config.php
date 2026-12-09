<?php

// 业务站点接入配置：请替换为自己的值
return [
    'portal' => 'https://sso.example.com',
    'app_id' => 'demo_site',
    'app_secret' => 'change_this_secret_123456',
    'callback_url' => 'https://demo.example.com/sso/callback.php',
];

// 注意：回调地址必须与 FastAdmin 后台「接入站点」里登记的地址完全一致（含协议、域名、路径）。
