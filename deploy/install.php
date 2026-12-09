<?php
/**
 * 科城信息统一登录门户 - 环境检测与配置安装页
 * 放置位置：FastAdmin 项目 public/install.php
 * 安装完成后请立即删除此文件。
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
$lockFile = $root . '/application/admin/command/Install/install.lock';
$selfLock = $root . '/install.lock';

function h($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function envVal($v)
{
    return '"' . str_replace(array('\\', '"'), array('\\\\', '\\"'), (string)$v) . '"';
}

function randomAlpha($len)
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

function checkEnv($root)
{
    $checks = array();

    $ok = version_compare(PHP_VERSION, '7.4.0', '>=');
    $checks[] = array('PHP 版本 >= 7.4', $ok, PHP_VERSION);

    $required = array('pdo_mysql', 'curl', 'mbstring', 'openssl', 'redis');
    foreach ($required as $ext) {
        $loaded = extension_loaded($ext);
        $checks[] = array('PHP 扩展 ' . $ext, $loaded, $loaded ? '已加载' : '未加载');
    }

    $writables = array(
        '项目根目录' => $root,
        'public 目录' => $root . '/public',
        'application 目录' => $root . '/application',
        'runtime 目录' => $root . '/runtime',
        '配置文件 application/config.php' => $root . '/application/config.php',
        '安装锁目录' => $root . '/application/admin/command/Install',
    );
    foreach ($writables as $label => $path) {
        $ok = is_dir($path) ? is_writable($path) : (file_exists($path) && is_writable($path));
        $checks[] = array($label . ' 可写', $ok, $ok ? '可写' : '不可写或不存在');
    }

    $fastSql = $root . '/application/admin/command/Install/fastadmin.sql';
    $ssoSql = $root . '/database/install.sql';
    $checks[] = array('FastAdmin 安装 SQL', is_file($fastSql), is_file($fastSql) ? '已找到' : '缺少 ' . $fastSql);
    $checks[] = array('SSO 安装 SQL', is_file($ssoSql), is_file($ssoSql) ? '已找到' : '缺少 ' . $ssoSql);

    return $checks;
}

function allOk($checks)
{
    foreach ($checks as $c) {
        if (!$c[1]) {
            return false;
        }
    }
    return true;
}

function testMysql($host, $port, $user, $pass, $dbname = '')
{
    $dsn = 'mysql:host=' . $host . ';port=' . (int)$port . ';charset=utf8mb4';
    if ($dbname !== '') {
        $dsn .= ';dbname=' . $dbname;
    }
    $pdo = new PDO($dsn, $user, $pass, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));
    $pdo->query('SELECT 1');
    return $pdo;
}

function testRedis($host, $port, $pass, $db)
{
    $redis = new Redis();
    if (!$redis->connect($host, (int)$port, 3)) {
        throw new Exception('无法连接 Redis：' . $host . ':' . $port);
    }
    if ($pass !== '') {
        $redis->auth($pass);
    }
    $redis->select((int)$db);
    if ($redis->ping() !== true) {
        throw new Exception('Redis 未返回 PONG');
    }
    return true;
}

function renderPage($checks, $message = '', $success = null)
{
    $canInstall = allOk($checks);
    $old = isset($_POST) ? $_POST : array();
    $val = function ($key, $default = '') use ($old) {
        return h(isset($old[$key]) ? $old[$key] : $default);
    };
    ?>
<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>科城信息统一登录门户 · 安装向导</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#F2F7FF;color:#1F2937;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif;-webkit-font-smoothing:antialiased}
  .wrap{max-width:860px;margin:0 auto;padding:32px 16px 56px}
  .brand{display:flex;align-items:center;gap:12px;margin-bottom:20px}
  .mark{width:44px;height:44px;border-radius:12px;background:#1677FF;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:600}
  .brand-name{font-size:20px;font-weight:600;color:#164B8A}
  .brand-sub{font-size:12px;color:#8A94A6;letter-spacing:1px;margin-top:3px}
  .card{background:#fff;border-radius:18px;padding:30px 32px;box-shadow:0 18px 50px rgba(22,75,138,.12)}
  h1{font-size:24px;margin:0 0 6px;color:#1F2937}
  .desc{color:#8A94A6;font-size:13px;margin:0 0 24px}
  h2{font-size:16px;margin:0 0 14px;color:#164B8A}
  .checks{display:grid;gap:8px;margin-bottom:26px}
  .check{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;border:1px solid #EEF2F8;border-radius:10px;background:#FBFCFF;font-size:13px}
  .check span:last-child{color:#8A94A6}
  .ok{color:#16A34A!important;font-weight:600}
  .bad{color:#DC2626!important;font-weight:600}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  .field{display:flex;flex-direction:column;gap:6px}
  .field.full{grid-column:1/-1}
  label{font-size:13px;color:#4B5563;font-weight:500}
  input{height:44px;border:1px solid #DCE6F2;border-radius:10px;padding:0 12px;font-size:14px;background:#FBFCFF;outline:none}
  input:focus{border-color:#1677FF;box-shadow:0 0 0 3px rgba(22,119,255,.12);background:#fff}
  button{height:46px;border:0;border-radius:10px;background:#1677FF;color:#fff;font-size:16px;font-weight:600;cursor:pointer;width:100%;box-shadow:0 8px 20px rgba(22,119,255,.2)}
  button:disabled{background:#A7B0C0;box-shadow:none;cursor:not-allowed}
  .msg{padding:12px 14px;border-radius:10px;margin-bottom:18px;font-size:13px;line-height:1.7}
  .msg.error{background:#FEF2F2;color:#B91C1C;border:1px solid #FECACA}
  .msg.info{background:#EFF6FF;color:#1D4ED8;border:1px solid #BFDBFE}
  .msg.success{background:#F0FDF4;color:#15803D;border:1px solid #BBF7D0}
  .hint{font-size:12px;color:#8A94A6;line-height:1.7;margin-top:16px}
  code{background:#F2F7FF;padding:2px 6px;border-radius:5px;color:#164B8A}
  @media(max-width:640px){.card{padding:24px 20px}.grid{grid-template-columns:1fr}.wrap{padding:20px 12px 40px}}
</style>
</head>
<body>
<div class="wrap">
  <div class="brand">
    <div class="mark">科</div>
    <div><div class="brand-name">科城信息</div><div class="brand-sub">统一登录门户</div></div>
  </div>
  <div class="card">
    <h1>环境检测与配置安装</h1>
    <p class="desc">安装程序会自动检测运行环境、创建数据库、导入 FastAdmin 与统一登录数据表，并生成后台入口。</p>

    <?php if ($message !== '') : ?>
      <div class="msg <?php echo $success ? 'success' : 'error'; ?>"><?php echo nl2br(h($message)); ?></div>
    <?php endif; ?>

    <?php if ($success) : ?>
      <h2>安装完成</h2>
      <p class="hint">
        后台地址：<code><?php echo h($success['url']); ?></code><br>
        管理员：<?php echo h($success['username']); ?> / <?php echo h($success['password']); ?><br>
        请立即删除 <code>public/install.php</code>，避免被再次访问。
      </p>
    <?php else : ?>
      <h2>一、环境检测</h2>
      <div class="checks">
        <?php foreach ($checks as $c) : ?>
          <div class="check"><span><?php echo h($c[0]); ?></span><span class="<?php echo $c[1] ? 'ok' : 'bad'; ?>"><?php echo $c[1] ? '通过' : '失败'; ?> · <?php echo h($c[2]); ?></span></div>
        <?php endforeach; ?>
      </div>

      <h2>二、数据库与站点配置</h2>
      <form method="post" action="">
        <div class="grid">
          <div class="field"><label>数据库地址</label><input name="db_host" value="<?php echo $val('db_host', '127.0.0.1'); ?>" required></div>
          <div class="field"><label>数据库端口</label><input name="db_port" value="<?php echo $val('db_port', '3306'); ?>" required></div>
          <div class="field"><label>数据库名</label><input name="db_name" value="<?php echo $val('db_name'); ?>" required></div>
          <div class="field"><label>表前缀</label><input name="db_prefix" value="<?php echo $val('db_prefix', 'fa_'); ?>" required></div>
          <div class="field"><label>数据库用户</label><input name="db_user" value="<?php echo $val('db_user'); ?>" required></div>
          <div class="field"><label>数据库密码</label><input type="password" name="db_pass" value="<?php echo $val('db_pass'); ?>"></div>
          <div class="field"><label>站点名称</label><input name="site_name" value="<?php echo $val('site_name', '科城信息统一登录门户'); ?>" required></div>
          <div class="field"><label>管理员账号</label><input name="admin_user" value="<?php echo $val('admin_user', 'admin'); ?>" required></div>
          <div class="field"><label>管理员密码（6-16 位）</label><input type="password" name="admin_pass" required></div>
          <div class="field"><label>管理员邮箱</label><input name="admin_email" value="<?php echo $val('admin_email', 'admin@kecheng.com'); ?>" required></div>
          <div class="field"><label>Redis 地址</label><input name="redis_host" value="<?php echo $val('redis_host', '127.0.0.1'); ?>" required></div>
          <div class="field"><label>Redis 端口</label><input name="redis_port" value="<?php echo $val('redis_port', '6379'); ?>" required></div>
          <div class="field"><label>Redis 密码（留空表示无密码）</label><input type="password" name="redis_pass" value="<?php echo $val('redis_pass'); ?>"></div>
          <div class="field"><label>Redis 库序号</label><input name="redis_db" value="<?php echo $val('redis_db', '0'); ?>" required></div>
        </div>
        <div style="margin-top:22px"><button type="submit" <?php echo $canInstall ? '' : 'disabled'; ?>>开始安装</button></div>
      </form>
      <p class="hint">安装前请确保数据库为空或可覆盖。安装程序会生成随机后台入口文件名，请在安装成功后记录。</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
<?php
}

$checks = checkEnv($root);
$success = null;
$message = '';

if (is_file($lockFile) || is_file($selfLock)) {
    renderPage($checks, '系统似乎已经安装过。若确认需要重新安装，请删除 application/admin/command/Install/install.lock 和 install.lock 后再访问本页。');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!allOk($checks)) {
            throw new Exception('环境检测未全部通过，请先处理上方失败项。');
        }

        $dbHost = trim($_POST['db_host']);
        $dbPort = (int)$_POST['db_port'];
        $dbName = trim($_POST['db_name']);
        $dbUser = trim($_POST['db_user']);
        $dbPass = isset($_POST['db_pass']) ? $_POST['db_pass'] : '';
        $prefix = trim($_POST['db_prefix']);
        $siteName = trim($_POST['site_name']);
        $adminUser = trim($_POST['admin_user']);
        $adminPass = isset($_POST['admin_pass']) ? $_POST['admin_pass'] : '';
        $adminEmail = trim($_POST['admin_email']);
        $redisHost = trim($_POST['redis_host']);
        $redisPort = (int)$_POST['redis_port'];
        $redisPass = isset($_POST['redis_pass']) ? $_POST['redis_pass'] : '';
        $redisDb = (int)$_POST['redis_db'];

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            throw new Exception('数据库名只能包含字母、数字和下划线。');
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $prefix)) {
            throw new Exception('表前缀只能包含字母、数字和下划线。');
        }
        if (!preg_match('/^\w{3,16}$/', $adminUser)) {
            throw new Exception('管理员账号需为 3-16 位字母、数字或下划线。');
        }
        if (strlen($adminPass) < 6 || strlen($adminPass) > 16) {
            throw new Exception('管理员密码需为 6-16 位。');
        }
        if ($siteName === '') {
            throw new Exception('请填写站点名称。');
        }

        testRedis($redisHost, $redisPort, $redisPass, $redisDb);

        // 已有数据库时直接连接；不存在或无权直接连接时才尝试创建
        try {
            $pdo = testMysql($dbHost, $dbPort, $dbUser, $dbPass, $dbName);
        } catch (Exception $connectError) {
            $pdo = testMysql($dbHost, $dbPort, $dbUser, $dbPass);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $pdo = testMysql($dbHost, $dbPort, $dbUser, $dbPass, $dbName);
        }

        $stmt = $pdo->query("SHOW TABLES LIKE '" . $prefix . "admin'");
        if ($stmt && $stmt->fetchColumn()) {
            throw new Exception('检测到目标库已有 FastAdmin 数据表，为避免覆盖，请换一个空数据库或清理后重试。');
        }

        $fastSql = file_get_contents($root . '/application/admin/command/Install/fastadmin.sql');
        $ssoSql = file_get_contents($root . '/database/install.sql');
        $fastSql = str_replace('`fa_', '`' . $prefix, $fastSql);
        $ssoSql = str_replace('`fa_', '`' . $prefix, $ssoSql);

        $pdo->exec($fastSql);
        $pdo->exec($ssoSql);

        $env = "[app]\n"
            . "debug = false\n"
            . "trace = false\n\n"
            . "[database]\n"
            . "hostname = " . envVal($dbHost) . "\n"
            . "database = " . envVal($dbName) . "\n"
            . "username = " . envVal($dbUser) . "\n"
            . "password = " . envVal($dbPass) . "\n"
            . "hostport = " . envVal($dbPort) . "\n"
            . "prefix = " . envVal($prefix) . "\n\n"
            . "[redis]\n"
            . "host = " . envVal($redisHost) . "\n"
            . "port = " . envVal($redisPort) . "\n"
            . "password = " . envVal($redisPass) . "\n"
            . "db = " . envVal($redisDb) . "\n";
        if (file_put_contents($root . '/.env', $env) === false) {
            throw new Exception('无法写入 .env，请检查项目根目录权限。');
        }

        $salt = substr(md5(uniqid(true)), 0, 6);
        $hash = md5(md5($adminPass) . $salt);
        $stmt = $pdo->prepare('UPDATE `' . $prefix . 'admin` SET username=?, nickname=?, email=?, password=?, salt=? WHERE id=1');
        $stmt->execute(array($adminUser, $adminUser, $adminEmail, $hash, $salt));

        $userSalt = substr(md5(uniqid(true) . 'u'), 0, 6);
        $userHash = md5(md5(randomAlpha(12)) . $userSalt);
        $stmt = $pdo->prepare('UPDATE `' . $prefix . 'user` SET password=?, salt=? WHERE id=1');
        $stmt->execute(array($userHash, $userSalt));

        $stmt = $pdo->prepare('UPDATE `' . $prefix . 'config` SET value=? WHERE name=?');
        $stmt->execute(array($siteName, 'name'));

        $siteFile = $root . '/application/extra/site.php';
        if (is_file($siteFile) && is_writable($siteFile)) {
            $siteConfig = include $siteFile;
            if (is_array($siteConfig)) {
                $siteConfig['name'] = $siteName;
                file_put_contents($siteFile, "<?php\n\nreturn " . var_export($siteConfig, true) . ";\n");
            }
        }

        $adminName = randomAlpha(10) . '.php';
        $adminFile = $root . '/public/admin.php';
        if (is_file($adminFile) && !rename($adminFile, $root . '/public/' . $adminName)) {
            throw new Exception('无法生成后台入口文件，请检查 public 目录权限。');
        }

        if (file_put_contents($lockFile, '1') === false) {
            throw new Exception('无法写入安装锁文件，请检查 application/admin/command/Install 目录权限。');
        }

        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        $success = array(
            'url' => $scriptDir . '/' . $adminName,
            'username' => $adminUser,
            'password' => $adminPass,
        );
    } catch (Exception $e) {
        $message = '安装失败：' . $e->getMessage();
    }
}

renderPage($checks, $message, $success);
