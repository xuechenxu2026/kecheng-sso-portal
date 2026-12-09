<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - SSO 核心服务层 / SSO Core Service
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso;

use app\common\model\SsoUser;
use sso\Exception\SsoException;
use think\Db;

/**
 * 统一登录核心服务：应用、票据、令牌、会话、登出
 */
class Service
{
    /** @var array */
    protected static $appCache = [];

    public static function app($appId)
    {
        if (isset(self::$appCache[$appId])) {
            return self::$appCache[$appId];
        }
        $app = Db::name('sso_app')->where('app_id', $appId)->where('status', 1)->find();
        self::$appCache[$appId] = $app;
        return $app;
    }

    public static function requireApp($appId)
    {
        $app = self::app($appId);
        if (!$app) {
            throw new SsoException('应用不存在或已停用', 1001);
        }
        return $app;
    }

    public static function checkSecret($app, $secret)
    {
        if (!is_string($secret) || !hash_equals((string)$app['app_secret'], $secret)) {
            throw new SsoException('应用密钥错误', 1002);
        }
    }

    public static function checkCallback($app, $redirectUri)
    {
        $allowed = json_decode($app['callback_urls'], true);
        if (!is_array($allowed) || !in_array($redirectUri, $allowed, true)) {
            throw new SsoException('回调地址不在白名单内', 1003);
        }
    }

    public static function checkSignature($app, array $params)
    {
        $ts = isset($params['timestamp']) ? $params['timestamp'] : '';
        if (!is_numeric($ts) || abs(time() - (int)$ts) > (int)config('sso.sign_ttl')) {
            throw new SsoException('请求时间戳已过期', 1004);
        }
        $nonce = isset($params['nonce']) ? $params['nonce'] : '';
        if (!is_string($nonce) || strlen($nonce) < 8 || strlen($nonce) > 64) {
            throw new SsoException('nonce 参数无效', 1005);
        }
        if (!Redis::setNX('sso:nonce:' . $nonce, 1, (int)config('sso.sign_ttl'))) {
            throw new SsoException('请求不可重复使用', 1006);
        }
        $sign = isset($params['sign']) ? $params['sign'] : '';
        if (!Crypto::verifySign($params, $app['app_secret'], $sign)) {
            throw new SsoException('签名校验失败', 1007);
        }
        return true;
    }

    /** 签发一次性授权票据 */
    public static function createTicket($appId, $userId, $redirectUri, $state = '')
    {
        $code = Crypto::random(24);
        $data = [
            'app_id'      => $appId,
            'user_id'     => (int)$userId,
            'redirect_uri'=> $redirectUri,
            'state'       => (string)$state,
            'createtime'  => time(),
        ];
        Redis::set('sso:ticket:' . $code, $data, (int)config('sso.ticket_ttl'));

        Db::name('sso_user_app')->where('user_id', (int)$userId)->where('app_id', $appId)->find()
            ? Db::name('sso_user_app')->where('user_id', (int)$userId)->where('app_id', $appId)->update(['last_login_time' => time()])
            : Db::name('sso_user_app')->insert([
                'user_id' => (int)$userId,
                'app_id'  => $appId,
                'last_login_time' => time(),
            ]);

        $separator = strpos($redirectUri, '?') === false ? '?' : '&';
        return [
            'code'         => $code,
            'redirect_url' => $redirectUri . $separator . 'code=' . rawurlencode($code) . '&state=' . rawurlencode((string)$state),
        ];
    }

    /** 原子消费票据，成功后立即删除，重放无效 */
    public static function consumeTicket($code, $appId, $redirectUri)
    {
        $raw = Redis::getDel('sso:ticket:' . $code);
        if (!$raw) {
            throw new SsoException('票据无效或已使用', 1101);
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new SsoException('票据格式错误', 1102);
        }
        if ($data['app_id'] !== $appId || $data['redirect_uri'] !== $redirectUri) {
            throw new SsoException('票据与应用或回调地址不匹配', 1103);
        }
        if (time() - (int)$data['createtime'] > (int)config('sso.ticket_ttl')) {
            throw new SsoException('票据已过期', 1104);
        }
        return $data;
    }

    public static function issueTokens($userId, $appId)
    {
        $access = Crypto::random(32);
        $refresh = Crypto::random(32);
        $accessData = [
            'user_id' => (int)$userId,
            'app_id'  => $appId,
            'iat'     => microtime(true),
            'expire'  => time() + (int)config('sso.access_ttl'),
        ];
        $refreshData = [
            'user_id' => (int)$userId,
            'app_id'  => $appId,
            'iat'     => microtime(true),
            'expire'  => time() + (int)config('sso.refresh_ttl'),
        ];
        Redis::set('sso:token:' . $access, $accessData, (int)config('sso.access_ttl'));
        Redis::set('sso:refresh:' . $refresh, $refreshData, (int)config('sso.refresh_ttl'));
        Redis::sAdd('sso:user_tokens:' . $userId, $access);
        Redis::sAdd('sso:refresh_by_user:' . $userId, $refresh);

        return [
            'access_token'  => $access,
            'refresh_token' => $refresh,
            'expires_in'    => (int)config('sso.access_ttl'),
            'token_type'    => 'Bearer',
            'user_id'       => (int)$userId,
        ];
    }

    public static function getToken($accessToken)
    {
        $data = Redis::jsonGet('sso:token:' . $accessToken);
        if (!$data) {
            return null;
        }
        $logoutAt = (float)Redis::get('sso:logout:user:' . $data['user_id']);
        if ($logoutAt > 0 && (float)$data['iat'] <= $logoutAt) {
            return null;
        }
        return $data;
    }

    public static function refreshTokens($refreshToken, $appId)
    {
        $data = Redis::jsonGet('sso:refresh:' . $refreshToken);
        if (!$data || $data['app_id'] !== $appId || $data['expire'] < time()) {
            throw new SsoException('刷新令牌无效或已过期', 1201);
        }
        $logoutAt = (float)Redis::get('sso:logout:user:' . $data['user_id']);
        if ($logoutAt > 0 && (float)$data['iat'] <= $logoutAt) {
            throw new SsoException('用户已登出', 1202);
        }
        Redis::del('sso:refresh:' . $refreshToken);
        Redis::sRem('sso:refresh_by_user:' . $data['user_id'], $refreshToken);
        return self::issueTokens($data['user_id'], $appId);
    }

    public static function revokeToken($accessToken)
    {
        $data = Redis::jsonGet('sso:token:' . $accessToken);
        if ($data) {
            Redis::sRem('sso:user_tokens:' . $data['user_id'], $accessToken);
        }
        Redis::del('sso:token:' . $accessToken);
    }

    /**
     * 生成一次性授权确认令牌（人工确认后才可授权）
     * 与会话、用户、应用、回调、state 绑定，短时有效且只能用一次。
     */
    public static function createConsent($sid, $userId, $appId, $redirectUri, $state = '')
    {
        $token = Crypto::random(32);
        $data = [
            'sid'         => (string)$sid,
            'user_id'     => (int)$userId,
            'app_id'      => (string)$appId,
            'redirect_uri'=> (string)$redirectUri,
            'state'       => (string)$state,
            'createtime'  => time(),
        ];
        $ttl = (int)config('sso.consent_ttl');
        if ($ttl <= 0) {
            $ttl = 300; // 兼容旧环境未同步配置文件的情况，避免令牌永不过期
        }
        Redis::set('sso:consent:' . $token, $data, $ttl);
        return ['consent_token' => $token, 'expires_in' => $ttl];
    }

    /**
     * 校验并消费确认令牌；校验通过后立即销毁，防止重复授权。
     */
    public static function consumeConsent($token, $sid, $userId, $appId, $redirectUri, $state = '')
    {
        if ($token === '' || $token === null) {
            throw new SsoException('未取得授权确认，请先确认登录', 1310);
        }
        $key = 'sso:consent:' . $token;
        $raw = Redis::getDel($key); // 取出即删，一次性使用
        $data = $raw ? json_decode($raw, true) : null;
        if (!$data || !is_array($data)) {
            throw new SsoException('授权确认已失效或已使用，请重新确认', 1311);
        }
        if ((string)$data['sid'] !== (string)$sid || (int)$data['user_id'] !== (int)$userId) {
            throw new SsoException('授权确认与当前登录身份不一致，请重新确认', 1312);
        }
        if ((string)$data['app_id'] !== (string)$appId || (string)$data['redirect_uri'] !== (string)$redirectUri) {
            throw new SsoException('授权目标与确认时不一致，请重新确认', 1313);
        }
        if ((string)$data['state'] !== (string)$state) {
            throw new SsoException('授权请求已变更，请重新确认', 1314);
        }
        return true;
    }

    public static function createSession($userId, $remember = false)
    {
        $sid = Crypto::random(32);
        $ttl = $remember ? (int)config('sso.remember_ttl') : (int)config('sso.session_ttl');
        Redis::set('sso:session:' . $sid, [
            'user_id'    => (int)$userId,
            'createtime' => microtime(true),
        ], $ttl);
        Redis::sAdd('sso:user_sessions:' . $userId, $sid);
        return ['sid' => $sid, 'ttl' => $ttl];
    }

    public static function getSession($sid)
    {
        if (!$sid) {
            return null;
        }
        $session = Redis::jsonGet('sso:session:' . $sid);
        if (!$session) {
            return null;
        }
        $logoutAt = (float)Redis::get('sso:logout:user:' . $session['user_id']);
        if ($logoutAt > 0 && (float)$session['createtime'] <= $logoutAt) {
            return null;
        }
        return $session;
    }

    public static function destroySession($sid)
    {
        $session = self::getSession($sid);
        if ($session) {
            Redis::sRem('sso:user_sessions:' . $session['user_id'], $sid);
        }
        Redis::del('sso:session:' . $sid);
        return $session ? (int)$session['user_id'] : 0;
    }

    /** 全局登出：撤销该用户全部令牌与会话 */
    public static function logoutUser($userId)
    {
        $userId = (int)$userId;
        Redis::set('sso:logout:user:' . $userId, microtime(true));

        $tokens = Redis::sMembers('sso:user_tokens:' . $userId);
        $keys = array_map(function ($t) { return 'sso:token:' . $t; }, $tokens);
        $refresh = Redis::sMembers('sso:refresh_by_user:' . $userId);
        $keys = array_merge($keys, array_map(function ($t) { return 'sso:refresh:' . $t; }, $refresh));
        $sessions = Redis::sMembers('sso:user_sessions:' . $userId);
        $keys = array_merge($keys, array_map(function ($s) { return 'sso:session:' . $s; }, $sessions));
        $keys[] = 'sso:user_tokens:' . $userId;
        $keys[] = 'sso:refresh_by_user:' . $userId;
        $keys[] = 'sso:user_sessions:' . $userId;
        Redis::delBatch($keys);

        self::broadcastLogout($userId);
    }

    /** 通知各业务站点本地会话失效 */
    public static function broadcastLogout($userId)
    {
        $apps = Db::name('sso_user_app')->where('user_id', (int)$userId)->select();
        foreach ($apps as $row) {
            $app = self::app($row['app_id']);
            if (!$app || empty($app['logout_url'])) {
                continue;
            }
            $params = [
                'app_id'    => $app['app_id'],
                'user_id'   => (int)$userId,
                'timestamp' => time(),
                'nonce'     => Crypto::random(12),
            ];
            $params['sign'] = Crypto::sign($params, $app['app_secret']);
            self::httpPost($app['logout_url'], $params);
        }
    }

    protected static function httpPost($url, array $data)
    {
        if (!function_exists('curl_init')) {
            return false;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_exec($ch);
        curl_close($ch);
        return true;
    }

    /**
     * 校验密码规则：8-32 位，需同时包含大写和小写字母，且不能与账号相同。
     * 注册、修改密码、后台重置密码三处统一调用。
     */
    public static function checkPassword($password, $username = '')
    {
        $password = (string)$password;
        if (strlen($password) < 8 || strlen($password) > 32) {
            throw new SsoException('密码长度需为 8-32 位', 1507);
        }
        if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password)) {
            throw new SsoException('密码必须同时包含大写字母和小写字母', 1510);
        }
        if ($username !== '' && strcasecmp($password, (string)$username) === 0) {
            throw new SsoException('密码不能与账号名相同', 1511);
        }
        return true;
    }

    /**
     * 邮箱唯一性校验（应用层，便于未来扩展为多邮箱）；$excludeId 用于编辑时排除自己
     */
    public static function checkEmailUnique($email, $excludeId = 0)
    {
        $query = SsoUser::where('email', $email);
        if ($excludeId) {
            $query->where('id', 'neq', (int)$excludeId);
        }
        if ($query->find()) {
            throw new SsoException('该邮箱已被其他账号绑定', 1508);
        }
        return true;
    }

    /**
     * 读取邮件配置：后台 fa_config 优先，配置文件作为默认值兜底。
     */
    public static function mailConfig()
    {
        $cfg = (array)config('sso.mail');
        try {
            $rows = Db::name('config')->where('name', 'like', 'sso_mail_%')->select();
            foreach ($rows as $row) {
                $key = substr($row['name'], 9);
                if ($key !== '') {
                    $cfg[$key] = $row['value'];
                }
            }
        } catch (\Exception $e) {
            // 配置表不可用时回退到文件配置
        }
        return $cfg;
    }

    /**
     * 按邮箱查找已启用账号
     */
    public static function findUserByEmail($email)
    {
        return SsoUser::where('email', $email)->where('status', 1)->find();
    }

    /**
     * 找回密码：按账号或邮箱定位用户及其绑定邮箱
     * 含 @ 按邮箱处理，否则按账号处理。
     * - 不存在：1513「账号或邮箱不存在」
     * - 账号存在但未绑定邮箱：1514「该账号未绑定邮箱，请联系管理员」
     */
    public static function resolveResetAccount($input)
    {
        $input = trim((string)$input);
        if ($input === '') {
            throw new SsoException('请输入账号或邮箱', 1501);
        }
        if (strpos($input, '@') !== false) {
            if (!filter_var($input, FILTER_VALIDATE_EMAIL)) {
                throw new SsoException('账号或邮箱不存在', 1513);
            }
            $user = SsoUser::where('email', $input)->where('status', 1)->find();
            if (!$user) {
                throw new SsoException('账号或邮箱不存在', 1513);
            }
            $email = $input;
        } else {
            $user = SsoUser::where('username', $input)->where('status', 1)->find();
            if (!$user) {
                throw new SsoException('账号或邮箱不存在', 1513);
            }
            $email = trim((string)$user['email']);
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new SsoException('该账号未绑定邮箱，请联系管理员', 1514);
            }
        }
        return ['user' => $user, 'email' => $email];
    }

    /**
     * 生成并发送邮箱验证码（重置密码场景）
     */
    public static function sendVerifyCode($email, $scene, $ip = '')
    {
        $interval = (int)config('sso.reset_send_interval');
        if ($interval <= 0) {
            $interval = 60;
        }
        $lastKey = 'sso:verify:last:' . $scene . ':' . md5($email);
        $last = (int)Redis::get($lastKey);
        if ($last > 0 && time() - $last < $interval) {
            throw new SsoException('验证码发送过于频繁，请 ' . ($interval - (time() - $last)) . ' 秒后再试', 1503);
        }
        if (!RateLimiter::allow('sso:verify:ip:' . md5((string)$ip), 10, 60)) {
            throw new SsoException('操作过于频繁，请稍后再试', 1503);
        }

        $ttl = (int)config('sso.verify_code_ttl');
        if ($ttl <= 0) {
            $ttl = 600;
        }
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = time();

        // 先落库再发信；发信失败则删除该验证码，避免出现收不到的有效验证码
        Db::name('sso_verify_code')->where('target', $email)->where('scene', $scene)->update(['used' => 1]);
        $id = Db::name('sso_verify_code')->insertGetId([
            'target'     => $email,
            'scene'      => $scene,
            'code'       => $code,
            'expiretime' => $now + $ttl,
            'used'       => 0,
            'createtime' => $now,
        ]);

        $driver = \sso\Verify\Factory::make('email');
        if (!$driver->send($email, $code, $scene)) {
            Db::name('sso_verify_code')->where('id', $id)->delete();
            throw new SsoException('验证码发送失败，请检查邮箱配置或稍后重试', 1504);
        }

        Redis::set($lastKey, $now, $interval);
        return true;
    }

    /**
     * 校验并一次性消费邮箱验证码
     */
    public static function consumeVerifyCode($email, $code, $scene)
    {
        $row = Db::name('sso_verify_code')
            ->where('target', $email)
            ->where('scene', $scene)
            ->where('code', $code)
            ->where('used', 0)
            ->where('expiretime', '>', time())
            ->order('id', 'desc')
            ->find();
        if (!$row) {
            throw new SsoException('验证码错误或已过期，请重新获取', 1505);
        }
        $affected = Db::name('sso_verify_code')->where('id', $row['id'])->where('used', 0)->update(['used' => 1]);
        if (!$affected) {
            throw new SsoException('验证码已使用，请重新获取', 1506);
        }
        return true;
    }

    /**
     * 通过邮箱验证码重置密码，并撤销该用户全部会话与令牌
     */
    public static function resetPassword($email, $code, $newPassword, $ip = '', $ua = '')
    {
        $user = self::findUserByEmail($email);
        if (!$user) {
            throw new SsoException('该邮箱未绑定账号', 1502);
        }
        self::checkPassword($newPassword, $user['username']);
        self::consumeVerifyCode($email, $code, 'reset');

        $user->password = Crypto::passwordHash($newPassword);
        $user->updatetime = time();
        $user->save();

        // 重置密码后强制该用户所有终端重新登录
        self::logoutUser((int)$user['id']);
        self::logLogin((int)$user['id'], '', $user['username'], $ip, $ua, 1, 'reset_password');
        return true;
    }

    public static function userInfo($user)
    {
        return [
            'id'       => (int)$user['id'],
            'username' => $user['username'],
            'nickname' => $user['nickname'],
            'avatar'   => $user['avatar'],
            'email'    => isset($user['email']) ? $user['email'] : '',
        ];
    }

    public static function findUser($userId)
    {
        return SsoUser::where('id', (int)$userId)->where('status', 1)->find();
    }

    public static function logLogin($userId, $appId, $username, $ip, $ua, $result, $reason = '')
    {
        Db::name('sso_login_log')->insert([
            'user_id'   => (int)$userId,
            'app_id'    => (string)$appId,
            'username'  => (string)$username,
            'ip'        => (string)$ip,
            'user_agent'=> mb_substr((string)$ua, 0, 255),
            'result'    => (int)$result,
            'reason'    => (string)$reason,
            'createtime'=> time(),
        ]);
    }
}
