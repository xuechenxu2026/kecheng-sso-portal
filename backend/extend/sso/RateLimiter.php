<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 请求频率限制器 / Request Rate Limiter
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso;

/**
 * 简易 Redis 限流器
 */
class RateLimiter
{
    public static function allow($key, $limit = 0, $ttl = 0)
    {
        $limit = $limit ?: (int)config('sso.rate_limit');
        $ttl = $ttl ?: (int)config('sso.rate_ttl');
        return Redis::incr($key, $ttl) <= $limit;
    }
}
