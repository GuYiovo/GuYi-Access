<?php
ini_set('display_errors', 0); 
error_reporting(0);

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/app/Infrastructure/Database/Database.php';

// 排查开关：只有在 diag.php 存在且 key 匹配时才把错误显示出来
$__gyDiagKey = 'gycheck_20261129_7f3c';
if (isset($_GET['debug']) && $_GET['debug'] === $__gyDiagKey) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}

// 致命错误写入服务器错误日志，方便定位 500（不会显示给访客）
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log('[GuYi login] ' . $e['message'] . ' @ ' . $e['file'] . ':' . $e['line']);
    }
});

// 语言包缺失时不应让登录页直接 500
$__gyLang = dirname(__DIR__, 2) . '/resources/lang/admin.php';
if (is_file($__gyLang)) {
    require_once $__gyLang;
}
if (isset($sys_lang) && $sys_lang === 'en' && function_exists('translate_output_buffer')) {
    ob_start('translate_output_buffer');
}

// 强制设置 session cookie 作用于全站路径，避免子目录导致会话丢失（CSRF 校验失败“页面已过期”）
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
       || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
       || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
        'lifetime' => 315360000,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
} else {
    session_set_cookie_params(315360000, '/', '', $secure, true);
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try { $db = new Database(); } catch (Throwable $e) {
    die("系统维护中，请稍后重试。");
}

if (empty($_SESSION['csrf_token'])) {
    try {
        if (function_exists('random_bytes')) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } 
        else { $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true)); }
    } catch (Exception $e) { $_SESSION['csrf_token'] = md5(uniqid()); }
}
$csrf_token = $_SESSION['csrf_token'];

$is_trusted = false;
try {
    $adminHashFingerprint = md5((string)$db->getAdminHash());
    if (isset($_COOKIE['admin_trust'])) {
        $parts = explode('|', $_COOKIE['admin_trust']);
        if (count($parts) === 2) {
            list($payload, $sign) = $parts;
            if (hash_equals(hash_hmac('sha256', $payload, SYS_SECRET), $sign)) {
                $data = json_decode(base64_decode($payload), true);
                if ($data && isset($data['exp'], $data['ua'], $data['ph']) && 
                    $data['exp'] > time() && 
                    $data['ua'] === md5($_SERVER['HTTP_USER_AGENT']) && 
                    hash_equals($data['ph'], $adminHashFingerprint)) {
                    $is_trusted = true;
                    $_SESSION['admin_logged_in'] = true; 
                    session_regenerate_id(true); 
                    $_SESSION['last_ip'] = $_SERVER['REMOTE_ADDR'];
                }
            }
        }
    }
} catch (Exception $e) { }

if (isset($_SESSION['admin_logged_in'])) { header('Location: ../admin/cards.php'); exit; }

$sysConf = $db->getSystemSettings();
$conf_site_title = $sysConf['site_title'] ?? 'GuYi Access';
$conf_favicon = !empty($sysConf['favicon']) ? $sysConf['favicon'] : 'https://pub-8a73d0f678a64dc9abb02ea54e4c44c5.r2.dev/logo.png';
$conf_avatar = !empty($sysConf['admin_avatar']) ? $sysConf['admin_avatar'] : 'https://pub-8a73d0f678a64dc9abb02ea54e4c44c5.r2.dev/logo.png';
// 登录页使用图片壁纸（PC/移动），自动忽略历史遗留的 mp4 视频地址
$conf_bg_pc = 'https://www.loliapi.com/acg/pc/';
$conf_bg_mobile = 'https://www.loliapi.com/acg/pe/';
if (!empty($sysConf['bg_pc']) && stripos($sysConf['bg_pc'], '.mp4') === false) {
    $conf_bg_pc = $sysConf['bg_pc'];
}
if (!empty($sysConf['bg_mobile']) && stripos($sysConf['bg_mobile'], '.mp4') === false) {
    $conf_bg_mobile = $sysConf['bg_mobile'];
}
$conf_bg_blur = $sysConf['bg_blur'] ?? '1';

$login_error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password']) && isset($_POST['username'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
         $login_error = "页面已过期，请刷新";
    } else {
        $username = trim($_POST['username']);
        $real_username = $db->getAdminUsername();
        $hash = $db->getAdminHash();
        
        // 【新增验证逻辑】: 同时校验账号和密码
        if ($username === $real_username && !empty($hash) && password_verify($_POST['password'], $hash)) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['last_ip'] = $_SERVER['REMOTE_ADDR'];
            
            $cookieData = ['exp' => time() + 315360000, 'ua' => md5($_SERVER['HTTP_USER_AGENT']), 'ph' => md5($hash)];
            $payload = base64_encode(json_encode($cookieData));
            $sign = hash_hmac('sha256', $payload, SYS_SECRET);
            setcookie('admin_trust', "$payload|$sign", time() + 315360000, '/', '', false, true);
            
            header('Location: ../admin/cards.php'); exit;
        } else {
            $login_error = "账号或密钥无效";
            usleep(500000);
        }
    }
}

require_once dirname(__DIR__, 2) . '/resources/views/auth/login.php';
