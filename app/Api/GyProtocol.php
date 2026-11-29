<?php
/**
 * GuYi Access · 签名信封层
 * ------------------------------------------------------------------
 * 负责：签名校验、时间窗、防重放、加解密、统一响应封装。
 * 业务代码只需要关心 $payload 数组。
 */
$__gy_crypto = __DIR__ . '/../Infrastructure/Crypto/GyCrypto.php';
if (is_file($__gy_crypto)) require_once $__gy_crypto;

$__gy_store = __DIR__ . '/../Infrastructure/Cache/SharedStore.php';
if (is_file($__gy_store)) require_once $__gy_store;
if (!class_exists('SharedStore')) {
    class SharedStore
    {
        public static function setIfAbsent($key, $ttl) { return null; }
        public static function incr($key, $ttl) { return null; }
        public static function delete($key) { return false; }
        public static function backend() { return 'mysql'; }
    }
}

if (!class_exists('GyProtocol')) {

class GyProtocol
{
    const DEFAULT_WINDOW = 300;
    const NONCE_TTL_FACTOR = 2;
    const DEFAULT_SESSION_TTL = 1800;

    /** 读取后台通讯设置（带默认值，老库也能直接跑） */
    public static function settings(Database $db)
    {
        $c = $db->getSystemSettings();

        $suites = $c['api_suites'] ?? 'aes256cbc-hmac256,aes256gcm';
        $suites = array_values(array_filter(array_map('trim', explode(',', $suites)), function ($s) {
            return isset(GyCrypto::suites()[$s]);
        }));
        if (!$suites) $suites = ['aes256cbc-hmac256', 'aes256gcm'];

        $mode = ($c['api_mode'] ?? 'compat') === 'strict' ? 'strict' : 'compat';
        $compatUntil = intval($c['api_compat_until'] ?? 0);
        // 兼容窗口到期后自动收紧，避免「兼容」永久开着变成后门
        if ($mode === 'compat' && $compatUntil > 0 && time() > $compatUntil) {
            $mode = 'strict';
        }

        return [
            'mode'         => $mode,
            'mode_raw'     => ($c['api_mode'] ?? 'compat') === 'strict' ? 'strict' : 'compat',
            'compat_until' => $compatUntil,
            'suites'       => $suites,
            'encoding'     => ($c['api_encoding'] ?? 'b64u') === 'hex' ? 'hex' : 'b64u',
            'window'       => max(30, min(3600, intval($c['api_ts_window'] ?? self::DEFAULT_WINDOW))),
            'replay'       => ($c['api_replay'] ?? '1') === '1',
            'resp_enc'     => ($c['api_resp_encrypt'] ?? '1') === '1',
            'legacy_plain' => ($c['api_legacy_plain'] ?? '1') === '1',
            'legacy_token' => ($c['api_legacy_token'] ?? '0') === '1',
            'session'      => ($c['api_session'] ?? '1') === '1',
            'session_ttl'  => max(300, min(86400, intval($c['api_session_ttl'] ?? self::DEFAULT_SESSION_TTL))),
            'admin_token'  => (string)($c['api_admin_token'] ?? ''),
            'store'        => SharedStore::backend(),
        ];
    }

    /** 是否是一个 签名信封请求 */
    public static function is_envelope($body)
    {
        return is_array($body) && isset($body['v']) && intval($body['v']) === GyCrypto::VERSION
            && isset($body['sig'], $body['kid'], $body['p']);
    }

    /**
     * 打开请求信封。
     * @return array{ok:bool,legacy?:bool,error?:array{0:int,1:string},app?:array,payload?:array,ctx?:array}
     */
    public static function open(array $body, Database $db, array $settings, $ip = '')
    {
        if (!self::is_envelope($body)) {
            return ['ok' => false, 'legacy' => true];
        }

        $v    = intval($body['v']);
        $kid  = (string)$body['kid'];
        $ts   = (string)($body['ts'] ?? '');
        $n    = (string)($body['n'] ?? '');
        $enc  = (string)($body['enc'] ?? '');
        $p    = (string)($body['p'] ?? '');
        $sig  = (string)$body['sig'];
        $sid  = isset($body['s']) ? (string)$body['s'] : '';

        if (!preg_match('/^\d{9,12}$/', $ts)) {
            return self::err(400, '时间戳格式错误');
        }
        if (!preg_match('/^[0-9a-fA-F]{16,64}$/', $n)) {
            return self::err(400, '随机数格式错误');
        }
        if (!in_array($enc, $settings['suites'], true)) {
            return self::err(400, '不支持的加密套件：' . $enc);
        }

        $app = $db->getAppIdByKey($kid);
        if (!$app) return self::err(401, 'App Key 无效');
        if (intval($app['status']) !== 1) return self::err(403, '应用已被禁用');

        // ---- 密钥材料：优先会话票据，其次长期 App Secret ----
        $ctxSession = [
            'session' => false,
            'sid'     => '',
            'sess_secret' => '',
            'sess_card'   => '',
            'sess_device' => '',
        ];

        if ($sid !== '') {
            if (!$settings['session']) {
                return self::err(401, '会话功能已关闭，请重新验证');
            }
            $sess = $db->getApiSession($sid);
            if (!$sess) return self::err(401, '会话已过期，请重新验证');
            if (intval($sess['app_id']) !== intval($app['id'])) {
                return self::err(401, '会话与应用不匹配');
            }
            $keys = GyCrypto::derive_keys_custom($sess['sess_secret'], 'GYSIGN|sess|' . $sid);
            $ctxSession = [
                'session'     => true,
                'sid'         => $sid,
                'sess_secret' => $sess['sess_secret'],
                'sess_card'   => $sess['card_code'],
                'sess_device' => $sess['device_hash'],
            ];
        } else {
            $keys = GyCrypto::derive_keys($app['api_secret'] ?? '', $kid);
        }

        if (!GyCrypto::verify_sign($keys['req_mac'], $v, $kid, $ts, $n, $enc, $p, $sig)) {
            return self::err(401, '签名校验失败');
        }

        $now    = time();
        $window = intval($settings['window']);
        if (abs($now - intval($ts)) > $window) {
            return self::err(403, '请求已过期，请校准客户端时间');
        }

        if ($settings['replay']) {
            $ttl = $window * self::NONCE_TTL_FACTOR;
            if (!$db->touchNonce(intval($app['id']), strtolower($n), $ttl)) {
                return self::err(409, '检测到重放请求');
            }
        }

        $plain = GyCrypto::open($enc, ['enc' => $keys['req_enc'], 'mac' => $keys['req_mac']], $ts, $n, $p, $settings['encoding']);
        if ($plain === false) {
            return self::err(400, '报文解密失败');
        }

        $payload = json_decode($plain, true);
        if (!is_array($payload)) {
            return self::err(400, '报文内容不是合法 JSON');
        }

        return [
            'ok'      => true,
            'app'     => $app,
            'payload' => $payload,
            'ctx'     => array_merge($ctxSession, [
                'v'      => $v,
                'kid'    => $kid,
                'ts'     => $ts,
                'n'      => $n,
                'suite'  => $enc,
                'ip'     => $ip,
            ]),
        ];
    }

    /**
     * 输出响应（自动加密）。
     * 成功打开信封时使用响应方向密钥；无法加密时退化为明文 JSON。
     */
    public static function respond($code, $msg, $data, $app, array $settings, array $ctx = [], $http = 200)
    {
        if ($http && $http !== 200 && !headers_sent()) {
            http_response_code($http);
        }

        $payload = ['code' => intval($code), 'msg' => (string)$msg];
        if ($data !== null) $payload['data'] = $data;

        $isSession  = !empty($ctx['session']) && !empty($ctx['sess_secret']);
        $hasSecret  = $isSession ? true : !empty($app['api_secret']);
        $canEncrypt = $hasSecret && !empty($ctx['suite']) && $settings['resp_enc'];

        if ($canEncrypt) {
            $keys = $isSession
                ? GyCrypto::derive_keys_custom($ctx['sess_secret'], 'GYSIGN|sess|' . $ctx['sid'])
                : GyCrypto::derive_keys($app['api_secret'], $ctx['kid']);
            $ts   = time();
            // 响应 nonce 回显请求 nonce：客户端必须比对，防止中间人回放旧响应
            $n    = !empty($ctx['n']) ? $ctx['n'] : GyCrypto::random_hex(8);
            $blob = GyCrypto::seal($ctx['suite'], ['enc' => $keys['res_enc'], 'mac' => $keys['res_mac']],
                                    $ts, $n, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                                    $settings['encoding']);
            if ($blob !== false) {
                $sig = GyCrypto::sign($keys['res_mac'], GyCrypto::VERSION, $ctx['kid'], $ts, $n, $ctx['suite'], $blob);
                $out = [
                    'v'   => GyCrypto::VERSION,
                    'kid' => $ctx['kid'],
                    'ts'  => $ts,
                    'n'   => $n,
                    'enc' => $ctx['suite'],
                    'p'   => $blob,
                    'sig' => $sig,
                ];
                if ($isSession) $out['s'] = $ctx['sid'];
                echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }
        }

        // 兼容输出：外层保留 code/msg，方便老客户端与调试工具
        echo json_encode([
            'v'    => GyCrypto::VERSION,
            'code' => intval($code),
            'msg'  => (string)$msg,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** 网关层错误（拿不到应用密钥时只能明文返回） */
    public static function err($code, $msg, $http = null)
    {
        return ['ok' => false, 'error' => [intval($code), (string)$msg]];
    }

    public static function error_response($code, $msg, $http = null)
    {
        if ($http && !headers_sent()) http_response_code($http);
        echo json_encode(['v' => GyCrypto::VERSION, 'code' => intval($code), 'msg' => $msg, 'data' => null],
                         JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /* ------------------------------------------------------------------
     * App Key / 管理员令牌工具
     * ------------------------------------------------------------------ */

    public static function ensure_defaults(Database $db)
    {
        $c = $db->getSystemSettings();
        $need = [];
        if (!isset($c['api_admin_token']) || strlen((string)$c['api_admin_token']) < 24) {
            $need['api_admin_token'] = bin2hex(random_bytes(24));
        }
        if (!isset($c['api_mode']))   $need['api_mode'] = 'compat';
        if (!isset($c['api_suites'])) $need['api_suites'] = 'aes256cbc-hmac256,aes256gcm';
        if (!isset($c['api_encoding'])) $need['api_encoding'] = 'b64u';
        if (!isset($c['api_ts_window'])) $need['api_ts_window'] = (string)self::DEFAULT_WINDOW;
        if (!isset($c['api_replay'])) $need['api_replay'] = '1';
        if (!isset($c['api_resp_encrypt'])) $need['api_resp_encrypt'] = '1';
        if (!isset($c['api_legacy_plain'])) $need['api_legacy_plain'] = '1';
        if (!isset($c['api_legacy_token'])) $need['api_legacy_token'] = '0';
        if (!isset($c['api_session'])) $need['api_session'] = '1';
        if (!isset($c['api_session_ttl'])) $need['api_session_ttl'] = (string)self::DEFAULT_SESSION_TTL;
        if (!isset($c['api_compat_until'])) $need['api_compat_until'] = '0';
        if ($need) $db->saveSystemSettings($need);
        return $c + $need;
    }
}

}
