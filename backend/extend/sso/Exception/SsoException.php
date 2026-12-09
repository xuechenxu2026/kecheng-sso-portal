<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - SSO 业务异常类 / SSO Business Exception
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso\Exception;

/**
 * 统一登录业务异常
 */
class SsoException extends \Exception
{
    protected $hint;

    public function __construct($message, $code = 1, $hint = '')
    {
        parent::__construct($message, $code);
        $this->hint = $hint;
    }

    public function getHint()
    {
        return $this->hint;
    }
}
