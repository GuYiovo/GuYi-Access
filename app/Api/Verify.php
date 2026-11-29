<?php
/**
 * GuYi Access · 网络验证入口（签名协议）
 * ------------------------------------------------------------------
 * 旧版：明文 JSON，谁都能改、能重放。
 * 新版：信封签名 + HKDF 派生密钥 + 加密载荷 + 时间窗 + nonce 防重放。
 * 兼容：后台把模式设为「兼容」时，老客户端仍走明文分支（但会被记录）。
 */
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/app/Infrastructure/Database/Database.php';
require_once __DIR__ . '/GyProtocol.php';
require_once __DIR__ . '/ApiCodes.php';

header('Content-Type: application/json; charset=utf-8');
header('X-GYSIGN: 1');

// 先卡体积：避免超大报文在解密前就吃掉 CPU / 内存
if (intval($_SERVER['CONTENT_LENGTH'] ?? 0) > 262144) {
    http_response_code(413);
    die(json_encode(['v' => 4, 'code' => 413, 'msg' => '请求体过大'], JSON_UNESCAPED_UNICODE));
}

/* ------------------------------------------------------------------
 * 频率限制：优先 Redis / APCu（多节点共享），无扩展时退回本地文件
 * ------------------------------------------------------------------ */
$rate_ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$rate_minute = date('Hi');

$hits = SharedStore::incr('rate:' . md5($rate_ip) . ':' . $rate_minute, 70);
if ($hits === null) {
    $rate_file = sys_get_temp_dir() . '/gy_rate_' . md5($rate_ip);
    $rate_data = @json_decode(@file_get_contents($rate_file), true);
    if (is_array($rate_data) && isset($rate_data['time']) && $rate_data['time'] == $rate_minute) {
        $rate_data['count']++;
        $hits = $rate_data['count'];
    } else {
        $rate_data = ['time' => $rate_minute, 'count' => 1];
        $hits = 1;
    }
    @file_put_contents($rate_file, json_encode($rate_data), LOCK_EX);
}

if ($hits > 120) {
    http_response_code(429);
    die(json_encode(['v' => 4, 'code' => 429, 'msg' => 'Too Many Requests - 请稍后重试'], JSON_UNESCAPED_UNICODE));
}

/* ------------------------------------------------------------------
 * 初始化
 * ------------------------------------------------------------------ */
$db = null;
try {
    $db = new Database();
    GyProtocol::ensure_defaults($db);
} catch (Throwable $e) {
    http_response_code(500);
    die(json_encode(['v' => 4, 'code' => 500, 'msg' => '数据库连接失败'], JSON_UNESCAPED_UNICODE));
}

$settings = GyProtocol::settings($db);
$gyCodes  = ApiCodes::all($db);

$rawBody = file_get_contents('php://input');
if (strlen($rawBody) > 262144) {
    http_response_code(413);
    die(json_encode(['v' => 4, 'code' => 413, 'msg' => '请求体过大'], JSON_UNESCAPED_UNICODE));
}
$body = json_decode($rawBody, true);
if (!is_array($body)) $body = [];

$app = null;      // 当前应用（含 api_secret）
$ctx = [];        // 信封上下文（kid/ts/n/suite/session）
$data = [];       // 业务字段
$sid = '';        // 会话票据 handle
$isSession = false;

if (GyProtocol::is_envelope($body)) {
    $opened = GyProtocol::open($body, $db, $settings, $rate_ip);
    if (!$opened['ok']) {
        if (!empty($opened['legacy'])) {
            GyProtocol::error_response(400, '无效的请求信封');
        }
        list($code, $msg) = $opened['error'];
        $key = ApiCodes::match_key($msg, $code, $gyCodes);
        list($code, $msg) = ApiCodes::resolve($key, $code, $msg, $gyCodes);
        GyProtocol::error_response($code, $msg);
    }
    $app  = $opened['app'];
    $ctx  = $opened['ctx'];
    $data = $opened['payload'];
    $sid  = !empty($ctx['sid']) ? $ctx['sid'] : '';
    $isSession = !empty($ctx['session']);
} else {
    // 明文分支：只有后台允许兼容时才放行
    if ($settings['mode'] === 'strict' || !$settings['legacy_plain']) {
        $key = ApiCodes::match_key('客户端版本过低', 426, $gyCodes);
        list($c426, $m426) = ApiCodes::resolve($key, 426, '客户端版本过低：本接口已启用强制签名，请升级 SDK', $gyCodes);
        GyProtocol::error_response($c426, $m426);
    }
    $data = array_merge($_GET, $_POST, $body);
}

function gy_reply($code, $msg, $data = null)
{
    global $app, $settings, $ctx, $gyCodes;
    // 自定义响应码：按默认文案反查场景，命中则替换 code/msg
    $key = ApiCodes::match_key($msg, $code, $gyCodes);
    list($code, $msg) = ApiCodes::resolve($key, $code, $msg, $gyCodes);
    GyProtocol::respond($code, $msg, $data, $app, $settings, $ctx);
}

function gy_admin_token_ok($provided)
{
    global $settings;
    $provided = trim((string)$provided);
    if ($provided === '') return false;
    if (!empty($settings['admin_token']) && hash_equals($settings['admin_token'], $provided)) return true;
    if ($settings['legacy_token'] && $provided === 'GuYiAdmin123') return true;
    return false;
}

/** 云端变量打包（带版本号，客户端可用 etag 省流量） */
function gy_vars_payload($db, $appId, $publicOnly, $clientEtag = null)
{
    $ver = $db->getVarsVersion($appId);
    if ($clientEtag !== null && (string)$clientEtag === (string)$ver) {
        return ['vars_version' => $ver, 'variables' => new stdClass(), 'unchanged' => true];
    }
    $rows = $db->getAppVariables($appId, $publicOnly);
    $vars = [];
    foreach ($rows as $v) {
        $vars[$v['key_name']] = $v['value'];
    }
    return ['vars_version' => $ver, 'variables' => empty($vars) ? new stdClass() : $vars];
}

/* ------------------------------------------------------------------
 * 字段归一化
 * ------------------------------------------------------------------ */
$action      = isset($data['action']) ? trim((string)$data['action']) : 'verify';
$card_code   = isset($data['card_code']) ? trim((string)$data['card_code']) : (isset($data['card']) ? trim((string)$data['card']) : '');
$device      = isset($data['device_hash']) ? trim((string)$data['device_hash']) : (isset($data['device']) ? trim((string)$data['device']) : '');
$custom_data = isset($data['custom_data']) ? trim((string)$data['custom_data']) : null;
$api_token   = isset($data['api_token']) ? trim((string)$data['api_token']) : '';
$client_lang = isset($data['client_language']) ? trim((string)$data['client_language']) : '';

// 会话模式：卡密与设备码由票据携带，客户端无需重复传
if ($isSession) {
    if ($card_code === '') $card_code = (string)($ctx['sess_card'] ?? '');
    if ($device === '')    $device    = (string)($ctx['sess_device'] ?? '');
}

// heartbeat 只是 verify 的别名，便于客户端区分语义
if ($action === 'heartbeat') $action = 'verify';

try {
    /* ==============================================================
     * 1. 管理端 / 发卡网对接（必须带管理员对接令牌）
     * ============================================================== */
    if (in_array($action, ['generate', 'ban', 'unban', 'del_card', 'kick', 'ban_machine', 'blacklist'], true)) {
        if (!gy_admin_token_ok($api_token)) {
            gy_reply(403, '无权操作：管理对接令牌(api_token)错误或未提供');
        }
    }

    if ($action === 'generate') {
        $appId = isset($data['app_id']) ? intval($data['app_id']) : 0;
        $appKeyIn = isset($data['app_key']) ? trim((string)$data['app_key']) : '';
        if ($appId <= 0 && $appKeyIn !== '') {
            $info = $db->getAppIdByKey($appKeyIn);
            if ($info) $appId = intval($info['id']);
        }
        if ($appId <= 0) gy_reply(400, '生成失败：请提供有效的 app_id 或 app_key');

        $type  = isset($data['type']) ? $data['type'] : 'day';
        $num   = isset($data['num']) ? intval($data['num']) : 1;
        $note  = isset($data['note']) ? trim((string)$data['note']) : 'API接口批量生卡';
        $pre   = isset($data['pre']) ? trim((string)$data['pre']) : '';
        $hours = isset($data['custom_hours']) ? floatval($data['custom_hours']) : 0;

        try {
            $newCodes = $db->generateCards($num, $type, $pre, '', 16, $note, $appId, intval($hours * 3600));
            gy_reply(200, "成功生成 {$num} 张卡密", ['cards' => $newCodes, 'card_string' => implode("\n", $newCodes)]);
        } catch (Exception $e) {
            gy_reply(500, '生成失败: ' . $e->getMessage());
        }
    }

    if (in_array($action, ['ban', 'unban', 'del_card', 'kick'], true)) {
        if ($card_code === '') gy_reply(400, '缺少要操作的卡密(card_code)参数');
        $stmt = $db->pdo->prepare("SELECT id FROM cards WHERE card_code = ?");
        $stmt->execute([$card_code]);
        $c = $stmt->fetch();
        if (!$c) gy_reply(404, '该卡密不存在于数据库中');

        if ($action === 'ban')        { $db->updateCardStatus(intval($c['id']), 2); gy_reply(200, '卡密已成功封禁'); }
        if ($action === 'unban')      { $db->updateCardStatus(intval($c['id']), 1); gy_reply(200, '卡密已解除封禁，恢复正常'); }
        if ($action === 'del_card')   { $db->deleteCard(intval($c['id'])); gy_reply(200, '卡密已成功彻底删除'); }
        if ($action === 'kick')       { $db->resetDeviceBindingByCardId(intval($c['id'])); gy_reply(200, '卡密已强制踢下线并成功解绑设备'); }
    }

    if ($action === 'ban_machine' || $action === 'blacklist') {
        $reason = isset($data['reason']) ? trim((string)$data['reason']) : '管理员手动拉黑';
        $blacklistIp = $rate_ip;
        if (isset($data['client_ip']) && trim((string)$data['client_ip']) !== '') {
            $candidate = filter_var(trim((string)$data['client_ip']), FILTER_VALIDATE_IP);
            if ($candidate === false) gy_reply(400, '访客 IP 格式无效');
            $blacklistIp = $candidate;
        }
        if ($device === '' && $blacklistIp === '') gy_reply(400, '请提供 device_hash 或 client_ip');

        try {
            if ($device !== '') {
                $db->pdo->prepare("INSERT IGNORE INTO blacklists (type, value, reason) VALUES ('device', ?, ?)")->execute([$device, $reason]);
            }
            if ($blacklistIp !== '') {
                $db->pdo->prepare("INSERT IGNORE INTO blacklists (type, value, reason) VALUES ('ip', ?, ?)")->execute([$blacklistIp, $reason]);
            }
            gy_reply(200, '已成功写入云黑名单');
        } catch (Exception $e) {
            gy_reply(500, '封禁执行失败');
        }
    }

    /* ==============================================================
     * 2. 客户端自助换绑 / 退出登录
     * ============================================================== */
    if ($action === 'unbind') {
        if ($card_code === '') gy_reply(400, '解绑失败：必须提供卡密(card_code)');
        $res = $db->unbindCardByApi($card_code, $device !== '' ? $device : null);
        if (!empty($res['ok'])) {
            gy_reply(200, '解绑成功，已扣除 ' . $res['penalty'] . ' 小时有效期');
        }
        $key = $res['error'] ?? null;
        list($cUn, $mUn) = ApiCodes::resolve($key, 400, $res['message'] ?? '解绑失败', $gyCodes);
        gy_reply($cUn, $mUn);
    }

    if ($action === 'logout') {
        if ($card_code !== '') {
            $db->pdo->prepare("DELETE FROM active_devices WHERE card_code = ?")->execute([$card_code]);
            $db->dropApiSessionsByCard($card_code);
        }
        if ($sid !== '') $db->dropApiSession($sid);
        gy_reply(200, '已安全退出');
    }

    /* ==============================================================
     * 3. 应用身份解析（信封模式已由 kid 确定，明文模式仍看 app_key）
     * ============================================================== */
    if (!$app) {
        $appKeyIn = isset($data['app_key']) ? trim((string)$data['app_key']) : '';
        if ($appKeyIn === '') gy_reply(400, '缺少 app_key');
        $app = $db->getAppIdByKey($appKeyIn);
        if (!$app) gy_reply(403, 'App Key 无效');
        if (intval($app['status']) !== 1) gy_reply(403, '应用已被禁用');
    }

    $appId       = intval($app['id']);
    $appName     = $app['app_name'];
    $updateData  = [
        'version' => $app['app_version'],
        'url'     => $app['update_url'],
        'log'     => $app['notes'],
        'force'   => intval($app['force_update']),
    ];
    $varsEtag    = isset($data['vars_etag']) ? (string)$data['vars_etag'] : null;

    /* ==============================================================
     * 4. 只取云端变量（不消耗卡密，适合公告/开关配置）
     * ============================================================== */
    if ($action === 'vars') {
        $vars = gy_vars_payload($db, $appId, true, $varsEtag);
        gy_reply(200, 'OK', array_merge($vars, ['update' => $updateData, 'server_time' => time()]));
    }

    /* ==============================================================
     * 5. 卡密验证 / 心跳
     * ============================================================== */
    if ($card_code === '') gy_reply(400, '请输入卡密');
    if ($device === '') $device = md5($rate_ip . '|' . $appId);

    $result = $db->verifyCard($card_code, $device, $app['app_key'], $custom_data);

    if (!$result['success']) {
        $key = $result['error'] ?? null;
        list($c, $m) = ApiCodes::resolve($key, 403, $result['message'], $gyCodes);
        gy_reply($c, $m);
    }

    $payload = [
        'expire_time' => $result['expire_time'],
        'custom_data' => $result['custom_data'] ?? '',
        'update'      => $updateData,
        'server_time' => time(),
        'client_lang' => $client_lang,
    ];

    // 卡密通过后返回全部变量（含私有），并带版本号
    $vars = gy_vars_payload($db, $appId, false, $varsEtag);
    $payload = array_merge($payload, $vars);

    // 下发应用策略，客户端按它决定心跳节奏与并发上限
    $policy = $db->getAppPolicy($appId);
    $payload['policy'] = [
        'bind_device'        => $policy['bind_device'],
        'bind_ip_mode'       => $policy['bind_ip_mode'],
        'multi_device'       => $policy['multi_device'],
        'multi_device_max'   => $policy['multi_device_max'],
        'allow_unbind'       => $policy['allow_unbind'],
        'unbind_penalty'     => $policy['unbind_penalty'],
        'heartbeat_interval' => $policy['heartbeat_interval'],
        'heartbeat_max_fail' => $policy['heartbeat_max_fail'],
        'heartbeat_grace'    => $policy['heartbeat_grace'],
    ];

    /* --------------------------------------------------------------
     * 会话票据：首次用 App Secret 验证后签发，之后客户端改用票据密钥
     * 长期密钥不再出现在后续请求里，泄露后的可利用窗口被压缩到 TTL
     * -------------------------------------------------------------- */
    if ($settings['session'] && !empty($ctx['suite'])) {
        if ($isSession) {
            $exp = $db->touchApiSession($sid, $settings['session_ttl']);
            $payload['session'] = [
                'handle' => $sid,
                'ttl'    => $settings['session_ttl'],
                'expire' => $exp,
            ];
        } else {
            $sessSecret = GyCrypto::random_hex(32);
            $handle = $db->createApiSession($appId, $card_code, $device, $sessSecret, $settings['session_ttl']);
            if ($handle) {
                $payload['session'] = [
                    'handle' => $handle,
                    'secret' => $sessSecret,
                    'ttl'    => $settings['session_ttl'],
                    'expire' => time() + $settings['session_ttl'],
                ];
            }
        }
    }

    gy_reply(200, 'OK', $payload);

} catch (Throwable $e) {
    gy_reply(500, 'Server Error: ' . $e->getMessage());
}
