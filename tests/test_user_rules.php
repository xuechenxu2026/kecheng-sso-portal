<?php
/**
 * 新增规则端到端实测：注册邮箱验证码 / 邮箱唯一 / 密码规则 / 邮件配置读取 / 后台页面
 * 运行：php tests/test_user_rules.php
 */

$base = 'http://127.0.0.1:8088/api';
$cookie = sys_get_temp_dir() . '/sso_rules_test.cookie';
$email = 'admin@example.com';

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

function codeOf($email, $scene)
{
    $m = db();
    $esc = $m->real_escape_string($email);
    $r = $m->query("SELECT code FROM fa_sso_verify_code WHERE target='$esc' AND scene='$scene' AND used=0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
    $m->close();
    return $r['code'] ?? '';
}

// 清理
$m = db();
$m->query("DELETE FROM fa_sso_user WHERE username IN ('rules_weak','RulesSame','rules_ok','rules_dup')");
$m->query("DELETE FROM fa_sso_verify_code WHERE target LIKE 'rules%'");
$m->close();
// 清理测试邮箱的发送间隔限制，保证脚本可重复运行
if (class_exists('Redis')) {
    try {
        $r = new \Redis();
        $r->connect('127.0.0.1', 6379, 2);
        $r->del('sso:verify:last:register:' . md5($email));
        $r->del('sso:verify:last:login:' . md5($email));
        $r->close();
    } catch (\Exception $e) {
        // 忽略
    }
}
@unlink($cookie);

// 1. 弱密码：无大写
$r = api('POST', '/oauth/register', ['username' => 'rules_weak', 'password' => 'abcdefgh', 'email' => $email, 'code' => '000000']);
record('弱密码（无大写）被拒绝', (int)($r['code'] ?? -1) === 1510, 'code=' . ($r['code'] ?? '?') . ' ' . ($r['msg'] ?? ''));

// 2. 密码与账号相同（账号含大小写，先通过复杂度校验，再命中"不能相同"规则）
$r = api('POST', '/oauth/register', ['username' => 'RulesSame', 'password' => 'RulesSame', 'email' => $email, 'code' => '000000']);
record('密码与账号相同被拒绝', (int)($r['code'] ?? -1) === 1511, 'code=' . ($r['code'] ?? '?') . ' ' . ($r['msg'] ?? ''));

// 3. 发送注册验证码（真实 SMTP）
$r = api('POST', '/oauth/sendCode', ['email' => $email, 'scene' => 'register']);
record('注册验证码发送成功', (int)($r['code'] ?? -1) === 0, json_encode($r, JSON_UNESCAPED_UNICODE));
$code = codeOf($email, 'register');
record('验证码已落库', $code !== '', 'code=' . $code);

// 4. 错误验证码注册失败
$r = api('POST', '/oauth/register', ['username' => 'rules_ok', 'password' => 'PassWord123', 'email' => $email, 'code' => '000000' === $code ? '111111' : '000000']);
record('错误验证码注册被拒绝', (int)($r['code'] ?? -1) === 1505, 'code=' . ($r['code'] ?? '?'));

// 5. 正确信息注册成功
$r = api('POST', '/oauth/register', ['username' => 'rules_ok', 'password' => 'PassWord123', 'nickname' => '规则测试', 'email' => $email, 'code' => $code]);
record('合规信息注册成功', (int)($r['code'] ?? -1) === 0, json_encode($r, JSON_UNESCAPED_UNICODE));

// 6. 邮箱唯一（应用层）：第二个账号用同邮箱
$r2 = api('POST', '/oauth/sendCode', ['email' => $email, 'scene' => 'register']);
record('已占用邮箱发送注册验证码被拒绝', (int)($r2['code'] ?? -1) === 1508, 'code=' . ($r2['code'] ?? '?'));

// 7. 数据库已无唯一索引
$m = db();
$idx = $m->query("SHOW INDEX FROM fa_sso_user WHERE Key_name='uk_email'")->num_rows;
$idx2 = $m->query("SHOW INDEX FROM fa_sso_user WHERE Key_name='idx_email'")->num_rows;
$m->close();
record('邮箱唯一索引已改为普通索引', $idx === 0 && $idx2 === 1, "uk_email=$idx, idx_email=$idx2");

// 8. 后台配置读取（从 fa_config）
$m = db();
$host = $m->query("SELECT value FROM fa_config WHERE name='sso_mail_host'")->fetch_assoc()['value'] ?? '';
$m->close();
record('后台邮件配置已入库', $host === 'smtp.exmail.qq.com', 'host=' . $host);

// 9. 后台页面可访问（入口存在）
$entry = 'http://127.0.0.1:8088/UWiGjIJxuE.php';
$ch = curl_init($entry);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => true]);
curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
record('后台入口可访问', $status === 200, 'HTTP ' . $status);

// 10. 密码规则对个人中心修改密码生效
$login = api('POST', '/oauth/login', [
    'username' => 'rules_ok', 'password' => 'PassWord123',
    'app_id' => 'demo_site', 'redirect_uri' => 'http://127.0.0.1:8089/sso/callback.php', 'state' => 't',
], $cookie);
record('测试账号登录成功', (int)($login['code'] ?? -1) === 0);
$r = api('POST', '/user/password', ['old_password' => 'PassWord123', 'new_password' => 'abcdefgh'], $cookie);
record('修改密码同样执行复杂度规则', (int)($r['code'] ?? -1) === 1510, 'code=' . ($r['code'] ?? '?'));

// 清理
$m = db();
$m->query("DELETE FROM fa_sso_user WHERE username IN ('rules_weak','RulesSame','rules_ok','rules_dup')");
$m->query("DELETE FROM fa_sso_verify_code WHERE target LIKE 'rules%'");
$m->close();
@unlink($cookie);
echo '测试账号已清理' . PHP_EOL;
