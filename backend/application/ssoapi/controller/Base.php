<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - API 控制器基类 / API Controller Base
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace app\ssoapi\controller;

use sso\Exception\SsoException;
use sso\Service;
use think\Controller;

/**
 * API 基类：统一 JSON 响应、CORS、异常转换、会话辅助
 */
class Base extends Controller
{
    public function initialize()
    {
        parent::initialize();

        $contentType = (string)$this->request->header('content-type');
        if (stripos($contentType, 'application/json') !== false && in_array(strtoupper($this->request->method()), ['POST', 'PUT'])) {
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true);
            if (is_array($data)) {
                $_POST = array_merge($_POST, $data);
            }
        }

        $origin = $this->request->header('origin');
        $allowed = (array)config('sso.cors_origins');
        if ($origin && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Headers: Content-Type,Authorization,X-Requested-With');
            header('Access-Control-Allow-Methods: GET,POST,OPTIONS');
            header('Vary: Origin');
        }
        if (strtoupper($this->request->method()) === 'OPTIONS') {
            header('HTTP/1.1 204 No Content');
            exit;
        }
    }

    protected function ok($data = [], $msg = 'ok')
    {
        return json([
            'code' => 0,
            'msg'  => $msg,
            'time' => time(),
            'data' => $data,
        ]);
    }

    protected function fail($msg, $code = 1, $data = [])
    {
        return json([
            'code' => $code,
            'msg'  => $msg,
            'time' => time(),
            'data' => $data,
        ]);
    }

    protected function attempt(callable $fn)
    {
        try {
            return $fn();
        } catch (SsoException $e) {
            return $this->fail($e->getMessage(), $e->getCode());
        } catch (\Exception $e) {
            return $this->fail('服务异常：' . $e->getMessage(), 500);
        }
    }

    protected function sid()
    {
        return (string)cookie(config('sso.cookie_name'));
    }

    protected function requireUser()
    {
        $session = Service::getSession($this->sid());
        if (!$session) {
            throw new SsoException('请先登录', 1301);
        }
        $user = Service::findUser($session['user_id']);
        if (!$user) {
            throw new SsoException('账号不存在或已禁用', 1302);
        }
        return $user;
    }

    protected function setSessionCookie($sid, $ttl)
    {
        cookie(config('sso.cookie_name'), $sid, [
            'expire'   => $ttl,
            'path'     => '/',
            'httponly' => true,
            'secure'   => $this->request->isSsl(),
            'samesite' => 'Lax',
        ]);
    }

    protected function clearSessionCookie()
    {
        setcookie(config('sso.cookie_name'), '', time() - 3600, '/');
    }

    protected function clientIp()
    {
        return $this->request->ip();
    }
}
