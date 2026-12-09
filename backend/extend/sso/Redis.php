<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - Redis 客户端封装 / Redis Client Wrapper
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso;

/**
 * Redis 封装（依赖 phpredis 扩展）
 */
class Redis
{
    /** @var \Redis|null */
    protected static $instance = null;

    public static function instance()
    {
        if (self::$instance === null) {
            if (!extension_loaded('redis')) {
                throw new \RuntimeException('phpredis 扩展未安装，统一登录服务无法启动');
            }
            $cfg = config('sso.redis');
            $redis = new \Redis();
            $connected = @$redis->connect($cfg['host'], (int)$cfg['port'], 2.0);
            if (!$connected) {
                throw new \RuntimeException('无法连接 Redis：' . $cfg['host'] . ':' . $cfg['port']);
            }
            if (!empty($cfg['password'])) {
                $redis->auth($cfg['password']);
            }
            if (!empty($cfg['db'])) {
                $redis->select((int)$cfg['db']);
            }
            $redis->setOption(\Redis::OPT_SERIALIZER, \Redis::SERIALIZER_NONE);
            self::$instance = $redis;
        }
        return self::$instance;
    }

    public static function get($key)
    {
        return self::instance()->get($key);
    }

    public static function set($key, $value, $ttl = 0)
    {
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if ($ttl > 0) {
            return self::instance()->setex($key, (int)$ttl, $value);
        }
        return self::instance()->set($key, $value);
    }

    public static function del($key)
    {
        return self::instance()->del($key);
    }

    public static function delBatch(array $keys)
    {
        foreach (array_chunk($keys, 100) as $chunk) {
            self::instance()->del(...$chunk);
        }
        return true;
    }

    public static function exists($key)
    {
        return (bool)self::instance()->exists($key);
    }

    public static function incr($key, $ttl = 0)
    {
        $n = self::instance()->incr($key);
        if ($n === 1 && $ttl > 0) {
            self::instance()->expire($key, (int)$ttl);
        }
        return $n;
    }

    public static function setNX($key, $value, $ttl)
    {
        return self::instance()->set($key, $value, ['nx', 'ex' => (int)$ttl]);
    }

    public static function sAdd($key, $member)
    {
        return self::instance()->sAdd($key, $member);
    }

    public static function sRem($key, $member)
    {
        return self::instance()->sRem($key, $member);
    }

    public static function sMembers($key)
    {
        return self::instance()->sMembers($key) ?: [];
    }

    /**
     * 原子读取并删除：用于一次性票据，避免并发重复消费
     */
    public static function getDel($key)
    {
        $script = "local v = redis.call('GET', KEYS[1]) if v then redis.call('DEL', KEYS[1]) end return v";
        return self::instance()->eval($script, [$key], 1) ?: null;
    }

    public static function jsonGet($key)
    {
        $raw = self::get($key);
        if (!$raw) {
            return null;
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }
}
