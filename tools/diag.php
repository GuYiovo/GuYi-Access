<?php
/**
 * 临时诊断页（排查 500 用）
 * 访问：/diag.php?k=gycheck_20261129_7f3c
 * 用完请删除本文件。
 */
$KEY = 'gycheck_20261129_7f3c';
if (($_GET['k'] ?? '') !== $KEY) {
    http_response_code(403);
    echo 'forbidden';
    exit;
}

ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/html; charset=utf-8');

$ROOT = __DIR__;
$rows = [];

function d_row(&$rows, $name, $ok, $detail)
{
    $rows[] = [$name, $ok, $detail];
}

$rows[] = ['PHP 版本', true, PHP_VERSION . ' / ' . PHP_SAPI];
$rows[] = ['服务器软件', true, $_SERVER['SERVER_SOFTWARE'] ?? 'unknown'];

foreach (['pdo_mysql', 'openssl', 'json', 'mbstring', 'redis', 'apcu', 'session'] as $ext) {
    $rows[] = ['扩展 ' . $ext, extension_loaded($ext), extension_loaded($ext) ? '已加载' : '缺失'];
}
$rows[] = ['OpenSSL', function_exists('openssl_encrypt'), function_exists('openssl_encrypt') ? '可用' : '不可用'];

$files = [
    'config/config.php',
    'app/Infrastructure/Database/Database.php',
    'app/Infrastructure/Crypto/GyCrypto.php',
    'app/Infrastructure/Cache/SharedStore.php',
    'app/Api/GyProtocol.php',
    'app/Api/ApiCodes.php',
    'app/Api/Verify.php',
    'app/Auth/LoginController.php',
    'resources/lang/admin.php',
    'resources/views/auth/login.php',
];
foreach ($files as $f) {
    $p = $ROOT . '/' . $f;
    $ok = is_file($p);
    $rows[] = ['文件 ' . $f, $ok, $ok ? (filesize($p) . ' 字节 · sha1 ' . substr(sha1_file($p), 0, 10)) : '缺失'];
}

// 依次尝试加载，捕获错误
$steps = [];
$try = function ($label, callable $fn) use (&$steps) {
    try {
        $r = $fn();
        $steps[] = [$label, true, is_string($r) ? $r : 'OK'];
    } catch (Throwable $e) {
        $steps[] = [$label, false, get_class($e) . ': ' . $e->getMessage()];
    }
};

$try('加载 config.php', function () use ($ROOT) {
    require_once $ROOT . '/config/config.php';
    return 'DB_INSTALLED_CHECK=' . (defined('DB_INSTALLED_CHECK') ? 'yes' : 'no')
         . ' / BASE_PATH=' . (defined('BASE_PATH') ? BASE_PATH : 'undefined');
});

$try('加载 Database.php', function () use ($ROOT) {
    require_once $ROOT . '/app/Infrastructure/Database/Database.php';
    return class_exists('Database') ? 'Database 类已定义' : 'Database 类缺失';
});

$try('连接数据库', function () use ($ROOT) {
    require_once $ROOT . '/app/Infrastructure/Database/Database.php';
    $db = new Database();
    $tables = $db->pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $need = ['api_nonces', 'api_sessions', 'applications'];
    $missing = array_diff($need, $tables);
    return '表数量 ' . count($tables) . ($missing ? '，缺少：' . implode(',', $missing) : '，关键表齐全');
});

$try('加载语言包', function () use ($ROOT) {
    require_once $ROOT . '/resources/lang/admin.php';
    global $sys_lang;
    return 'sys_lang=' . ($sys_lang ?? 'undefined') . '，词条 ' . count($GLOBALS['i18n_dict'] ?? []) . ' 条，t()=' . (function_exists('t') ? '有' : '无');
});

$try('加载 GyCrypto', function () use ($ROOT) {
    require_once $ROOT . '/app/Infrastructure/Crypto/GyCrypto.php';
    return class_exists('GyCrypto') ? 'GyCrypto 可用' : 'GyCrypto 缺失';
});

$try('加载 GyProtocol', function () use ($ROOT) {
    require_once $ROOT . '/app/Api/GyProtocol.php';
    return class_exists('GyProtocol') ? 'GyProtocol 可用' : 'GyProtocol 缺失';
});

$try('Session 可用性', function () {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    $path = session_save_path() ?: sys_get_temp_dir();
    return 'status=' . session_status()
         . '，save_path=' . $path
         . '，可写=' . (is_writable($path) ? 'yes' : 'no')
         . '，session_id=' . (session_id() !== '' ? 'ok' : 'empty');
});

$try('输出缓冲', function () {
    $opened = @ob_start();
    $level = ob_get_level();
    if ($opened) @ob_end_clean();
    return 'ob_get_level=' . $level . '，output_buffering=' . ini_get('output_buffering');
});

$try('登录视图可读', function () use ($ROOT) {
    $v = $ROOT . '/resources/views/auth/login.php';
    return is_readable($v) ? ('可读，' . filesize($v) . ' 字节') : '不可读';
});

$err = error_get_last();
?>
<!DOCTYPE html>
<html lang="zh-CN"><head><meta charset="utf-8"><title>GuYi 诊断</title>
<style>
body{font-family:-apple-system,"Segoe UI","Microsoft YaHei",sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:28px;}
h1{font-size:20px;margin:0 0 6px;}
p.tip{color:#64748b;font-size:13px;margin:0 0 20px;}
table{border-collapse:collapse;width:100%;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 6px 24px rgba(15,23,42,.06);margin-bottom:22px;}
th,td{padding:10px 14px;text-align:left;font-size:13px;border-bottom:1px solid #eef2f7;}
th{background:#f1f5f9;font-size:12px;letter-spacing:.4px;text-transform:uppercase;color:#475569;}
.ok{color:#059669;font-weight:600;}.bad{color:#dc2626;font-weight:600;}
code{font-family:Consolas,monospace;font-size:12px;}
</style></head><body>
<h1>GuYi Access 诊断</h1>
<p class="tip">本页仅用于排查 500，请勿长期保留在服务器上。</p>

<table>
<tr><th>项目</th><th>结果</th><th>详情</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
    <td><?= htmlspecialchars($r[0]) ?></td>
    <td class="<?= $r[1] ? 'ok' : 'bad' ?>"><?= $r[1] ? 'OK' : 'FAIL' ?></td>
    <td><code><?= htmlspecialchars((string)$r[2]) ?></code></td>
</tr>
<?php endforeach; ?>
</table>

<table>
<tr><th>加载步骤</th><th>结果</th><th>详情</th></tr>
<?php foreach ($steps as $s): ?>
<tr>
    <td><?= htmlspecialchars($s[0]) ?></td>
    <td class="<?= $s[1] ? 'ok' : 'bad' ?>"><?= $s[1] ? 'OK' : 'FAIL' ?></td>
    <td><code><?= htmlspecialchars((string)$s[2]) ?></code></td>
</tr>
<?php endforeach; ?>
</table>

<?php if ($err): ?>
<table>
<tr><th>最后一次 PHP 错误</th></tr>
<tr><td><code><?= htmlspecialchars($err['message'] . ' @ ' . $err['file'] . ':' . $err['line']) ?></code></td></tr>
</table>
<?php endif; ?>
</body></html>
