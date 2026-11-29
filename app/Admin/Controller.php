<?php
// /admin/cards.php
ini_set('display_errors', 0);
error_reporting(0);

// 安装器生成的 config.php 没有 BASE_PATH，这里统一兜底，避免新页面报 Undefined constant
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/app/Infrastructure/Database/Database.php';
require_once dirname(__DIR__, 2) . '/app/Api/ApiCodes.php';
require_once dirname(__DIR__, 2) . '/resources/lang/admin.php';

// 【核心拦截器】：英文环境在最早阶段启动输出翻译引擎，连数据库/权限类提示也能翻译
if ($sys_lang === 'en') {
    ob_start('translate_output_buffer');
}

// 强制设置 session cookie 作用于全站路径，避免子目录导致会话丢失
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

try { $db = new Database(); } catch (Throwable $e) { die("系统维护中，无法连接数据库。"); }

if (!isset($_SESSION['admin_logged_in']) && isset($_COOKIE['admin_trust'])) {
    try {
        $adminHashFingerprint = md5((string)$db->getAdminHash());
        $parts = explode('|', $_COOKIE['admin_trust']);
        if (count($parts) === 2) {
            list($payload, $sign) = $parts;
            if (hash_equals(hash_hmac('sha256', $payload, SYS_SECRET), $sign)) {
                $data = json_decode(base64_decode($payload), true);
                if ($data && isset($data['exp'], $data['ua'], $data['ph']) && 
                    $data['exp'] > time() && 
                    $data['ua'] === md5($_SERVER['HTTP_USER_AGENT']) && 
                    hash_equals($data['ph'], $adminHashFingerprint)) {
                    $_SESSION['admin_logged_in'] = true; 
                    $_SESSION['last_ip'] = $_SERVER['REMOTE_ADDR'];
                }
            }
        }
    } catch (Exception $e) { }
}

if (!isset($_SESSION['admin_logged_in'])) { header('Location: ../login/login.php'); exit; }
if (isset($_SESSION['last_ip']) && $_SESSION['last_ip'] !== $_SERVER['REMOTE_ADDR']) { session_unset(); session_destroy(); header('Location: ../login/login.php'); exit; }
if (isset($_GET['logout'])) { session_destroy(); setcookie('admin_trust', '', time() - 3600, '/'); header('Location: ../login/login.php'); exit; }

if (empty($_SESSION['csrf_token'])) {
    try { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } 
    catch (Exception $e) { $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true)); }
}
$csrf_token = $_SESSION['csrf_token'];

function verifyCSRF() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        header('HTTP/1.1 403 Forbidden'); die('Security Alert: CSRF 校验失败。');
    }
}

// 语言切换逻辑
if (isset($_GET['lang']) && in_array($_GET['lang'], ['zh', 'en'])) {
    setcookie('sys_lang', $_GET['lang'], time() + 86400 * 365, '/');
    $tab = $_GET['tab'] ?? 'dashboard';
    header("Location: cards.php?tab={$tab}");
    exit;
}

require_once dirname(__DIR__, 2) . '/app/Admin/Actions.php';

$sysConf = $db->getSystemSettings();
$currentAdminUser = $db->getAdminUsername();

$conf_site_title = !empty($sysConf['site_title']) ? $sysConf['site_title'] : 'GuYi Access';
$conf_favicon = !empty($sysConf['favicon']) ? $sysConf['favicon'] : base64_decode('aHR0cHM6Ly9wdWItOGE3M2QwZjY3OGE2NGRjOWFiYjAyZWE1NGU0YzQ0YzUucjIuZGV2L2xvZ28ucG5n');
$conf_avatar = !empty($sysConf['admin_avatar']) ? $sysConf['admin_avatar'] : base64_decode('aHR0cHM6Ly9wdWItOGE3M2QwZjY3OGE2NGRjOWFiYjAyZWE1NGU0YzQ0YzUucjIuZGV2L2xvZ28ucG5n');
$conf_api_encrypt = $sysConf['api_encrypt'] ?? '1';
$conf_enable_bg = $sysConf['enable_bg_image'] ?? '0';

$conf_bg_img_opacity = isset($sysConf['bg_img_opacity']) ? floatval($sysConf['bg_img_opacity']) : 0.2;
$conf_card_opacity = isset($sysConf['card_opacity']) ? floatval($sysConf['card_opacity']) : 0.7;

$tab = $_GET['tab'] ?? 'dashboard';

// 这里拿掉了关于作者的独立页面路由
$pageTitles = ['dashboard'=>t('数据总览'),'apps'=>t('应用管理'),'list'=>t('卡密库存'),'create'=>t('批量制卡'),'blacklist'=>t('防御与拉黑'),'logs'=>t('访问日志'),'settings'=>t('系统配置'),'api'=>t('通讯与安全'),'endpoints'=>t('接口列表'),'codes'=>t('自定义响应码'),'sdk'=>t('对接示例'),'changelog'=>t('更新日志')];
$currentTitle = $pageTitles[$tab] ?? t('控制台');
$allowed_tabs = array_keys($pageTitles);

require_once dirname(__DIR__, 2) . '/resources/views/admin/layout/header.php';

if (in_array($tab, $allowed_tabs)) {
    require_once dirname(__DIR__, 2) . "/resources/views/admin/pages/{$tab}.php";
} else {
    require_once dirname(__DIR__, 2) . "/resources/views/admin/pages/dashboard.php";
}

require_once dirname(__DIR__, 2) . '/resources/views/admin/layout/footer.php';
