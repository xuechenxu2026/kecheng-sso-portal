<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 验证码占位驱动 / Placeholder Verification Driver
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso\Verify;

/**
 * 一期占位实现：明确告知验证码通道未启用
 */
class Placeholder implements VerifyInterface
{
    public function send($target, $code, $scene)
    {
        return false;
    }

    public function check($target, $code, $scene)
    {
        return false;
    }
}
