<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 验证码驱动接口 / Verification Driver Interface
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso\Verify;

/**
 * 验证码通道统一接口（一期不启用，短信/邮箱实现需实现此接口）
 */
interface VerifyInterface
{
    public function send($target, $code, $scene);

    public function check($target, $code, $scene);
}
