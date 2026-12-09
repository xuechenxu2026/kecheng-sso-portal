<?php

// FastAdmin（ThinkPHP5）路由配置
// SSO 接口放在独立的 ssoapi 模块，避免覆盖 FastAdmin 自带 api 模块。
// Web 服务器需将 /api/xxx 重写到 index.php?s=/ssoapi/xxx。
return [
    '__alias__'   => [
    ],
    '__pattern__' => [
    ],
    'ssoapi/oauth/:action' => 'ssoapi/oauth/:action',
    'ssoapi/user/:action'  => 'ssoapi/user/:action',
];
