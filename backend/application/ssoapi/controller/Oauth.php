<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - OAuth 授权 API 控制器 / OAuth API Controller
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace app\ssoapi\controller;

use app\common\model\SsoUser;
use sso\Crypto;
use sso\Exception\SsoException;
use sso\RateLimiter;
use sso\Redis;
use sso\Service;

/**
 * 统一登录对外 API
 */
class Oauth extends Base
{
    /** 应用信息校验，供前端展示站点名称 */
    public function app()
    {
        return $this->attempt(function () {
            $app = Service::requireApp($this->request->get('app_id'));
            return $this->ok([
                'app_id' => $app['app_id'],
                'name'   => $app['name'],
            ]);
        });
    }

    /** 查询门户当前登录状态 */
    public function session()
    {
        return $this->attempt(function () {
            $session = Service::getSession($this->sid());
            if (!$session) {
                return $this->ok(['logged_in' => false, 'user' => null]);
            }
            $user = Service::findUser($session['user_id']);
            if (!$user) {
                return $this->ok(['logged_in' => false, 'user' => null]);
            }
            return $this->ok([
                'logged_in' => true,
                'user'      => Service::userInfo($user),
            ]);
        });
    }

    /**
     * 生成人工授权确认令牌
     * 仅校验当前门户会话，不签发票据；前端据此展示确认页。
     */
    public function consent()
    {
        return $this->attempt(function () {
            $user = $this->requireUser();
            $appId = (string)$this->request->post('app_id');
            $redirectUri = (string)$this->request->post('redirect_uri');
            $state = (string)$this->request->post('state', '');

            $app = Service::requireApp($appId);
            Service::checkCallback($app, $redirectUri);
            $result = Service::createConsent($this->sid(), $user['id'], $appId, $redirectUri, $state);
            return $this->ok(array_merge($result, [
                'user' => Service::userInfo($user),
                'app'  => ['app_id' => $app['app_id'], 'name' => $app['name']],
            ]));
        });
    }

    /**
     * 确认后授权：必须携带一次性的 consent_token，禁止仅凭登录态静默授权
     */
    public function authorize()
    {
        return $this->attempt(function () {
            $user = $this->requireUser();
            $appId = (string)$this->request->post('app_id');
            $redirectUri = (string)$this->request->post('redirect_uri');
            $state = (string)$this->request->post('state', '');
            $consentToken = (string)$this->request->post('consent_token', '');

            $app = Service::requireApp($appId);
            Service::checkCallback($app, $redirectUri);
            // 服务端强制校验人工确认，防止通过改 URL 或直接调接口绕过
            Service::consumeConsent($consentToken, $this->sid(), $user['id'], $appId, $redirectUri, $state);

            $ticket = Service::createTicket($appId, $user['id'], $redirectUri, $state);
            Service::logLogin($user['id'], $appId, $user['username'], $this->clientIp(), $this->request->header('user-agent'), 1, 'authorize');
            return $this->ok($ticket);
        });
    }

    /** 账号密码登录并签发票据 */
    public function login()
    {
        return $this->attempt(function () {
            $p = $this->request->post();
            $username = trim((string)(isset($p['username']) ? $p['username'] : ''));
            $password = (string)(isset($p['password']) ? $p['password'] : '');
            $appId = (string)(isset($p['app_id']) ? $p['app_id'] : '');
            $redirectUri = (string)(isset($p['redirect_uri']) ? $p['redirect_uri'] : '');
            $state = (string)(isset($p['state']) ? $p['state'] : '');
            $remember = !empty($p['remember']);
            $ip = $this->clientIp();

            if ($username === '' || $password === '') {
                throw new SsoException('请输入账号和密码', 1010);
            }
            if (!RateLimiter::allow('sso:rate:login:' . $ip, 20, 60)) {
                throw new SsoException('操作过于频繁，请稍后再试', 1011);
            }

            $app = Service::requireApp($appId);
            Service::checkCallback($app, $redirectUri);

            $failKey = 'sso:fail:' . $ip . ':' . md5($username);
            $failed = (int)Redis::get($failKey);
            if ($failed >= (int)config('sso.max_fail')) {
                Service::logLogin(0, $appId, $username, $ip, $this->request->header('user-agent'), 0, 'too_many_attempts');
                throw new SsoException('失败次数过多，请 15 分钟后再试', 1012);
            }

            $user = SsoUser::where('username', $username)->find();
            if (!$user || $user['status'] != 1 || !Crypto::passwordVerify($password, $user['password'])) {
                Redis::incr($failKey, (int)config('sso.fail_ttl'));
                Service::logLogin($user ? (int)$user['id'] : 0, $appId, $username, $ip, $this->request->header('user-agent'), 0, 'bad_credentials');
                throw new SsoException('账号或密码不正确', 1013);
            }

            Redis::del($failKey);
            $session = Service::createSession($user['id'], $remember);
            $this->setSessionCookie($session['sid'], $session['ttl']);
            $ticket = Service::createTicket($appId, $user['id'], $redirectUri, $state);

            $user->save([
                'last_login_time' => time(),
                'last_login_ip'   => $ip,
                'updatetime'      => time(),
            ]);
            Service::logLogin((int)$user['id'], $appId, $username, $ip, $this->request->header('user-agent'), 1, 'login');

            return $this->ok(array_merge($ticket, ['user' => Service::userInfo($user)]));
        });
    }

    /** 注册新用户 */
    public function register()
    {
        return $this->attempt(function () {
            $p = $this->request->post();
            $username = trim((string)(isset($p['username']) ? $p['username'] : ''));
            $password = (string)(isset($p['password']) ? $p['password'] : '');
            $nickname = trim((string)(isset($p['nickname']) ? $p['nickname'] : ''));
            $email = trim((string)(isset($p['email']) ? $p['email'] : ''));
            $code = trim((string)(isset($p['code']) ? $p['code'] : ''));

            if (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $username)) {
                throw new SsoException('账号需为 3-32 位字母、数字或下划线', 1020);
            }
            Service::checkPassword($password, $username);
            if (SsoUser::where('username', $username)->find()) {
                throw new SsoException('该账号已被注册', 1022);
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new SsoException('请输入有效的邮箱地址', 1501);
            }
            if ($code === '') {
                throw new SsoException('请输入邮箱验证码', 1505);
            }
            Service::checkEmailUnique($email);
            Service::consumeVerifyCode($email, $code, 'register');

            $now = time();
            $user = SsoUser::create([
                'username' => $username,
                'password' => Crypto::passwordHash($password),
                'nickname' => $nickname !== '' ? $nickname : $username,
                'email'    => $email,
                'status'   => 1,
                'createtime' => $now,
                'updatetime' => $now,
            ]);
            return $this->ok(['id' => (int)$user['id']], '注册成功');
        });
    }

    /**
     * 发送邮箱验证码（注册 / 找回密码通用）
     * register: 邮箱必须未被占用；reset: 邮箱必须已绑定账号
     */
    public function sendCode()
    {
        return $this->attempt(function () {
            $email = trim((string)$this->request->post('email'));
            $scene = trim((string)$this->request->post('scene', 'register'));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new SsoException('请输入有效的邮箱地址', 1501);
            }
            if (!in_array($scene, ['register', 'reset'], true)) {
                throw new SsoException('验证码场景无效', 1512);
            }
            if ($scene === 'register') {
                Service::checkEmailUnique($email);
            } else {
                if (!Service::findUserByEmail($email)) {
                    throw new SsoException('该邮箱未绑定账号', 1502);
                }
            }
            Service::sendVerifyCode($email, $scene, $this->clientIp());
            return $this->ok([], '验证码已发送，请查收邮件');
        });
    }

    /** 找回密码第一步：支持账号或邮箱，向绑定邮箱发送验证码 */
    public function forgot()
    {
        return $this->attempt(function () {
            $account = trim((string)$this->request->post('account'));
            if ($account === '') {
                $account = trim((string)$this->request->post('email')); // 兼容旧参数
            }
            $resolved = Service::resolveResetAccount($account);
            Service::sendVerifyCode($resolved['email'], 'reset', $this->clientIp());
            return $this->ok(['email' => $resolved['email']], '验证码已发送，请查收邮件');
        });
    }

    /** 找回密码第二步：校验验证码并重置密码 */
    public function resetPassword()
    {
        return $this->attempt(function () {
            $email = trim((string)$this->request->post('email'));
            $code = trim((string)$this->request->post('code'));
            $password = (string)$this->request->post('password');
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new SsoException('请输入有效的邮箱地址', 1501);
            }
            if ($code === '') {
                throw new SsoException('请输入验证码', 1505);
            }
            Service::resetPassword(
                $email,
                $code,
                $password,
                $this->clientIp(),
                $this->request->header('user-agent')
            );
            return $this->ok([], '密码已重置，请使用新密码登录');
        });
    }

    /** 用一次性票据换取令牌（服务端调用） */
    public function token()
    {
        return $this->attempt(function () {
            $p = $this->request->post();
            $appId = (string)(isset($p['app_id']) ? $p['app_id'] : '');
            $app = Service::requireApp($appId);
            Service::checkSecret($app, isset($p['app_secret']) ? $p['app_secret'] : '');
            Service::checkSignature($app, $p);
            if (!RateLimiter::allow('sso:rate:token:' . $appId . ':' . $this->clientIp())) {
                throw new SsoException('请求过于频繁', 1011);
            }
            $code = (string)(isset($p['code']) ? $p['code'] : '');
            $redirectUri = (string)(isset($p['redirect_uri']) ? $p['redirect_uri'] : '');
            $ticket = Service::consumeTicket($code, $appId, $redirectUri);
            return $this->ok(Service::issueTokens($ticket['user_id'], $appId));
        });
    }

    /** 令牌换取用户信息 */
    public function userinfo()
    {
        return $this->attempt(function () {
            $header = (string)$this->request->header('authorization');
            if (stripos($header, 'Bearer ') !== 0) {
                throw new SsoException('缺少 Bearer 令牌', 1203);
            }
            $token = trim(substr($header, 7));
            $data = Service::getToken($token);
            if (!$data || $data['expire'] < time()) {
                throw new SsoException('令牌无效或已过期', 1204);
            }
            $user = Service::findUser($data['user_id']);
            if (!$user) {
                throw new SsoException('用户不存在', 1205);
            }
            return $this->ok(Service::userInfo($user));
        });
    }

    /** 刷新令牌 */
    public function refresh()
    {
        return $this->attempt(function () {
            $p = $this->request->post();
            $appId = (string)(isset($p['app_id']) ? $p['app_id'] : '');
            $app = Service::requireApp($appId);
            Service::checkSecret($app, isset($p['app_secret']) ? $p['app_secret'] : '');
            Service::checkSignature($app, $p);
            return $this->ok(Service::refreshTokens((string)(isset($p['refresh_token']) ? $p['refresh_token'] : ''), $appId));
        });
    }

    /** 令牌校验，业务站可定期调用兜底登出 */
    public function introspect()
    {
        return $this->attempt(function () {
            $p = $this->request->post();
            $appId = (string)(isset($p['app_id']) ? $p['app_id'] : '');
            $app = Service::requireApp($appId);
            Service::checkSecret($app, isset($p['app_secret']) ? $p['app_secret'] : '');
            Service::checkSignature($app, $p);
            $data = Service::getToken((string)(isset($p['token']) ? $p['token'] : ''));
            $valid = $data && $data['app_id'] === $appId && $data['expire'] >= time();
            return $this->ok([
                'valid'    => (bool)$valid,
                'user_id'  => $valid ? (int)$data['user_id'] : 0,
                'expire'   => $valid ? (int)$data['expire'] : 0,
            ]);
        });
    }

    /**
     * 切换账号：仅清除当前门户会话，不撤销令牌、不广播登出。
     * 与全局 logout 区分：切换账号只是门户换人登录，其他业务站不受影响。
     */
    public function switchAccount()
    {
        return $this->attempt(function () {
            $sid = $this->sid();
            if ($sid) {
                Service::destroySession($sid);
            }
            $this->clearSessionCookie();
            return $this->ok([], '已退出当前账号，请重新登录');
        });
    }

    /** 全局登出：门户会话登出，或应用签名代用户登出 */
    public function logout()
    {
        return $this->attempt(function () {
            $p = $this->request->post();
            $session = Service::getSession($this->sid());
            if ($session) {
                $userId = (int)$session['user_id'];
                Service::destroySession($this->sid());
            } else {
                $appId = (string)(isset($p['app_id']) ? $p['app_id'] : '');
                $app = Service::requireApp($appId);
                Service::checkSecret($app, isset($p['app_secret']) ? $p['app_secret'] : '');
                Service::checkSignature($app, $p);
                $userId = (int)(isset($p['user_id']) ? $p['user_id'] : 0);
                if ($userId <= 0) {
                    throw new SsoException('user_id 无效', 1303);
                }
            }
            Service::logoutUser($userId);
            $this->clearSessionCookie();
            return $this->ok([], '已登出');
        });
    }
}
