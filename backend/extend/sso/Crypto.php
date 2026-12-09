<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 密码加密与校验工具 / Password Crypto Utility
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso;

/**
 * 签名、随机串与密码工具
 */
class Crypto
{
    public static function random($bytes = 24)
    {
        return bin2hex(random_bytes($bytes));
    }

    /**
     * 对参数做 HMAC-SHA256 签名（排除 sign / app_secret）
     */
    public static function sign(array $params, $secret)
    {
        unset($params['sign'], $params['app_secret'], $params['password']);
        unset($params['_url'], $params['callback']);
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
        return hash_hmac('sha256', implode('&', $pairs), $secret);
    }

    public static function verifySign(array $params, $secret, $sign)
    {
        $expected = self::sign($params, $secret);
        return is_string($sign) && hash_equals($expected, strtolower($sign));
    }

    public static function passwordHash($password)
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    public static function passwordVerify($password, $hash)
    {
        return password_verify($password, $hash);
    }
}
