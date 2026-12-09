<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 邮箱验证码驱动 / Email Verification Driver
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace sso\Verify;

use sso\Verify\VerifyInterface;
use think\Log;
use Tx\Mailer;

/**
 * 邮箱验证码驱动：使用 FastAdmin 自带的 mailer 组件（支持 SSL 465）。
 */
class Email implements VerifyInterface
{
    public function send($target, $code, $scene)
    {
        $cfg = \sso\Service::mailConfig();
        if (empty($cfg['host']) || empty($cfg['username']) || empty($cfg['password'])) {
            return false;
        }

        $sceneName = $scene === 'reset' ? '重置密码' : ($scene === 'register' ? '注册' : '登录');
        $ttl = (int)config('sso.verify_code_ttl');
        if ($ttl <= 0) {
            $ttl = 600;
        }
        $minutes = (int)ceil($ttl / 60);

        $subject = '【科城信息】' . $sceneName . '验证码';
        $body = '<div style="font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Microsoft YaHei,sans-serif;'
            . 'max-width:600px;margin:0 auto;padding:32px 24px;color:#1f2937;">'
            . '<div style="color:#164b8a;font-size:20px;font-weight:700;margin-bottom:20px;">科城信息统一登录门户</div>'
            . '<div style="background:#f5f8ff;border:1px solid #e8f0fc;border-radius:12px;padding:24px;text-align:center;">'
            . '<div style="color:#4b5563;font-size:14px;margin-bottom:14px;">您正在进行' . htmlspecialchars($sceneName, ENT_QUOTES, 'UTF-8') . '操作，验证码为：</div>'
            . '<div style="color:#1677ff;font-size:34px;font-weight:700;letter-spacing:8px;line-height:1.2;">'
            . htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<div style="color:#8a94a6;font-size:13px;margin-top:14px;">验证码 ' . $minutes
            . ' 分钟内有效，且仅能使用一次</div>'
            . '</div>'
            . '<div style="color:#8a94a6;font-size:12px;line-height:1.8;margin-top:18px;">'
            . '如果这不是您本人操作，请忽略此邮件，您的账号仍然安全。<br>'
            . '本邮件由系统自动发送，请勿回复。</div>'
            . '</div>';

        try {
            $mailer = new Mailer();
            $mailer->setServer($cfg['host'], (int)$cfg['port'], isset($cfg['secure']) ? $cfg['secure'] : 'ssl')
                ->setAuth($cfg['username'], $cfg['password'])
                ->setFrom(
                    !empty($cfg['from_name']) ? $cfg['from_name'] : '科城信息',
                    !empty($cfg['from_address']) ? $cfg['from_address'] : $cfg['username']
                )
                ->addTo($target, $target)
                ->setSubject($subject)
                ->setBody($body);
            return (bool)$mailer->send();
        } catch (\Exception $e) {
            Log::error('[sso] mail send failed: ' . $e->getMessage());
            return false;
        }
    }

    public function check($target, $code, $scene)
    {
        // 验证码的落库、有效期与一次性校验统一由 Service 处理，
        // 此接口仅保留通道兼容，避免驱动层重复实现业务逻辑。
        return false;
    }
}
