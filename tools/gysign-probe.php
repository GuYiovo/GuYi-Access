<?php
/**
 * GuYi Access 通讯自检探针（服务器端）
 * ------------------------------------------------------------------
 * 用途：在服务器上直接判断 401 到底是「密钥不对」还是「服务端是旧版协议」。
 * 用法：上传到站点根目录，浏览器打开
 *   https://你的域名/gysign-probe.php?k=gyprobe_20261129&app=gy_XXXX&s=你的AppSecret
 * 看完请删除本文件。
 */
$TOKEN = 'gyprobe_20261129';
if ((string)($_GET['k'] ?? '') !== $TOKEN) {
    http_response_code(404);
    exit('404');
}
header('Content-Type: text/plain; charset=utf-8');

$appKey = trim((string)($_GET['app'] ?? ''));
$secret = trim((string)($_GET['s'] ?? ''));
$url    = trim((string)($_GET['url'] ?? ''));

echo "=== GuYi Access 通讯自检 ===\n";
echo 'PHP: ' . PHP_VERSION . '  openssl: ' . (function_exists('openssl_encrypt') ? 'yes' : 'NO') . '  curl: ' . (function_exists('curl_init') ? 'yes' : 'no') . "\n\n";

if ($appKey === '') {
    echo "缺少参数 app（你的 App Key）\n";
    exit;
}

/* ---------- 1. 服务端代码版本 ---------- */
echo "--- 1. 服务端代码版本 ---\n";
$cryptoFile = __DIR__ . '/app/Infrastructure/Crypto/GyCrypto.php';
$protoFile  = __DIR__ . '/app/Api/GyProtocol.php';
$oldCrypto  = __DIR__ . '/app/Infrastructure/Crypto/Gy4Crypto.php';
$oldProto   = __DIR__ . '/app/Api/GyProtocol4.php';

foreach ([$cryptoFile, $protoFile] as $f) {
    echo (is_file($f) ? '[OK]   ' : '[缺失] ') . str_replace(__DIR__ . '/', '', $f) . (is_file($f) ? '  ' . filesize($f) . ' 字节' : '') . "\n";
}
echo (is_file($oldCrypto) ? "[注意] 仍存在旧文件 Gy4Crypto.php，建议删除\n" : '');
echo (is_file($oldCrypto) || is_file($oldProto) ? "[注意] 目录里还有 Gy4 时代的旧文件\n" : '');

$marker = '未知';
if (is_file($cryptoFile)) {
    $src = (string)file_get_contents($cryptoFile);
    if (strpos($src, "const PREFIX  = 'GYSIGN'") !== false || strpos($src, 'GYSIGN') !== false) $marker = 'GYSIGN（新版）';
    if (strpos($src, 'GY4' . "\n") !== false) $marker = 'GY4（旧版）';
}
echo "协议标记: {$marker}\n\n";

/* ---------- 2. 应用与密钥 ---------- */
echo "--- 2. 应用与密钥 ---\n";
require_once __DIR__ . '/app/Infrastructure/Database/Database.php';

try {
    $db = new Database();
} catch (Throwable $e) {
    echo '数据库连接失败：' . $e->getMessage() . "\n";
    exit;
}

$stmt = $db->pdo->prepare("SELECT id, app_name, app_key, api_secret, status, key_version FROM applications WHERE app_key = ?");
$stmt->execute([$appKey]);
$app = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$app) {
    echo "✘ 数据库里没有这个 App Key：{$appKey}\n";
    echo "  库里现有的 Key（前 8 位）：\n";
    $rows = $db->pdo->query("SELECT app_key, app_name FROM applications ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo '   - ' . substr($r['app_key'], 0, 8) . '…  ' . $r['app_name'] . "\n";
    }
    exit;
}

echo "✔ 找到应用：{$app['app_name']}（id={$app['id']}）\n";
echo '  状态：' . ($app['status'] == 1 ? '正常' : '已禁用') . "   key_version=" . ($app['key_version'] ?? '-') . "\n";
$dbSecret = (string)$app['api_secret'];
echo '  数据库 Secret 长度：' . strlen($dbSecret) . '   指纹：' . substr(hash('sha256', $dbSecret), 0, 12) . "\n";

$useSecret = $secret !== '' ? $secret : $dbSecret;
if ($secret !== '') {
    echo '  你提供的 Secret 长度：' . strlen($secret) . '   指纹：' . substr(hash('sha256', $secret), 0, 12) . "\n";
    echo '  是否与数据库一致：' . (hash_equals($dbSecret, $secret) ? "✔ 一致\n" : "✘ 不一致 ← 这就是 401 的原因\n");
}
echo "\n";

/* ---------- 3. 通讯设置 ---------- */
echo "--- 3. 后台通讯设置 ---\n";
try {
    $conf = $db->getSystemSettings();
    foreach (['api_mode', 'api_suites', 'api_encoding', 'api_window', 'api_replay', 'api_compat_until'] as $k) {
        if (isset($conf[$k])) echo "  {$k} = " . (is_scalar($conf[$k]) ? $conf[$k] : json_encode($conf[$k])) . "\n";
    }
} catch (Throwable $e) {
    echo '  读取失败：' . $e->getMessage() . "\n";
}
echo "\n";

/* ---------- 4. 端到端签名请求 ---------- */
echo "--- 4. 端到端签名请求（用上面的 Secret 自签一次，模拟客户端） ---\n";
if (!class_exists('GyCrypto')) {
    echo "GyCrypto 未加载，无法继续\n";
    exit;
}

$suite = 'aes256cbc-hmac256';
$enc   = 'b64u';
$ts    = (string)time();
$n     = bin2hex(random_bytes(8));
$plain = json_encode(['action' => 'vars'], JSON_UNESCAPED_UNICODE);

$keys = GyCrypto::derive_keys($useSecret, $appKey);
$p = GyCrypto::seal($suite, ['enc' => $keys['req_enc'], 'mac' => $keys['req_mac']], $ts, $n, $plain, $enc);
if ($p === false) {
    echo "本地加密失败（openssl 不可用？）\n";
    exit;
}
$sig = GyCrypto::sign($keys['req_mac'], GyCrypto::VERSION, $appKey, $ts, $n, $suite, $p);
$body = json_encode([
    'v' => GyCrypto::VERSION, 'kid' => $appKey, 'ts' => $ts, 'n' => $n,
    'enc' => $suite, 'p' => $p, 'sig' => $sig,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

if ($url === '') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $url = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/Verifyfile/api.php';
}
echo "请求地址：{$url}\n";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT => 15,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
]);
$raw = curl_exec($ch);
$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

if ($raw === false) {
    echo "请求失败：{$err}\n";
    exit;
}
echo "HTTP {$code}\n";
echo "原始返回：" . substr($raw, 0, 600) . "\n\n";

$resp = json_decode((string)$raw, true);
if (!is_array($resp)) {
    echo "返回不是 JSON。\n";
    echo "判断：\n";
    echo "  · 若内容是 PHP 报错 → 服务端代码没传全或权限问题\n";
    echo "  · 若是 HTML 登录页/WAF 页 → 请求被拦或路径不对\n";
    exit;
}

echo "解析结果：\n";
echo '  code = ' . ($resp['code'] ?? '-') . "\n";
echo '  msg  = ' . ($resp['msg'] ?? '-') . "\n";

if (isset($resp['p'], $resp['v'], $resp['enc'], $resp['sig'])) {
    $rts = (string)$resp['ts'];
    $rn  = (string)$resp['n'];
    $rsuite = (string)$resp['enc'];
    $okSig = GyCrypto::verify_sign($keys['res_mac'], GyCrypto::VERSION, $appKey, $rts, $rn, $rsuite, $resp['p'], $resp['sig']);
    echo '  响应验签：' . ($okSig ? "✔ 通过" : "✘ 失败") . "\n";
    $plainText = GyCrypto::open($rsuite, ['enc' => $keys['res_enc'], 'mac' => $keys['res_mac']], $rts, $rn, $resp['p'], 'b64u');
    if ($plainText !== false) {
        echo "  解密内容：" . substr($plainText, 0, 400) . "\n";
    }
}

echo "\n--- 结论 ---\n";
$c = (int)($resp['code'] ?? 0);
$m = (string)($resp['msg'] ?? '');
if ($c === 200) {
    echo "✔ 服务端用这组密钥验证通过，说明服务器与密钥都没问题。\n";
    echo "  → 客户端仍 401 的话，问题在易语言侧（模块版本 / 配置被覆盖 / Secret 带空格）。\n";
} elseif ($c === 401) {
    if (strpos($m, '签名') !== false) {
        echo "✘ 服务端拒绝签名。刚才 Secret 是否一致上面已写明：\n";
        echo "  · 不一致 → 后台换过盐，把最新 Secret 填回客户端\n";
        echo "  · 一致   → 服务端协议标记为 {$marker}，客户端模块必须与它同版本\n";
    } else {
        echo "✘ 业务/身份层拒绝：{$m}\n";
    }
} else {
    echo "返回 {$c}：{$m}\n";
}
echo "\n（自检完成，记得删除本文件）\n";
