<?php
/**
 * GuYi Access · 通信加密核心
 * ------------------------------------------------------------------
 * 设计目标（2026）：
 *   1. 所有请求/响应都带 HMAC-SHA256 签名，抓包改不了、重放不了；
 *   2. 加密算法可协商，默认 AES-256-GCM，同时保留 AES-256-CBC + HMAC
 *      以覆盖易语言 / VB / PB / Delphi 等老工具链；
 *   3. 每个应用、每个方向（请求/响应）使用独立派生密钥，杜绝反射攻击；
 *   4. 密钥派生用 HKDF-SHA256，算法在各语言里都只有 20 行；
 *   5. 不依赖 sodium / mbstring / gmp，只要 OpenSSL + hash_equals 即可。
 *
 * 线格式：见 docs/PROTOCOL.md
 */
if (!class_exists('GyCrypto')) {

class GyCrypto
{
    const VERSION = 4;
    const PREFIX  = 'GYSIGN';

    /** 可用套件 */
    public static function suites()
    {
        return [
            'aes256cbc-hmac256' => 'AES-256-CBC + HMAC-SHA256',
            'aes256gcm'         => 'AES-256-GCM',
            'rc4-hmac256'       => 'RC4 + HMAC-SHA256',
        ];
    }

    /* ------------------------------------------------------------------
     * 编码工具：Base64URL（无填充）/ Hex
     * ------------------------------------------------------------------ */

    public static function b64u_encode($bin)
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function b64u_decode($txt)
    {
        if (!is_string($txt) || $txt === '') return '';
        $t = strtr($txt, '-_', '+/');
        $pad = strlen($t) % 4;
        if ($pad) $t .= str_repeat('=', 4 - $pad);
        $raw = base64_decode($t, true);
        return $raw === false ? '' : $raw;
    }

    public static function encode_blob($bin, $encoding = 'b64u')
    {
        return $encoding === 'hex' ? bin2hex($bin) : self::b64u_encode($bin);
    }

    public static function decode_blob($txt, $encoding = 'b64u')
    {
        if ($encoding === 'hex') {
            if (!is_string($txt) || strlen($txt) % 2 !== 0 || !ctype_xdigit($txt)) return '';
            $raw = @hex2bin($txt);
            return $raw === false ? '' : $raw;
        }
        return self::b64u_decode($txt);
    }

    /* ------------------------------------------------------------------
     * 基础密码学
     * ------------------------------------------------------------------ */

    public static function hmac($key, $data)
    {
        return hash_hmac('sha256', $data, $key, true);
    }

    public static function sha256($data)
    {
        return hash('sha256', $data, true);
    }

    /** HKDF-SHA256（RFC 5869），输出任意长度 */
    public static function hkdf($ikm, $salt, $info, $len = 32)
    {
        if ($salt === '' || $salt === null) $salt = str_repeat("\0", 32);
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $out = '';
        $prev = '';
        $counter = 1;
        while (strlen($out) < $len) {
            $prev = hash_hmac('sha256', $prev . $info . chr($counter), $prk, true);
            $out .= $prev;
            $counter++;
        }
        return substr($out, 0, $len);
    }

    /**
     * 由应用密钥派生四个方向密钥。
     * $secret 支持 64 位 hex（推荐）或任意文本（自动 sha256 归一化）。
     */
    public static function derive_keys($secret, $kid)
    {
        return self::derive_keys_custom($secret, 'GYSIGN|' . $kid);
    }

    /** 自定义 salt 派生（会话票据使用 "GYSIGN|sess|{handle}"） */
    public static function derive_keys_custom($secret, $salt)
    {
        $secret = (string)$secret;
        if (strlen($secret) === 64 && ctype_xdigit($secret)) {
            $master = hex2bin($secret);
        } else {
            $master = hash('sha256', $secret, true);
        }
        return [
            'req_enc' => self::hkdf($master, $salt, 'GYSIGN/req/enc', 32),
            'req_mac' => self::hkdf($master, $salt, 'GYSIGN/req/mac', 32),
            'res_enc' => self::hkdf($master, $salt, 'GYSIGN/res/enc', 32),
            'res_mac' => self::hkdf($master, $salt, 'GYSIGN/res/mac', 32),
        ];
    }

    /** 每报文唯一 IV：由 encKey 对 ts+n 做 HMAC，天然不会重复 */
    public static function make_iv($encKey, $ts, $n, $len)
    {
        return substr(self::hmac($encKey, 'GYSIGN/iv/' . $ts . '/' . $n), 0, $len);
    }

    public static function canonical($v, $kid, $ts, $n, $enc, $p)
    {
        return "GYSIGN\n" . $v . "\n" . $kid . "\n" . $ts . "\n" . $n . "\n" . $enc . "\n" . $p;
    }

    public static function sign($macKey, $v, $kid, $ts, $n, $enc, $p)
    {
        return bin2hex(self::hmac($macKey, self::canonical($v, $kid, $ts, $n, $enc, $p)));
    }

    public static function verify_sign($macKey, $v, $kid, $ts, $n, $enc, $p, $sig)
    {
        if (!is_string($sig) || strlen($sig) !== 64 || !ctype_xdigit($sig)) return false;
        return hash_equals(self::sign($macKey, $v, $kid, $ts, $n, $enc, $p), strtolower($sig));
    }

    /* ------------------------------------------------------------------
     * RC4（仅用于极老工具链的回退套件，OpenSSL 3 默认已移除 RC4）
     * ------------------------------------------------------------------ */

    public static function rc4($key, $data)
    {
        $s = range(0, 255);
        $j = 0;
        $klen = strlen($key);
        for ($i = 0; $i < 256; $i++) {
            $j = ($j + $s[$i] + ord($key[$i % $klen])) & 0xFF;
            $tmp = $s[$i]; $s[$i] = $s[$j]; $s[$j] = $tmp;
        }
        $out = '';
        $i = 0; $j = 0;
        for ($k = 0, $n = strlen($data); $k < $n; $k++) {
            $i = ($i + 1) & 0xFF;
            $j = ($j + $s[$i]) & 0xFF;
            $tmp = $s[$i]; $s[$i] = $s[$j]; $s[$j] = $tmp;
            $out .= chr(ord($data[$k]) ^ $s[($s[$i] + $s[$j]) & 0xFF]);
        }
        return $out;
    }

    /* ------------------------------------------------------------------
     * 封装 / 解封
     * ------------------------------------------------------------------ */

    /**
     * @return string|false  payload 文本（按编码输出）
     */
    public static function seal($suite, array $keys, $ts, $n, $plain, $encoding = 'b64u')
    {
        $encKey = $keys['enc'];
        $macKey = $keys['mac'];

        switch ($suite) {
            case 'aes256gcm':
                if (!function_exists('openssl_encrypt')) return false;
                $iv  = self::make_iv($encKey, $ts, $n, 12);
                $tag = '';
                $ct  = openssl_encrypt($plain, 'aes-256-gcm', $encKey, OPENSSL_RAW_DATA, $iv, $tag, self::aad($ts, $n), 16);
                if ($ct === false) return false;
                $blob = $iv . $ct . $tag;
                break;

            case 'aes256cbc-hmac256':
                $iv = self::make_iv($encKey, $ts, $n, 16);
                $ct = openssl_encrypt($plain, 'aes-256-cbc', $encKey, OPENSSL_RAW_DATA, $iv);
                if ($ct === false) return false;
                $tag  = self::hmac($macKey, 'GYSIGN/t' . $iv . $ct);
                $blob = $iv . $ct . $tag;
                break;

            case 'rc4-hmac256':
                $iv  = self::make_iv($encKey, $ts, $n, 16);
                $sub = hash_hmac('sha256', $iv, $encKey, true);
                $ct  = self::rc4($sub, $plain);
                $tag = self::hmac($macKey, 'GYSIGN/t' . $iv . $ct);
                $blob = $iv . $ct . $tag;
                break;

            default:
                return false;
        }

        return self::encode_blob($blob, $encoding);
    }

    /**
     * @return string|false 明文
     */
    public static function open($suite, array $keys, $ts, $n, $payload, $encoding = 'b64u')
    {
        $encKey = $keys['enc'];
        $macKey = $keys['mac'];
        $blob = self::decode_blob($payload, $encoding);
        if ($blob === '' || strlen($blob) < 32) return false;

        if ($suite === 'aes256gcm') {
            if (strlen($blob) < 12 + 16 + 1) return false;
            $iv  = substr($blob, 0, 12);
            $tag = substr($blob, -16);
            $ct  = substr($blob, 12, strlen($blob) - 12 - 16);
            $plain = openssl_decrypt($ct, 'aes-256-gcm', $encKey, OPENSSL_RAW_DATA, $iv, $tag, self::aad($ts, $n));
            return $plain === false ? false : $plain;
        }

        if ($suite === 'aes256cbc-hmac256' || $suite === 'rc4-hmac256') {
            if (strlen($blob) < 16 + 32 + 1) return false;
            $iv  = substr($blob, 0, 16);
            $tag = substr($blob, -32);
            $ct  = substr($blob, 16, strlen($blob) - 16 - 32);
            if (!hash_equals(self::hmac($macKey, 'GYSIGN/t' . $iv . $ct), $tag)) return false;

            if ($suite === 'aes256cbc-hmac256') {
                $plain = openssl_decrypt($ct, 'aes-256-cbc', $encKey, OPENSSL_RAW_DATA, $iv);
                return $plain === false ? false : $plain;
            }
            $sub = hash_hmac('sha256', $iv, $encKey, true);
            return self::rc4($sub, $ct);
        }

        return false;
    }

    private static function aad($ts, $n)
    {
        return 'GYSIGN|' . $ts . '|' . $n;
    }

    /** 生成 app_key：gy_ + 20 位 Crockford Base32 */
    public static function new_app_key()
    {
        $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
        $s = '';
        for ($i = 0; $i < 20; $i++) {
            $s .= $alphabet[random_int(0, 31)];
        }
        return 'gy_' . $s;
    }

    public static function is_valid_app_key($key)
    {
        return is_string($key) && preg_match('/^gy_[0-9A-HJKMNP-TV-Z]{20}$/', $key) === 1;
    }

    /** 密钥指纹：只暴露前 8 位 sha256，用于后台核对 */
    public static function fingerprint($secret)
    {
        return substr(hash('sha256', 'fp|' . $secret), 0, 16);
    }

    public static function random_hex($bytes)
    {
        return bin2hex(random_bytes($bytes));
    }
}

}
