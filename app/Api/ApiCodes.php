<?php
/**
 * GuYi Access · 响应码映射
 * ------------------------------------------------------------------
 * 后台「自定义响应码」页面维护的 map：场景 → {code, msg}。
 * 接口侧只认场景 key，具体数值与文案由这里统一解析，默认值与旧版一致，
 * 所以不配置也能保持原有行为。
 */
if (!class_exists('ApiCodes')) {

class ApiCodes
{
    const SETTING_KEY = 'api_codes';

    /** 页面内的短标签双语（避免往全局词库塞单字造成误替换） */
    public static function bi($zh, $en)
    {
        return (($GLOBALS['sys_lang'] ?? 'zh') === 'en') ? $en : $zh;
    }

    /** 场景表：label 仅用于后台展示，msg 为默认文案（同时用于旧调用的反查） */
    public static function defaults()
    {
        return [
            'success'            => ['label' => '成功', 'label_en' => 'Success',          'code' => 200, 'msg' => 'OK'],
            'bad_request'        => ['label' => '参数错误', 'label_en' => 'Bad request',      'code' => 400, 'msg' => '请求参数错误'],
            'signature'          => ['label' => '签名校验失败', 'label_en' => 'Invalid signature',  'code' => 401, 'msg' => '签名校验失败'],
            'expired_ts'         => ['label' => '请求过期', 'label_en' => 'Request expired',      'code' => 403, 'msg' => '请求已过期，请校准客户端时间'],
            'replay'             => ['label' => '重放拦截', 'label_en' => 'Replay blocked',      'code' => 409, 'msg' => '检测到重放请求'],
            'session_expired'    => ['label' => '会话过期', 'label_en' => 'Session expired',      'code' => 401, 'msg' => '会话已过期，请重新验证'],
            'suite_unsupported'  => ['label' => '套件不支持', 'label_en' => 'Unsupported suite',    'code' => 400, 'msg' => '不支持的加密套件', 'prefix' => true],
            'decrypt_failed'     => ['label' => '解密失败', 'label_en' => 'Decryption failed',      'code' => 400, 'msg' => '报文解密失败'],
            'app_invalid'        => ['label' => 'App Key 无效', 'label_en' => 'Invalid App Key',  'code' => 401, 'msg' => 'App Key 无效'],
            'app_disabled'       => ['label' => '应用已停用', 'label_en' => 'App disabled',    'code' => 403, 'msg' => '应用已被禁用'],
            'card_missing'       => ['label' => '未填卡密', 'label_en' => 'Card missing',      'code' => 400, 'msg' => '请输入卡密'],
            'card_invalid'       => ['label' => '卡密无效', 'label_en' => 'Card invalid',      'code' => 403, 'msg' => '无效的卡密 (或不属于当前应用)'],
            'card_banned'        => ['label' => '卡密封禁', 'label_en' => 'Card banned',      'code' => 403, 'msg' => '此卡密已被管理员封禁'],
            'card_expired'       => ['label' => '卡密过期', 'label_en' => 'Card expired',      'code' => 403, 'msg' => '卡密已过期'],
            'device_mismatch'    => ['label' => '设备不符', 'label_en' => 'Device mismatch',      'code' => 403, 'msg' => '卡密已绑定其他设备'],
            'ip_mismatch'        => ['label' => '网络不符', 'label_en' => 'Network mismatch',  'code' => 403, 'msg' => '该卡密已绑定其他网络，请在原网络环境使用'],
            'device_limit'       => ['label' => '设备超限', 'label_en' => 'Device limit',       'code' => 403, 'msg' => '该卡密已达设备数量上限'],
            'unbind_disabled'    => ['label' => '禁止解绑', 'label_en' => 'Unbind disabled',    'code' => 403, 'msg' => '该应用已禁止自助解绑，请联系客服'],
            'unbind_limit'       => ['label' => '解绑超限', 'label_en' => 'Unbind limit',       'code' => 403, 'msg' => '该卡密解绑次数已用完'],
            'blacklisted'        => ['label' => '云端封禁', 'label_en' => 'Cloud blacklist',      'code' => 403, 'msg' => '访问受限', 'prefix' => true],
            'forbidden'          => ['label' => '无权操作', 'label_en' => 'Forbidden',      'code' => 403, 'msg' => '无权操作', 'prefix' => true],
            'not_found'          => ['label' => '资源不存在', 'label_en' => 'Not found',    'code' => 404, 'msg' => '该卡密不存在于数据库中'],
            'too_many'           => ['label' => '请求频繁', 'label_en' => 'Too many requests',      'code' => 429, 'msg' => 'Too Many Requests'],
            'legacy_blocked'     => ['label' => '版本过低', 'label_en' => 'Client too old',      'code' => 426, 'msg' => '客户端版本过低', 'prefix' => true],
            'server_error'       => ['label' => '服务器错误', 'label_en' => 'Server error',    'code' => 500, 'msg' => 'Server Error', 'prefix' => true],
        ];
    }

    /** 合并后台配置（只覆盖 code/msg） */
    public static function all($db = null)
    {
        $map = self::defaults();
        if ($db) {
            try {
                $conf = $db->getSystemSettings();
                $saved = json_decode($conf[self::SETTING_KEY] ?? '', true);
                if (is_array($saved)) {
                    foreach ($saved as $key => $item) {
                        if (!isset($map[$key]) || !is_array($item)) continue;
                        if (isset($item['code']) && is_numeric($item['code'])) $map[$key]['code'] = intval($item['code']);
                        if (isset($item['msg']) && is_string($item['msg']) && $item['msg'] !== '') $map[$key]['msg'] = $item['msg'];
                    }
                }
            } catch (Throwable $e) { }
        }
        return $map;
    }

    public static function save($db, array $input)
    {
        $map = self::all($db);
        $out = [];
        foreach ($map as $key => $item) {
            $code = $item['code'];
            $msg  = $item['msg'];
            if (isset($input[$key]['code']) && is_numeric($input[$key]['code'])) {
                $code = intval($input[$key]['code']);
            }
            if (isset($input[$key]['msg'])) {
                $t = trim((string)$input[$key]['msg']);
                if ($t !== '') $msg = mb_substr($t, 0, 120);
            }
            // 限制在合理区间，避免把 200 写成 1000 导致客户端解析异常
            $code = max(100, min(9999, $code));
            $out[$key] = ['code' => $code, 'msg' => $msg];
        }
        $db->saveSystemSettings([self::SETTING_KEY => json_encode($out, JSON_UNESCAPED_UNICODE)]);
        return $out;
    }

    public static function reset($db)
    {
        $db->saveSystemSettings([self::SETTING_KEY => json_encode([], JSON_UNESCAPED_UNICODE)]);
    }

    /**
     * 把「默认文案」反查成场景 key。
     * 这样接口里沿用旧写法 gy_reply(403, '卡密已过期') 也能被自定义响应码接管。
     */
    public static function match_key($msg, $code, array $map)
    {
        $msg = (string)$msg;
        foreach ($map as $key => $item) {
            if (empty($item['prefix']) && $item['msg'] === $msg) return $key;
        }
        foreach ($map as $key => $item) {
            if (!empty($item['prefix']) && $item['msg'] !== '' && strpos($msg, $item['msg']) === 0) return $key;
        }
        return null;
    }

    /** 解析成 [code, msg]；找不到场景时原样返回 */
    public static function resolve($key, $fallbackCode, $fallbackMsg, array $map)
    {
        if ($key !== null && isset($map[$key])) {
            return [intval($map[$key]['code']), (string)$map[$key]['msg']];
        }
        return [intval($fallbackCode), (string)$fallbackMsg];
    }
}

}
