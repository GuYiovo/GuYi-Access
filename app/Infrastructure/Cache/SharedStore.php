<?php
/**
 * GuYi Access · 共享存储适配层
 * ------------------------------------------------------------------
 * 用途：nonce 防重放、频率限制这类「高频、短生命周期」的数据。
 *
 * 优先级：Redis → APCu → 返回 null（由调用方退回 MySQL）
 *
 * 配置（在 config/config.php 里按需加，全部可选）：
 *   define('REDIS_HOST', '127.0.0.1');
 *   define('REDIS_PORT', 6379);
 *   define('REDIS_PASS', '');        // 可选
 *   define('REDIS_DB', 0);           // 可选
 *   define('REDIS_PREFIX', 'gy:');  // 可选
 *
 * 未配置 Redis 且无 APCu 时，系统仍可正常运行（退化为数据库实现），
 * 只是高频场景下 MySQL 压力更大。
 */
if (!class_exists('SharedStore')) {

class SharedStore
{
    private static $redis = null;
    private static $probed = false;

    public static function redis()
    {
        if (self::$probed) return self::$redis;
        self::$probed = true;

        if (!class_exists('Redis')) return null;
        $host = defined('REDIS_HOST') ? (string)REDIS_HOST : '';
        if ($host === '') return null;

        try {
            $r = new Redis();
            $port    = defined('REDIS_PORT') ? intval(REDIS_PORT) : 6379;
            $timeout = defined('REDIS_TIMEOUT') ? floatval(REDIS_TIMEOUT) : 0.5;
            if (!$r->connect($host, $port, $timeout)) return null;
            if (defined('REDIS_PASS') && (string)REDIS_PASS !== '') {
                $r->auth((string)REDIS_PASS);
            }
            if (defined('REDIS_DB')) {
                $r->select(intval(REDIS_DB));
            }
            self::$redis = $r;
        } catch (Throwable $e) {
            self::$redis = null;
        }
        return self::$redis;
    }

    private static function prefix()
    {
        return defined('REDIS_PREFIX') ? (string)REDIS_PREFIX : 'gy:';
    }

    /**
     * 仅当 key 不存在时写入（防重放语义）。
     * @return bool|null  null 表示当前环境不支持，交给调用方退化处理
     */
    public static function setIfAbsent($key, $ttl)
    {
        $ttl = max(1, intval($ttl));
        $r = self::redis();
        if ($r) {
            try {
                $ok = $r->set(self::prefix() . $key, '1', ['nx', 'ex' => $ttl]);
                return (bool)$ok;
            } catch (Throwable $e) { /* 落到下一层 */ }
        }

        if (function_exists('apcu_add')) {
            return (bool)apcu_add(self::prefix() . $key, 1, $ttl);
        }

        return null;
    }

    /**
     * 计数并返回当前值（限流语义）。
     * @return int|null
     */
    public static function incr($key, $ttl)
    {
        $ttl = max(1, intval($ttl));
        $r = self::redis();
        if ($r) {
            try {
                $v = $r->incr(self::prefix() . $key);
                if ($v === 1) $r->expire(self::prefix() . $key, $ttl);
                return intval($v);
            } catch (Throwable $e) { /* 落到下一层 */ }
        }

        if (function_exists('apcu_inc')) {
            $ok = false;
            $v = apcu_inc(self::prefix() . $key, 1, $ok, $ttl);
            if (!$ok) {
                apcu_store(self::prefix() . $key, 1, $ttl);
                $v = 1;
            }
            return intval($v);
        }

        return null;
    }

    public static function delete($key)
    {
        $r = self::redis();
        if ($r) {
            try { $r->del(self::prefix() . $key); return true; } catch (Throwable $e) {}
        }
        if (function_exists('apcu_delete')) {
            return (bool)apcu_delete(self::prefix() . $key);
        }
        return false;
    }

    /** 后端类型，仅用于后台展示 */
    public static function backend()
    {
        if (self::redis()) return 'redis';
        if (function_exists('apcu_add')) return 'apcu';
        return 'mysql';
    }
}

}
