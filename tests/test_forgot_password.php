<?php
/**
 * 找回密码功能端到端实测：支持账号或邮箱
 * 运行：php tests/test_forgot_password.php
 */

$base = 'http://127.0.0.1:8088/api';
$cookie = sys_get_temp_dir() . '/sso_forgot_test.cookie';
$email = 'admin@example.com';
$username = 'forgot_tester';
$noEmailUser = 'forgot_no_email';
$oldPassword = 'Test@123456';
$newPassword = 'NewTest@2026';

function api($method, $path, $data = [], $cookieFile = '')
{
    global $base;
    $url = $base . $path;
    $ch = curl_init();
    $opts = [
        CURLOPT_URL            => $method === 'GET' && $data ? $url . '?' . http_build_query($data) : $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = http_build_query($data);
    }
    if ($cookieFile) {
        $opts[CURLOPT_COOKIEJAR] = $cookieFile;
        $opts[CURLOPT_COOKIEFILE] = $cookieFile;
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    curl_close($ch);
    return json_decode($raw, true) ?: ['code' => -1, 'msg' => 'invalid response: ' . $raw];
}

function record($name, $ok, $detail = '')
{
    echo '[' . ($ok ? 'PASS' : 'FAIL') . '] ' . $name . ' ' . $detail . PHP_EOL;
}

function db()
{
    $m = new mysqli('127.0.0.1', 'YOUR_DB_NAME', 'YOUR_DB_PASSWORD', 'YOUR_DB_NAME');
    $m->set_charset('utf8mb4');
    return $m;
}

/** 清理验证码发送间隔与 IP 限流（服务端 Redis db 默认为 0） */
function clearRate($email)
{
    if (class_exists('Redis')) {
        try {
            $rds = new Redis();
            $rds->connect('127.0.0.1', 6379, 0);
            foreach (['register', 'reset'] as $scene) {
                $rds->del('sso:verify:last:' . $scene . ':' . md5($email));
            }
            $rds->del('sso:verify:ip:' . md5('127.0.0.1'));
            foreach ($rds->keys('sso:fail:*') as $key) {
                $rds->del($key);
            }
            $rds->close();
        } catch (Exception $e) {
        }
    }
}

// 清理历史测试账号和该邮箱的所有绑定/验证码，避免干扰
$m = db();
$m->query("DELETE FROM fa_sso_user WHERE username IN ('forgot_tester','forgot_no_email','rules_ok','RulesSame','rules_weak') OR email='admin@example.com'");
$m->query("DELETE FROM fa_sso_verify_code WHERE target='admin@example.com'");
$m->close();
clearRate($email);
@unlink($cookie);

// 1. 注册测试账号（新规则：邮箱 + 邮箱验证码）
clearRate($email);
api('POST', '/oauth/sendCode', ['email' => $email, 'scene' => 'register']);
$m = db();
$regCode = $m->query("SELECT code FROM fa_sso_verify_code WHERE target='admin@example.com' AND scene='register' AND used=0 ORDER BY id DESC LIMIT 1")->fetch_assoc()['code'] ?? '';
$m->close();
$r = api('POST', '/oauth/register', [
    'username' => $username,
    'password' => $oldPassword,
    'nickname' => '找回测试',
    'email'    => $email,
    'code'     => $regCode,
]);
record('注册测试账号（带邮箱验证码）', (int)($r['code'] ?? -1) === 0, json_encode($r, JSON_UNESCAPED_UNICODE));

// 2. 登录并确认邮箱回显
$loginData = [
    'username' => $username,
    'password' => $oldPassword,
    'app_id'   => 'demo_site',
    'redirect_uri' => 'http://127.0.0.1:8089/sso/callback.php',
    'state'    => 'test',
];
$r = api('POST', '/oauth/login', $loginData, $cookie);
record('登录测试账号', (int)($r['code'] ?? -1) === 0);
$r = api('GET', '/user/profile', [], $cookie);
record('邮箱回显正确', ($r['data']['email'] ?? '') === $email, json_encode($r['data'] ?? [], JSON_UNESCAPED_UNICODE));

// 3. 创建一个未绑定邮箱的老账号（复制已注册账号的密码哈希）
$m = db();
$hash = $m->query("SELECT password FROM fa_sso_user WHERE username='forgot_tester'")->fetch_assoc()['password'] ?? '';
$now = time();
$m->query("INSERT INTO fa_sso_user (username,nickname,password,email,status,createtime,updatetime) VALUES ('"
    . $m->real_escape_string($noEmailUser) . "','无邮箱账号','" . $m->real_escape_string($hash) . "','',1,$now,$now)");
$m->close();

// 4. 账号不存在
$r = api('POST', '/oauth/forgot', ['account' => 'no_such_user_xyz']);
record('账号不存在提示账号或邮箱不存在', (int)($r['code'] ?? -1) === 1513, json_encode($r, JSON_UNESCAPED_UNICODE));

// 5. 邮箱不存在
$r = api('POST', '/oauth/forgot', ['account' => 'nobody@example.com']);
record('邮箱不存在提示账号或邮箱不存在', (int)($r['code'] ?? -1) === 1513, json_encode($r, JSON_UNESCAPED_UNICODE));

// 6. 账号存在但未绑定邮箱
$r = api('POST', '/oauth/forgot', ['account' => $noEmailUser]);
record('未绑定邮箱账号提示联系管理员', (int)($r['code'] ?? -1) === 1514, json_encode($r, JSON_UNESCAPED_UNICODE));

// 7. 用邮箱发验证码（真实 SMTP 发信）
clearRate($email);
$r = api('POST', '/oauth/forgot', ['account' => $email]);
record('邮箱找回验证码发送成功（真实 SMTP）', (int)($r['code'] ?? -1) === 0, json_encode($r, JSON_UNESCAPED_UNICODE));
record('返回接收邮箱正确', ($r['data']['email'] ?? '') === $email, json_encode($r['data'] ?? [], JSON_UNESCAPED_UNICODE));

// 8. 用账号发验证码（真实 SMTP 发信）
clearRate($email);
$r = api('POST', '/oauth/forgot', ['account' => $username]);
record('账号找回验证码发送成功（真实 SMTP）', (int)($r['code'] ?? -1) === 0, json_encode($r, JSON_UNESCAPED_UNICODE));
record('账号找回返回绑定邮箱', ($r['data']['email'] ?? '') === $email, json_encode($r['data'] ?? [], JSON_UNESCAPED_UNICODE));

// 9. 从数据库读取验证码
$m = db();
$row = $m->query("SELECT code FROM fa_sso_verify_code WHERE target='admin@example.com' AND scene='reset' AND used=0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
$m->close();
$code = $row['code'] ?? '';
record('验证码已生成并落库', $code !== '', 'code=' . $code);

// 10. 错误验证码不能重置
$r = api('POST', '/oauth/resetPassword', [
    'email' => $email, 'code' => '000000' === $code ? '111111' : '000000', 'password' => $newPassword,
]);
record('错误验证码被拒绝', (int)($r['code'] ?? -1) === 1505, 'code=' . ($r['code'] ?? '?'));

// 11. 正确验证码重置密码
$r = api('POST', '/oauth/resetPassword', [
    'email' => $email, 'code' => $code, 'password' => $newPassword,
]);
record('验证码重置密码成功', (int)($r['code'] ?? -1) === 0, json_encode($r, JSON_UNESCAPED_UNICODE));

// 12. 验证码不能重复使用
$r = api('POST', '/oauth/resetPassword', [
    'email' => $email, 'code' => $code, 'password' => $newPassword,
]);
record('验证码一次性消费', (int)($r['code'] ?? -1) === 1505, 'code=' . ($r['code'] ?? '?'));

// 13. 旧密码失效、新密码可登录
@unlink($cookie);
$r = api('POST', '/oauth/login', array_merge($loginData, ['password' => $oldPassword]));
record('重置后旧密码不可登录', (int)($r['code'] ?? -1) === 1013, 'code=' . ($r['code'] ?? '?'));

@unlink($cookie);
$r = api('POST', '/oauth/login', array_merge($loginData, ['password' => $newPassword]));
record('重置后新密码可登录', (int)($r['code'] ?? -1) === 0, 'code=' . ($r['code'] ?? '?'));

// 14. 清理
$m = db();
$m->query("DELETE FROM fa_sso_user WHERE username IN ('forgot_tester','forgot_no_email')");
$m->query("DELETE FROM fa_sso_verify_code WHERE target='admin@example.com'");
$m->close();
clearRate($email);
@unlink($cookie);
echo '测试账号已清理' . PHP_EOL;
