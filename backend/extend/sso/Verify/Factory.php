<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 验证码驱动工厂 / Verification Driver Factory
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso\Verify;

class Factory
{
    public static function make($channel = null)
    {
        $channel = $channel ?: config('sso.verify.channel');
        switch ($channel) {
            case 'email':
                return new Email();
            case 'sms':
                return new Placeholder();
            default:
                return new Placeholder();
        }
    }
}
