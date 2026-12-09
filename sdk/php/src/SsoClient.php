<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - PHP 接入 SDK 客户端 / PHP Integration SDK Client
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace SsoSdk;

/**
 * 统一登录门户 PHP SDK
 * 无第三方依赖，可直接 require 使用，也可 composer autoload 到 SsoSdk 命名空间。
 */
class SsoClient
{
    protected $portal;
    protected $appId;
    protected $appSecret;
    protected $callbackUrl;

    public function __construct(array $config)
    {
        foreach (['portal', 'app_id', 'app_secret', 'callback_url'] as $key) {
            if (empty($config[$key])) {
                throw new \InvalidArgumentException('缺少配置：' . $key);
            }
        }
        $this->portal = rtrim($config['portal'], '/');
        $this->appId = $config['app_id'];
        $this->appSecret = $config['app_secret'];
        $this->callbackUrl = $config['callback_url'];
    }

    /** 生成跳转门户登录的地址，state 存于本站会话防 CSRF */
    public function loginUrl($state = null, $loginPath = '/login')
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $state = $state ?: bin2hex(random_bytes(16));
        $_SESSION['sso_state'] = $state;
        return $this->portal . $loginPath . '?' . http_build_query([
            'app_id' => $this->appId,
            'redirect_uri' => $this->callbackUrl,
            'state' => $state,
        ]);
    }

    /** 处理门户回调：校验 state，用票据换取令牌并取用户信息 */
    public function handleCallback()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $state = isset($_GET['state']) ? (string)$_GET['state'] : '';
        $expected = isset($_SESSION['sso_state']) ? (string)$_SESSION['sso_state'] : '';
        if ($state === '' || !hash_equals($expected, $state)) {
            throw new \RuntimeException('state 校验失败，疑似跨站请求');
        }
        unset($_SESSION['sso_state']);
        $code = isset($_GET['code']) ? (string)$_GET['code'] : '';
        if ($code === '') {
            throw new \RuntimeException('回调缺少 code 参数');
        }

        $params = [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
            'code' => $code,
            'redirect_uri' => $this->callbackUrl,
            'timestamp' => time(),
            'nonce' => bin2hex(random_bytes(12)),
        ];
        $params['sign'] = $this->sign($params);
        $token = $this->post('/api/oauth/token', $params);
        $user = $this->getUserInfo($token['access_token']);

        return [
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'],
            'expires_in' => $token['expires_in'],
            'user' => $user,
        ];
    }

    public function getUserInfo($accessToken)
    {
        $result = $this->request('/api/oauth/userinfo', [], 'GET', 'Bearer ' . $accessToken);
        return $result['data'];
    }

    public function introspect($accessToken)
    {
        $params = $this->signedParams(['token' => $accessToken]);
        $result = $this->post('/api/oauth/introspect', $params);
        return !empty($result['valid']);
    }

    /** 应用主动请求门户登出指定用户 */
    public function logoutUser($userId)
    {
        return $this->post('/api/oauth/logout', $this->signedParams(['user_id' => (int)$userId]));
    }

    /** 门户登出页地址，退出后回到本站 */
    public function logoutUrl($returnUrl)
    {
        return $this->portal . '/logout?' . http_build_query([
            'redirect_uri' => $returnUrl,
        ]);
    }

    /** 校验门户推送的登出通知签名 */
    public function verifyLogoutNotify(array $params)
    {
        $sign = isset($params['sign']) ? (string)$params['sign'] : '';
        if (!isset($params['timestamp']) || abs(time() - (int)$params['timestamp']) > 300) {
            return false;
        }
        return $this->sign($params) === strtolower($sign);
    }

    protected function signedParams(array $extra)
    {
        $params = array_merge($extra, [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
            'timestamp' => time(),
            'nonce' => bin2hex(random_bytes(12)),
        ]);
        $params['sign'] = $this->sign($params);
        return $params;
    }

    /** 与门户后端一致的 HMAC-SHA256 签名规则 */
    protected function sign(array $params)
    {
        unset($params['sign'], $params['app_secret'], $params['password'], $params['_url'], $params['callback']);
        foreach ($params as $k => $v) {
            if (is_array($v) || is_object($v) || $v === null) {
                unset($params[$k]);
            }
        }
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            $pairs[] = $k . '=' . $v;
        }
        return hash_hmac('sha256', implode('&', $pairs), $this->appSecret);
    }

    protected function post($path, array $params)
    {
        $result = $this->request($path, $params, 'POST');
        return isset($result['data']) ? $result['data'] : $result;
    }

    protected function request($path, array $params, $method = 'POST', $authorization = '')
    {
        $url = $this->portal . $path;
        $headers = ['Accept: application/json'];
        if ($authorization) {
            $headers[] = 'Authorization: ' . $authorization;
        }
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $method === 'GET' && $params ? $url . '?' . http_build_query($params) : $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        }
        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new \RuntimeException('请求门户失败：' . $error);
        }
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            throw new \RuntimeException('门户返回格式异常（HTTP ' . $status . '）');
        }
        if (!empty($body['code'])) {
            throw new \RuntimeException('门户返回错误 ' . $body['code'] . '：' . (isset($body['msg']) ? $body['msg'] : ''));
        }
        return $body;
    }
}
