<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 用户信息 API 控制器 / User API Controller
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace app\ssoapi\controller;

use sso\Crypto;
use sso\Exception\SsoException;

/**
 * 个人中心 API（依赖门户会话）
 */
class User extends Base
{
    public function profile()
    {
        return $this->attempt(function () {
            $user = $this->requireUser();
            if ($this->request->isPost()) {
                $nickname = trim((string)$this->request->post('nickname', ''));
                $avatar = trim((string)$this->request->post('avatar', ''));
                $email = trim((string)$this->request->post('email', ''));
                if ($nickname !== '') {
                    $user->nickname = mb_substr($nickname, 0, 64);
                }
                if ($avatar !== '') {
                    $user->avatar = mb_substr($avatar, 0, 255);
                }
                if ($email !== '') {
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new SsoException('邮箱格式不正确', 1501);
                    }
                    \sso\Service::checkEmailUnique($email, (int)$user['id']);
                    $user->email = $email;
                }
                $user->updatetime = time();
                $user->save();
            }
            return $this->ok(\sso\Service::userInfo($user));
        });
    }

    public function password()
    {
        return $this->attempt(function () {
            $user = $this->requireUser();
            $old = (string)$this->request->post('old_password', '');
            $new = (string)$this->request->post('new_password', '');
            if (!Crypto::passwordVerify($old, $user['password'])) {
                throw new SsoException('原密码不正确', 1401);
            }
            \sso\Service::checkPassword($new, $user['username']);
            $user->password = Crypto::passwordHash($new);
            $user->updatetime = time();
            $user->save();
            return $this->ok([], '密码已修改');
        });
    }
}
