<?php
/**
 * Project: 科城信息统一登录门户 / Kecheng SSO Portal - 后台邮件设置 / Admin Mail Settings
 * Author: 科城信息 / Kecheng Information
 * QQ：2878979481
 */


namespace app\admin\controller;

use sso\Service;
use think\Db;

/**
 * 统一登录 - 邮件设置（存 fa_config，后台可视化配置）
 */
class Ssosetting extends SsoBase
{
    protected function initModel()
    {
        // 本控制器不绑定模型，直接操作 fa_config
    }

    /** 配置项定义：name => [标题, 类型, 默认值] */
    protected $fields = [
        'sso_mail_host'         => ['SMTP 服务器', 'string', 'smtp.exmail.qq.com'],
        'sso_mail_port'         => ['SMTP 端口', 'number', 465],
        'sso_mail_secure'       => ['加密方式', 'select', 'ssl'],
        'sso_mail_username'     => ['邮箱账号', 'string', ''],
        'sso_mail_password'     => ['邮箱密码/授权码', 'password', ''],
        'sso_mail_from_name'    => ['发件人名称', 'string', '科城信息统一登录门户'],
        'sso_mail_from_address' => ['发件人邮箱', 'string', ''],
    ];

    public function index()
    {
        $saved = [];
        foreach (Db::name('config')->where('name', 'like', 'sso_mail_%')->select() as $row) {
            $saved[$row['name']] = $row['value'];
        }
        // 未保存过的项用文件配置兜底，便于首次配置
        $defaults = (array)config('sso.mail');
        $map = [
            'sso_mail_host' => 'host', 'sso_mail_port' => 'port', 'sso_mail_secure' => 'secure',
            'sso_mail_username' => 'username', 'sso_mail_password' => 'password',
            'sso_mail_from_name' => 'from_name', 'sso_mail_from_address' => 'from_address',
        ];
        $list = [];
        foreach ($this->fields as $name => $def) {
            $val = array_key_exists($name, $saved) ? $saved[$name] : (isset($map[$name], $defaults[$map[$name]]) ? $defaults[$map[$name]] : $def[2]);
            $list[] = [
                'name'  => $name,
                'title' => $def[0],
                'type'  => $def[1],
                'value' => $val,
            ];
        }
        $this->view->assign('list', $list);
        return $this->view->fetch();
    }

    public function save()
    {
        if ($this->request->isPost()) {
            $p = $this->request->post();
            $mask = '******';
            foreach ($this->fields as $name => $def) {
                $val = trim((string)(isset($p[$name]) ? $p[$name] : ''));
                // 密码留空或为掩码时保留原值，避免脱敏显示导致误清空
                if ($name === 'sso_mail_password' && ($val === '' || $val === $mask)) {
                    $exists = Db::name('config')->where('name', $name)->value('value');
                    if ($exists !== null) {
                        continue;
                    }
                }
                if ($name === 'sso_mail_from_address' && $val === '' && !empty($p['sso_mail_username'])) {
                    $val = trim((string)$p['sso_mail_username']);
                }
                $row = Db::name('config')->where('name', $name)->find();
                $data = [
                    'name'  => $name,
                    'group' => 'sso_mail',
                    'title' => $def[0],
                    'type'  => $def[1],
                    'value' => $val,
                ];
                if ($row) {
                    Db::name('config')->where('name', $name)->update($data);
                } else {
                    $data['content'] = '';
                    $data['tip'] = '';
                    $data['visible'] = '';
                    $data['rule'] = '';
                    $data['extend'] = '';
                    $data['setting'] = '';
                    Db::name('config')->insert($data);
                }
            }
            $this->success('保存成功');
        }
        $this->error('无效请求');
    }

    /** 发信测试：向指定邮箱（默认发件账号）发送测试邮件 */
    public function test()
    {
        $email = trim((string)$this->request->post('email', ''));
        $cfg = Service::mailConfig();
        if ($email === '') {
            $email = !empty($cfg['username']) ? $cfg['username'] : '';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('请输入有效的测试收件邮箱');
        }

        $driver = new \sso\Verify\Email();
        $ok = $driver->send($email, '123456', 'login');
        if ($ok) {
            $this->success('测试邮件已发送，请查收 ' . $email);
        }
        $this->error('发送失败，请检查 SMTP 配置、账号与授权码');
    }
}
