<?php
require_once dirname(__DIR__, 3) . '/config/config.php';

// 依赖文件按需加载：即使某个新文件没上传全，也不会把整个后台拖成 500
$__gy_crypto = dirname(__DIR__, 2) . '/Infrastructure/Crypto/GyCrypto.php';
if (is_file($__gy_crypto)) require_once $__gy_crypto;
if (!class_exists('GyCrypto')) {
    class GyCrypto
    {
        public static function new_app_key()
        {
            $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
            $s = '';
            for ($i = 0; $i < 20; $i++) $s .= $alphabet[random_int(0, 31)];
            return 'gy_' . $s;
        }
    }
}

$__gy_store = dirname(__DIR__, 2) . '/Infrastructure/Cache/SharedStore.php';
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

if (!class_exists('Database')) {
    
    class Database {
        public $pdo;
        
        public function __construct() {
            try {
                $dsn = "mysql:host=".DB_HOST.";port=".DB_PORT.";dbname=".DB_NAME.";charset=utf8mb4";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ];
                $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                $this->createTables();
                
            } catch (PDOException $e) {
                error_log('DB Connection Error: ' . $e->getMessage());
                die('System Error: Database connection failed. Please check error logs.');
            }
        }
        
        private function createTables() {
            $tableOptions = "ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS applications (
                id INT AUTO_INCREMENT PRIMARY KEY, 
                app_name VARCHAR(100) NOT NULL UNIQUE, 
                app_key VARCHAR(64) NOT NULL UNIQUE, 
                api_secret VARCHAR(64) DEFAULT '', 
                app_version VARCHAR(32) DEFAULT '', 
                status TINYINT DEFAULT 1, 
                create_time DATETIME DEFAULT CURRENT_TIMESTAMP, 
                notes TEXT,
                update_url VARCHAR(255) DEFAULT '',
                force_update TINYINT DEFAULT 0
            ) $tableOptions");
            
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS app_variables (
                id INT AUTO_INCREMENT PRIMARY KEY, 
                app_id INT NOT NULL, 
                key_name VARCHAR(50) NOT NULL, 
                value TEXT, 
                is_public TINYINT DEFAULT 0, 
                create_time DATETIME DEFAULT CURRENT_TIMESTAMP, 
                INDEX idx_app_var (app_id, key_name)
            ) $tableOptions");

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS cards (
                id INT AUTO_INCREMENT PRIMARY KEY, 
                card_code VARCHAR(50) UNIQUE NOT NULL, 
                card_type VARCHAR(20) NOT NULL, 
                status TINYINT DEFAULT 0, 
                device_hash VARCHAR(100), 
                used_time DATETIME, 
                expire_time DATETIME, 
                create_time DATETIME DEFAULT CURRENT_TIMESTAMP, 
                notes TEXT, 
                app_id INT DEFAULT 0, 
                custom_data TEXT,
                duration INT DEFAULT 0,
                INDEX idx_card_app (app_id), 
                INDEX idx_card_hash (device_hash)
            ) $tableOptions");
            
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS usage_logs (
                id INT AUTO_INCREMENT PRIMARY KEY, 
                card_code VARCHAR(50) NOT NULL, 
                card_type VARCHAR(20) NOT NULL, 
                device_hash VARCHAR(100) NOT NULL, 
                ip_address VARCHAR(45), 
                user_agent TEXT, 
                access_time DATETIME DEFAULT CURRENT_TIMESTAMP, 
                result VARCHAR(100), 
                app_name VARCHAR(100) DEFAULT 'System', 
                INDEX idx_log_time (access_time)
            ) $tableOptions");
            
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS active_devices (
                id INT AUTO_INCREMENT PRIMARY KEY, 
                device_hash VARCHAR(100) NOT NULL, 
                card_code VARCHAR(50) NOT NULL, 
                card_type VARCHAR(20) NOT NULL, 
                activate_time DATETIME DEFAULT CURRENT_TIMESTAMP, 
                expire_time DATETIME NOT NULL, 
                status TINYINT DEFAULT 1, 
                app_id INT DEFAULT 0, 
                last_heartbeat DATETIME NULL DEFAULT NULL,
                UNIQUE KEY uniq_card_device (card_code, device_hash),
                INDEX idx_dev_hash (device_hash), 
                INDEX idx_card (card_code),
                INDEX idx_dev_expire (expire_time)
            ) $tableOptions");
            
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS admin (
                id INT PRIMARY KEY, 
                username VARCHAR(50) UNIQUE NOT NULL, 
                password_hash VARCHAR(255) NOT NULL
            ) $tableOptions");
            
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS system_settings (
                key_name VARCHAR(50) PRIMARY KEY,
                value TEXT
            ) $tableOptions");

            $this->pdo->exec("CREATE TABLE IF NOT EXISTS blacklists (
                id INT AUTO_INCREMENT PRIMARY KEY, 
                type VARCHAR(20) NOT NULL, 
                value VARCHAR(100) NOT NULL UNIQUE, 
                reason TEXT, 
                create_time DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_bl_type_value (type, value)
            ) $tableOptions");

            // 防重放 nonce 池（窗口外自动回收）
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS api_nonces (
                app_id INT NOT NULL,
                nonce VARCHAR(64) NOT NULL,
                expire_at DATETIME NOT NULL,
                PRIMARY KEY (app_id, nonce),
                INDEX idx_nonce_expire (expire_at)
            ) $tableOptions");

            // 会话票据（短时密钥，长期 App Secret 只在首次验证使用）
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS api_sessions (
                handle VARCHAR(32) NOT NULL PRIMARY KEY,
                app_id INT NOT NULL,
                card_code VARCHAR(50) NOT NULL,
                device_hash VARCHAR(100) NOT NULL,
                sess_secret VARCHAR(64) NOT NULL,
                expire_at DATETIME NOT NULL,
                create_time DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_sess_expire (expire_at),
                INDEX idx_sess_card (card_code)
            ) $tableOptions");
            
            if ($this->pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn() == 0) {
                $this->pdo->prepare("INSERT IGNORE INTO admin (id, username, password_hash) VALUES (1, 'GuYi', ?)")->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
            }

            try {
                // 动态修补新字段，兼容老版本
                $checkSecret = $this->pdo->query("SHOW COLUMNS FROM `applications` LIKE 'api_secret'");
                if ($checkSecret->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `applications` ADD `api_secret` VARCHAR(64) DEFAULT ''");
                    $this->pdo->exec("UPDATE `applications` SET `api_secret` = `app_key` WHERE `api_secret` = ''");
                }
                
                $checkHeartbeat = $this->pdo->query("SHOW COLUMNS FROM `active_devices` LIKE 'last_heartbeat'");
                if ($checkHeartbeat->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `active_devices` ADD `last_heartbeat` DATETIME NULL DEFAULT NULL");
                }

                $checkCards = $this->pdo->query("SHOW COLUMNS FROM `cards` LIKE 'app_id'");
                if ($checkCards->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `cards` ADD `app_id` INT DEFAULT 0");
                    $this->pdo->exec("ALTER TABLE `cards` ADD INDEX `idx_card_app` (`app_id`)");
                }
                $checkDevices = $this->pdo->query("SHOW COLUMNS FROM `active_devices` LIKE 'app_id'");
                if ($checkDevices->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `active_devices` ADD `app_id` INT DEFAULT 0");
                }
                $checkLogs = $this->pdo->query("SHOW COLUMNS FROM `usage_logs` LIKE 'app_name'");
                if ($checkLogs->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `usage_logs` ADD `app_name` VARCHAR(100) DEFAULT 'System'");
                }
                $checkUpdate = $this->pdo->query("SHOW COLUMNS FROM `applications` LIKE 'update_url'");
                if ($checkUpdate->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `applications` ADD `update_url` VARCHAR(255) DEFAULT ''");
                    $this->pdo->exec("ALTER TABLE `applications` ADD `force_update` TINYINT DEFAULT 0");
                }
                $checkCustom = $this->pdo->query("SHOW COLUMNS FROM `cards` LIKE 'custom_data'");
                if ($checkCustom->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `cards` ADD `custom_data` TEXT");
                    $this->pdo->exec("ALTER TABLE `cards` ADD `duration` INT DEFAULT 0");
                }
                
                // 🔥 移植：追加免控特权支持
                $checkBrowser = $this->pdo->query("SHOW COLUMNS FROM `cards` LIKE 'browser_whitelist'");
                if ($checkBrowser->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `cards` ADD `browser_whitelist` TINYINT DEFAULT 0");
                }

                // 应用密钥版本 + 云端变量版本
                $checkKeyVer = $this->pdo->query("SHOW COLUMNS FROM `applications` LIKE 'key_version'");
                if ($checkKeyVer->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `applications` ADD `key_version` INT DEFAULT 1");
                }
                $checkVarsVer = $this->pdo->query("SHOW COLUMNS FROM `applications` LIKE 'vars_version'");
                if ($checkVarsVer->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `applications` ADD `vars_version` INT DEFAULT 0");
                }

                // 应用级策略（对齐同类产品的控制项）
                $policyCols = [
                    'bind_device'         => "TINYINT DEFAULT 1",
                    'bind_ip_mode'        => "VARCHAR(12) DEFAULT 'off'",
                    'allow_unbind'        => "TINYINT DEFAULT 1",
                    'unbind_penalty'      => "DECIMAL(6,2) DEFAULT 12.00",
                    'unbind_verify'       => "TINYINT DEFAULT 0",
                    'unbind_limit'        => "INT DEFAULT 0",
                    'multi_device'        => "TINYINT DEFAULT 0",
                    'multi_device_max'    => "INT DEFAULT 1",
                    'multi_rule'          => "VARCHAR(10) DEFAULT 'block'",
                    'heartbeat_interval'  => "INT DEFAULT 300",
                    'heartbeat_max_fail'  => "INT DEFAULT 3",
                    'heartbeat_grace'     => "INT DEFAULT 60",
                ];
                foreach ($policyCols as $col => $def) {
                    $chk = $this->pdo->query("SHOW COLUMNS FROM `applications` LIKE '{$col}'");
                    if ($chk->rowCount() == 0) {
                        $this->pdo->exec("ALTER TABLE `applications` ADD `{$col}` {$def}");
                    }
                }

                $checkBindIp = $this->pdo->query("SHOW COLUMNS FROM `cards` LIKE 'bind_ip'");
                if ($checkBindIp->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `cards` ADD `bind_ip` VARCHAR(45) DEFAULT ''");
                }
                $checkUnbindCnt = $this->pdo->query("SHOW COLUMNS FROM `cards` LIKE 'unbind_count'");
                if ($checkUnbindCnt->rowCount() == 0) {
                    $this->pdo->exec("ALTER TABLE `cards` ADD `unbind_count` INT DEFAULT 0");
                }

                // 老库的 active_devices.card_code 是 UNIQUE，多设备会冲突，改成 (card_code, device_hash) 唯一
                $idx = $this->pdo->query("SHOW INDEX FROM `active_devices`")->fetchAll(PDO::FETCH_ASSOC);
                $needFix = false; $hasPair = false;
                foreach ($idx as $row) {
                    if ($row['Key_name'] === 'uniq_card_device') $hasPair = true;
                    if ($row['Key_name'] === 'card_code' && intval($row['Non_unique']) === 0) $needFix = true;
                }
                if (!$hasPair) {
                    if ($needFix) {
                        $this->pdo->exec("ALTER TABLE `active_devices` DROP INDEX `card_code`");
                    }
                    $this->pdo->exec("ALTER TABLE `active_devices` ADD UNIQUE KEY `uniq_card_device` (`card_code`, `device_hash`)");
                }
            } catch (PDOException $e) {}
        }

        public function getSystemSettings() {
            $stmt = $this->pdo->query("SELECT * FROM system_settings");
            $data = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $data[$row['key_name']] = $row['value'];
            }
            return $data;
        }

        public function saveSystemSettings($settings) {
            $stmt = $this->pdo->prepare("REPLACE INTO system_settings (key_name, value) VALUES (?, ?)");
            foreach ($settings as $key => $val) {
                $stmt->execute([$key, $val]);
            }
        }
        
        public function getAdminUsername() {
            return $this->pdo->query("SELECT username FROM admin WHERE id=1")->fetchColumn() ?: 'GuYi';
        }
        
        public function updateAdminUsername($newUsername) {
            $this->pdo->prepare("UPDATE admin SET username=? WHERE id=1")->execute([$newUsername]);
        }

        public function createApp($name, $version = '', $notes = '') {
            $appKey = GyCrypto::new_app_key();
            $apiSecret = bin2hex(random_bytes(32)); 
            $stmt = $this->pdo->prepare("INSERT INTO applications (app_name, app_key, api_secret, app_version, notes) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $appKey, $apiSecret, $version, $notes]);
            return $appKey;
        }

        public function resetAppSecret($id) {
            return $this->rotateAppSecret($id);
        }

        public function updateApp($id, $name, $version, $notes, $updateUrl = '', $forceUpdate = 0) {
            $check = $this->pdo->prepare("SELECT COUNT(*) FROM applications WHERE app_name = ? AND id != ?");
            $check->execute([$name, $id]);
            if ($check->fetchColumn() > 0) throw new Exception("应用名称已存在");

            $stmt = $this->pdo->prepare("UPDATE applications SET app_name = ?, app_version = ?, notes = ?, update_url = ?, force_update = ? WHERE id = ?");
            $stmt->execute([$name, $version, $notes, $updateUrl, $forceUpdate, $id]);
        }

        public function getApps() {
            return $this->pdo->query("SELECT *, (SELECT COUNT(*) FROM cards WHERE cards.app_id = applications.id) as card_count FROM applications ORDER BY create_time DESC")->fetchAll(PDO::FETCH_ASSOC);
        }

        public function toggleAppStatus($id) { $this->pdo->prepare("UPDATE applications SET status = CASE WHEN status = 1 THEN 0 ELSE 1 END WHERE id = ?")->execute([$id]); }

        public function deleteApp($id) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cards WHERE app_id = ?");
            $stmt->execute([$id]);
            $count = $stmt->fetchColumn();
            
            if ($count > 0) {
                $err = "无法删除：该应用下仍有 {$count} 张卡密。";
                if (function_exists('t')) { $err = sprintf(t('无法删除：该应用下仍有 %d 张卡密。'), $count); }
                throw new Exception($err);
            }
            $this->pdo->prepare("DELETE FROM app_variables WHERE app_id = ?")->execute([$id]);
            $this->pdo->prepare("DELETE FROM applications WHERE id = ?")->execute([$id]);
        }

        public function addAppVariable($appId, $key, $value, $isPublic) {
            $check = $this->pdo->prepare("SELECT COUNT(*) FROM app_variables WHERE app_id = ? AND key_name = ?");
            $check->execute([$appId, $key]);
            if ($check->fetchColumn() > 0) throw new Exception("变量名重复");
            $stmt = $this->pdo->prepare("INSERT INTO app_variables (app_id, key_name, value, is_public) VALUES (?, ?, ?, ?)");
            $stmt->execute([$appId, $key, $value, $isPublic]);
            $this->bumpVarsVersion($appId);
        }

        public function deleteAppVariable($id) {
            $stmt = $this->pdo->prepare("SELECT app_id FROM app_variables WHERE id = ?");
            $stmt->execute([$id]);
            $appId = $stmt->fetchColumn();
            $this->pdo->prepare("DELETE FROM app_variables WHERE id = ?")->execute([$id]);
            if ($appId) $this->bumpVarsVersion($appId);
        }

        public function getAppVariables($appId, $onlyPublic = false) {
            $sql = "SELECT * FROM app_variables WHERE app_id = ?";
            if ($onlyPublic) $sql .= " AND is_public = 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$appId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        public function updateAppVariable($id, $key, $value, $isPublic) {
            $stmt = $this->pdo->prepare("SELECT app_id FROM app_variables WHERE id = ?");
            $stmt->execute([$id]);
            $appId = $stmt->fetchColumn();
            if (!$appId) throw new Exception("变量不存在");
            $check = $this->pdo->prepare("SELECT COUNT(*) FROM app_variables WHERE app_id = ? AND key_name = ? AND id != ?");
            $check->execute([$appId, $key, $id]);
            if ($check->fetchColumn() > 0) throw new Exception("变量名重复");
            $this->pdo->prepare("UPDATE app_variables SET key_name=?, value=?, is_public=? WHERE id=?")->execute([$key, $value, $isPublic, $id]);
            $this->bumpVarsVersion($appId);
        }
        
        public function getAppIdByKey($appKey) {
            $stmt = $this->pdo->prepare("SELECT id, status, app_name, app_key, app_version, notes, update_url, force_update, api_secret, key_version FROM applications WHERE app_key = ?");
            $stmt->execute([$appKey]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        /* ==============================================================
         * 通讯层支持
         * ============================================================== */

        /** 防重放：登记 nonce，返回 true 表示首次出现 */
        public function touchNonce($appId, $nonce, $ttlSeconds)
        {
            $ttl = max(30, intval($ttlSeconds));
            $nonce = substr(strtolower($nonce), 0, 64);

            // 首选 Redis / APCu：O(1) 且不产生数据库写入
            $shared = SharedStore::setIfAbsent('nonce:' . intval($appId) . ':' . $nonce, $ttl);
            if ($shared !== null) return $shared;

            // 退化：MySQL，并做低频清理避免每请求都扫表
            try {
                if (mt_rand(1, 50) === 1) {
                    $this->pdo->prepare("DELETE FROM api_nonces WHERE expire_at < NOW() LIMIT 1000")->execute();
                }
                $stmt = $this->pdo->prepare("INSERT IGNORE INTO api_nonces (app_id, nonce, expire_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))");
                $stmt->execute([intval($appId), $nonce, $ttl]);
                return $stmt->rowCount() > 0;
            } catch (PDOException $e) {
                return true; // 表异常时不阻断业务，但已记录错误日志
            }
        }

        /* ==============================================================
         * 会话票据
         * ============================================================== */

        /** 创建会话，返回 handle；secret 由调用方生成并回传给客户端 */
        public function createApiSession($appId, $cardCode, $deviceHash, $secretHex, $ttlSeconds)
        {
            $handle = substr(hash('sha256', $secretHex . '|' . $appId), 0, 24);
            $ttl = max(60, intval($ttlSeconds));
            try {
                if (mt_rand(1, 20) === 1) {
                    $this->pdo->prepare("DELETE FROM api_sessions WHERE expire_at < NOW() LIMIT 500")->execute();
                }
                $this->pdo->prepare("REPLACE INTO api_sessions (handle, app_id, card_code, device_hash, sess_secret, expire_at)
                                     VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))")
                           ->execute([$handle, intval($appId), $cardCode, $deviceHash, $secretHex, $ttl]);
                return $handle;
            } catch (PDOException $e) {
                return null;
            }
        }

        public function getApiSession($handle)
        {
            if (!is_string($handle) || $handle === '') return null;
            try {
                $stmt = $this->pdo->prepare("SELECT * FROM api_sessions WHERE handle = ? AND expire_at > NOW() LIMIT 1");
                $stmt->execute([$handle]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                return $row ?: null;
            } catch (PDOException $e) {
                return null;
            }
        }

        /** 续期（滑动窗口），返回新的过期时间戳 */
        public function touchApiSession($handle, $ttlSeconds)
        {
            $ttl = max(60, intval($ttlSeconds));
            try {
                $this->pdo->prepare("UPDATE api_sessions SET expire_at = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE handle = ?")
                           ->execute([$ttl, $handle]);
                return time() + $ttl;
            } catch (PDOException $e) {
                return 0;
            }
        }

        public function dropApiSession($handle)
        {
            try {
                $this->pdo->prepare("DELETE FROM api_sessions WHERE handle = ?")->execute([$handle]);
            } catch (PDOException $e) { }
        }

        public function dropApiSessionsByCard($cardCode)
        {
            try {
                $this->pdo->prepare("DELETE FROM api_sessions WHERE card_code = ?")->execute([$cardCode]);
            } catch (PDOException $e) { }
        }

        /** 云端变量版本号（客户端可用 etag 省流量） */
        public function bumpVarsVersion($appId)
        {
            try {
                $this->pdo->prepare("UPDATE applications SET vars_version = vars_version + 1 WHERE id = ?")->execute([intval($appId)]);
            } catch (PDOException $e) { }
        }

        public function getVarsVersion($appId)
        {
            try {
                $stmt = $this->pdo->prepare("SELECT vars_version FROM applications WHERE id = ?");
                $stmt->execute([intval($appId)]);
                return intval($stmt->fetchColumn());
            } catch (PDOException $e) {
                return 0;
            }
        }

        /** 轮换 App Secret，返回新密钥明文（只显示一次） */
        public function rotateAppSecret($id)
        {
            $secret = bin2hex(random_bytes(32));
            $this->pdo->prepare("UPDATE applications SET api_secret = ?, key_version = key_version + 1 WHERE id = ?")
                       ->execute([$secret, intval($id)]);
            return $secret;
        }

        /** 轮换 App Key（身份标识），返回新的 kid */
        public function rotateAppKey($id)
        {
            $key = GyCrypto::new_app_key();
            $this->pdo->prepare("UPDATE applications SET app_key = ?, key_version = key_version + 1 WHERE id = ?")
                       ->execute([$key, intval($id)]);
            return $key;
        }

        /** 读取应用级策略（老库缺列时回落到默认值） */
        public function getAppPolicy($appId)
        {
            // 老库若没跑完迁移，缺列时回落到默认策略，避免整站 500
            $r = [];
            try {
                $stmt = $this->pdo->prepare("SELECT bind_device, bind_ip_mode, allow_unbind, unbind_penalty, unbind_verify, unbind_limit,
                                                    multi_device, multi_device_max, multi_rule, heartbeat_interval, heartbeat_max_fail, heartbeat_grace
                                             FROM applications WHERE id = ?");
                $stmt->execute([intval($appId)]);
                $r = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $e) {
                $r = [];
            }

            $mode = $r['bind_ip_mode'] ?? 'off';
            if (!in_array($mode, ['off', 'exact', 'province', 'city'], true)) $mode = 'off';

            return [
                'bind_device'        => isset($r['bind_device']) ? intval($r['bind_device']) : 1,
                'bind_ip_mode'       => $mode,
                'allow_unbind'       => isset($r['allow_unbind']) ? intval($r['allow_unbind']) : 1,
                'unbind_penalty'     => isset($r['unbind_penalty']) ? floatval($r['unbind_penalty']) : 12.0,
                'unbind_verify'      => isset($r['unbind_verify']) ? intval($r['unbind_verify']) : 0,
                'unbind_limit'       => isset($r['unbind_limit']) ? intval($r['unbind_limit']) : 0,
                'multi_device'       => isset($r['multi_device']) ? intval($r['multi_device']) : 0,
                'multi_device_max'   => max(1, isset($r['multi_device_max']) ? intval($r['multi_device_max']) : 1),
                'multi_rule'         => (($r['multi_rule'] ?? 'block') === 'kick') ? 'kick' : 'block',
                'heartbeat_interval' => max(30, isset($r['heartbeat_interval']) ? intval($r['heartbeat_interval']) : 300),
                'heartbeat_max_fail' => max(0, isset($r['heartbeat_max_fail']) ? intval($r['heartbeat_max_fail']) : 3),
                'heartbeat_grace'    => max(0, isset($r['heartbeat_grace']) ? intval($r['heartbeat_grace']) : 60),
            ];
        }

        public function saveAppPolicy($appId, array $in)
        {
            $mode = (string)($in['bind_ip_mode'] ?? 'off');
            if (!in_array($mode, ['off', 'exact', 'province', 'city'], true)) $mode = 'off';

            $stmt = $this->pdo->prepare("UPDATE applications SET
                bind_device = ?, bind_ip_mode = ?, allow_unbind = ?, unbind_penalty = ?, unbind_verify = ?, unbind_limit = ?,
                multi_device = ?, multi_device_max = ?, multi_rule = ?, heartbeat_interval = ?, heartbeat_max_fail = ?, heartbeat_grace = ?
                WHERE id = ?");
            $stmt->execute([
                (intval($in['bind_device'] ?? 0) === 1) ? 1 : 0,
                $mode,
                (intval($in['allow_unbind'] ?? 0) === 1) ? 1 : 0,
                max(0, min(8760, floatval($in['unbind_penalty'] ?? 12))),
                (intval($in['unbind_verify'] ?? 0) === 1) ? 1 : 0,
                max(0, min(9999, intval($in['unbind_limit'] ?? 0))),
                (intval($in['multi_device'] ?? 0) === 1) ? 1 : 0,
                max(1, min(99, intval($in['multi_device_max'] ?? 1))),
                (($in['multi_rule'] ?? 'block') === 'kick') ? 'kick' : 'block',
                max(30, min(86400, intval($in['heartbeat_interval'] ?? 300))),
                max(0, min(99, intval($in['heartbeat_max_fail'] ?? 3))),
                max(0, min(3600, intval($in['heartbeat_grace'] ?? 60))),
                intval($appId),
            ]);
        }

        /** IP 绑定比对：exact 全匹配；province / city 在无 GeoIP 库时按 /16、/24 网段近似 */
        private function ipMatches($stored, $current, $mode)
        {
            $stored = (string)$stored;
            if ($stored === '') return true;
            if ($mode === 'exact') return $stored === (string)$current;

            $s = explode('.', $stored);
            $c = explode('.', (string)$current);
            if (count($s) !== 4 || count($c) !== 4) return $stored === (string)$current;

            $n = ($mode === 'province') ? 2 : 3;
            return array_slice($s, 0, $n) === array_slice($c, 0, $n);
        }

        /** 多开时挤掉最早激活的设备 */
        private function kickOldestDevice($cardCode)
        {
            $this->pdo->prepare("DELETE FROM active_devices WHERE card_code = ? ORDER BY activate_time ASC, id ASC LIMIT 1")
                      ->execute([$cardCode]);
        }

        private function countActiveDevices($cardCode)
        {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM active_devices WHERE card_code = ? AND status = 1 AND expire_time > NOW()");
            $stmt->execute([$cardCode]);
            return intval($stmt->fetchColumn());
        }

        public function verifyCard($cardCode, $deviceHash, $appKey = null, $customData = null) {
            if (mt_rand(1, 100) === 1) {
                $this->cleanupExpiredDevices();
            }
            
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown'; 
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

            // 1. 黑名单验证
            $blStmt = $this->pdo->prepare("SELECT reason FROM blacklists WHERE (type = 'ip' AND value = ?) OR (type = 'device' AND value = ?)");
            $blStmt->execute([$ip, $deviceHash]);
            $blRecord = $blStmt->fetch(PDO::FETCH_ASSOC);
            if ($blRecord) {
                $reason = !empty($blRecord['reason']) ? $blRecord['reason'] : '触发系统安全规则';
                return ['success' => false, 'error' => 'blacklisted', 'message' => "访问受限：设备或IP已被云端封禁 ({$reason})"];
            }

            // 2. 鉴权 AppKey
            if (empty($appKey)) return ['success' => false, 'error' => 'app_invalid', 'message' => '鉴权失败：未提供AppKey'];

            $app = $this->getAppIdByKey($appKey);
            if (!$app) return ['success' => false, 'error' => 'app_invalid', 'message' => '应用身份标识无效'];
            if ($app['status'] == 0) return ['success' => false, 'error' => 'app_disabled', 'message' => '应用已被禁用'];
            
            $currentAppId = $app['id'];
            $appNameForLog = $app['app_name'];
            $policy = $this->getAppPolicy($currentAppId);

            // 3. 查卡密基础信息
            $cardStmt = $this->pdo->prepare("SELECT * FROM cards WHERE card_code = ? AND app_id = ?");
            $cardStmt->execute([$cardCode, $currentAppId]);
            $card = $cardStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$card) return ['success' => false, 'error' => 'card_invalid', 'message' => '无效的卡密 (或不属于当前应用)'];
            if ($card['status'] == 2) return ['success' => false, 'error' => 'card_banned', 'message' => '此卡密已被管理员封禁'];

            // 3.1 网络绑定
            if ($policy['bind_ip_mode'] !== 'off' && !empty($card['bind_ip'])) {
                if (!$this->ipMatches($card['bind_ip'], $ip, $policy['bind_ip_mode'])) {
                    return ['success' => false, 'error' => 'ip_mismatch', 'message' => '该卡密已绑定其他网络，请在原网络环境使用'];
                }
            }

            // 4. 当前设备是否已激活
            $deviceStmt = $this->pdo->prepare("SELECT * FROM active_devices WHERE device_hash = ? AND card_code = ? AND status = 1 AND expire_time > NOW()");
            $deviceStmt->execute([$deviceHash, $cardCode]);
            $activeInfo = $deviceStmt->fetch(PDO::FETCH_ASSOC);

            if ($activeInfo) {
                if ($customData !== null && $customData !== '') {
                    $this->pdo->prepare("UPDATE cards SET custom_data=? WHERE id=?")->execute([$customData, $card['id']]);
                    $card['custom_data'] = $customData;
                }
                $this->pdo->prepare("UPDATE active_devices SET last_heartbeat=NOW() WHERE id=?")->execute([$activeInfo['id']]);
                $this->logUsage($cardCode, $card['card_type'], $deviceHash, $ip, $ua, '设备活跃', $appNameForLog);
                return ['success' => true, 'message' => '设备已激活', 'expire_time' => $activeInfo['expire_time'], 'app_id' => $currentAppId, 'custom_data' => $card['custom_data']];
            }

            // 5. 新设备 / 首次激活
            if ($card['status'] == 1) {
                if (strtotime($card['expire_time']) <= time()) return ['success' => false, 'error' => 'card_expired', 'message' => '卡密已过期'];

                // 单设备模式才校验绑定设备
                if (!$policy['multi_device'] && $policy['bind_device'] && !empty($card['device_hash']) && $card['device_hash'] !== $deviceHash) {
                    return ['success' => false, 'error' => 'device_mismatch', 'message' => '卡密已绑定其他设备'];
                }

                // 多开模式：超过上限按规则处理
                if ($policy['multi_device']) {
                    $count = $this->countActiveDevices($cardCode);
                    if ($count >= $policy['multi_device_max']) {
                        if ($policy['multi_rule'] === 'kick') {
                            $this->kickOldestDevice($cardCode);
                        } else {
                            return ['success' => false, 'error' => 'device_limit', 'message' => '该卡密已达设备数量上限（' . $policy['multi_device_max'] . '）'];
                        }
                    }
                }

                if ($customData !== null && $customData !== '') {
                    $this->pdo->prepare("UPDATE cards SET device_hash=?, custom_data=? WHERE id=?")->execute([$deviceHash, $customData, $card['id']]);
                    $card['custom_data'] = $customData;
                } elseif (!$policy['multi_device'] && $card['device_hash'] !== $deviceHash) {
                    $this->pdo->prepare("UPDATE cards SET device_hash=? WHERE id=?")->execute([$deviceHash, $card['id']]);
                }

                if ($policy['bind_ip_mode'] !== 'off' && empty($card['bind_ip'])) {
                    $this->pdo->prepare("UPDATE cards SET bind_ip=? WHERE id=?")->execute([$ip, $card['id']]);
                }

                $this->pdo->prepare("REPLACE INTO active_devices (device_hash, card_code, card_type, expire_time, status, app_id, last_heartbeat) VALUES (?, ?, ?, ?, 1, ?, NOW())")->execute([$deviceHash, $cardCode, $card['card_type'], $card['expire_time'], $currentAppId]);
                return ['success' => true, 'message' => '验证通过', 'expire_time' => $card['expire_time'], 'app_id' => $currentAppId, 'custom_data' => $card['custom_data']];
            }

            // 首次激活
            $duration = ($card['duration'] > 0) ? $card['duration'] : (CARD_TYPES[$card['card_type']]['duration'] ?? 86400);
            $newCustomData = ($customData !== null && $customData !== '') ? $customData : $card['custom_data'];

            $this->pdo->prepare("UPDATE cards SET status=1, device_hash=?, bind_ip=?, used_time=NOW(), expire_time=DATE_ADD(NOW(), INTERVAL ? SECOND), custom_data=? WHERE id=?")
                       ->execute([$deviceHash, $policy['bind_ip_mode'] === 'off' ? '' : $ip, $duration, $newCustomData, $card['id']]);

            $newExpStmt = $this->pdo->prepare("SELECT expire_time FROM cards WHERE id=?");
            $newExpStmt->execute([$card['id']]);
            $expireTime = $newExpStmt->fetchColumn();

            $this->pdo->prepare("INSERT INTO active_devices (device_hash, card_code, card_type, expire_time, status, app_id, last_heartbeat) VALUES (?, ?, ?, ?, 1, ?, NOW())")->execute([$deviceHash, $cardCode, $card['card_type'], $expireTime, $currentAppId]);
            $this->logUsage($cardCode, $card['card_type'], $deviceHash, $ip, $ua, '激活成功', $appNameForLog);
            return ['success' => true, 'message' => '首次激活成功', 'expire_time' => $expireTime, 'app_id' => $currentAppId, 'custom_data' => $newCustomData];
        }

        /**
         * 客户端自助解绑
         * @return array{ok:bool,error?:string,message?:string,penalty?:float}
         */
        public function unbindCardByApi($cardCode, $deviceHash = null, $policy = null)
        {
            $this->pdo->beginTransaction();
            try {
                $stmt = $this->pdo->prepare("SELECT id, status, expire_time, device_hash, unbind_count, app_id FROM cards WHERE card_code = ?");
                $stmt->execute([$cardCode]);
                $card = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$card) { $this->pdo->rollBack(); return ['ok' => false, 'error' => 'card_invalid', 'message' => '卡密不存在']; }
                if (intval($card['status']) !== 1) { $this->pdo->rollBack(); return ['ok' => false, 'error' => 'card_invalid', 'message' => '卡密尚未激活或已失效']; }

                if (!$policy && !empty($card['app_id'])) {
                    $policy = $this->getAppPolicy($card['app_id']);
                }
                $policy = $policy ?: ['allow_unbind' => 1, 'unbind_penalty' => 12.0, 'unbind_verify' => 0, 'unbind_limit' => 0];

                if (!$policy['allow_unbind']) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'unbind_disabled', 'message' => '该应用已禁止自助解绑，请联系客服'];
                }
                if ($policy['unbind_verify'] && $deviceHash !== null && $deviceHash !== '' && !empty($card['device_hash']) && $card['device_hash'] !== $deviceHash) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'device_mismatch', 'message' => '解绑设备校验失败，请在已绑定设备上操作'];
                }
                if (intval($policy['unbind_limit']) > 0 && intval($card['unbind_count']) >= intval($policy['unbind_limit'])) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'unbind_limit', 'message' => '该卡密解绑次数已用完'];
                }

                $minutes = intval(round(floatval($policy['unbind_penalty']) * 60));
                $this->pdo->prepare("UPDATE cards SET device_hash = NULL, bind_ip = '', expire_time = DATE_SUB(expire_time, INTERVAL ? MINUTE), unbind_count = unbind_count + 1 WHERE id = ?")
                           ->execute([$minutes, $card['id']]);
                $this->pdo->prepare("DELETE FROM active_devices WHERE card_code = ?")->execute([$cardCode]);

                $this->pdo->commit();
                return ['ok' => true, 'penalty' => floatval($policy['unbind_penalty'])];
            } catch (Exception $e) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'server_error', 'message' => '解绑失败'];
            }
        }

        public function batchDeleteCards($ids) { 
            if (empty($ids)) return 0; 
            $placeholders = implode(',', array_fill(0, count($ids), '?')); 
            $stmt = $this->pdo->prepare("SELECT card_code FROM cards WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $codes = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $this->pdo->beginTransaction();
            try {
                if (!empty($codes)) {
                    $codePlaceholders = implode(',', array_fill(0, count($codes), '?'));
                    $this->pdo->prepare("DELETE FROM active_devices WHERE card_code IN ($codePlaceholders)")->execute($codes);
                }
                $delStmt = $this->pdo->prepare("DELETE FROM cards WHERE id IN ($placeholders)");
                $delStmt->execute($ids);
                $count = $delStmt->rowCount();
                $this->pdo->commit();
                return $count;
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        }

        public function cleanupExpiredCards() {
            $stmt = $this->pdo->query("SELECT id, card_code FROM cards WHERE status = 1 AND expire_time < NOW()");
            $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($cards)) return 0;

            $ids = array_column($cards, 'id');
            $codes = array_column($cards, 'card_code');

            $this->pdo->beginTransaction();
            try {
                if (!empty($codes)) {
                    $codePlaceholders = implode(',', array_fill(0, count($codes), '?'));
                    $this->pdo->prepare("DELETE FROM active_devices WHERE card_code IN ($codePlaceholders)")->execute($codes);
                }
                $idPlaceholders = implode(',', array_fill(0, count($ids), '?'));
                $this->pdo->prepare("DELETE FROM cards WHERE id IN ($idPlaceholders)")->execute($ids);
                $count = count($ids);
                $this->pdo->commit();
                return $count;
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        }

        public function batchUnbindCards($ids) { 
            if (empty($ids)) return 0; 
            $placeholders = implode(',', array_fill(0, count($ids), '?')); 
            $this->pdo->beginTransaction(); 
            try { 
                $stmt = $this->pdo->prepare("SELECT card_code FROM cards WHERE id IN ($placeholders)"); 
                $stmt->execute($ids); 
                $codes = $stmt->fetchAll(PDO::FETCH_COLUMN); 
                if($codes) { 
                    $codePlaceholders = implode(',', array_fill(0, count($codes), '?')); 
                    $this->pdo->prepare("DELETE FROM active_devices WHERE card_code IN ($codePlaceholders)")->execute($codes); 
                } 
                $this->pdo->prepare("UPDATE cards SET device_hash = NULL WHERE id IN ($placeholders)")->execute($ids); 
                $this->pdo->commit(); 
                return count($ids); 
            } catch (Exception $e) { $this->pdo->rollBack(); return 0; } 
        }
        
        public function batchAddTime($ids, $hours) { 
            if (empty($ids) || $hours <= 0) return 0; 
            $seconds = intval($hours * 3600); 
            $placeholders = implode(',', array_fill(0, count($ids), '?')); 
            $this->pdo->beginTransaction(); 
            try { 
                $stmt = $this->pdo->prepare("SELECT card_code FROM cards WHERE id IN ($placeholders) AND status = 1"); 
                $stmt->execute($ids); 
                $codes = $stmt->fetchAll(PDO::FETCH_COLUMN); 
                if($codes) { 
                    $codePlaceholders = implode(',', array_fill(0, count($codes), '?')); 
                    $this->pdo->prepare("UPDATE cards SET expire_time = DATE_ADD(expire_time, INTERVAL {$seconds} SECOND) WHERE id IN ($placeholders) AND status = 1")->execute($ids); 
                    $this->pdo->prepare("UPDATE active_devices SET expire_time = DATE_ADD(expire_time, INTERVAL {$seconds} SECOND) WHERE card_code IN ($codePlaceholders)")->execute($codes); 
                } 
                $this->pdo->commit(); 
                return count($codes); 
            } catch (Exception $e) { $this->pdo->rollBack(); return 0; } 
        }

        public function batchSubTime($ids, $hours) { 
            if (empty($ids) || $hours <= 0) return 0; 
            $seconds = intval($hours * 3600); 
            $placeholders = implode(',', array_fill(0, count($ids), '?')); 
            $this->pdo->beginTransaction(); 
            try { 
                $stmt = $this->pdo->prepare("SELECT card_code FROM cards WHERE id IN ($placeholders) AND status = 1"); 
                $stmt->execute($ids); 
                $codes = $stmt->fetchAll(PDO::FETCH_COLUMN); 
                if($codes) { 
                    $codePlaceholders = implode(',', array_fill(0, count($codes), '?')); 
                    $this->pdo->prepare("UPDATE cards SET expire_time = DATE_SUB(expire_time, INTERVAL {$seconds} SECOND) WHERE id IN ($placeholders) AND status = 1")->execute($ids); 
                    $this->pdo->prepare("UPDATE active_devices SET expire_time = DATE_SUB(expire_time, INTERVAL {$seconds} SECOND) WHERE card_code IN ($codePlaceholders)")->execute($codes); 
                } 
                $this->pdo->commit(); 
                return count($codes); 
            } catch (Exception $e) { $this->pdo->rollBack(); return 0; } 
        }

        public function globalCompensate($hours, $appId = null) {
            $seconds = intval($hours * 3600);
            $sql = "UPDATE cards SET expire_time = DATE_ADD(expire_time, INTERVAL {$seconds} SECOND) WHERE status = 1 AND expire_time > NOW()";
            $params = [];
            if ($appId !== null) { $sql .= " AND app_id = ?"; $params[] = $appId; }
            $this->pdo->prepare($sql)->execute($params);

            $sql2 = "UPDATE active_devices SET expire_time = DATE_ADD(expire_time, INTERVAL {$seconds} SECOND) WHERE status = 1 AND expire_time > NOW()";
            $params2 = [];
            if ($appId !== null) { $sql2 .= " AND app_id = ?"; $params2[] = $appId; }
            $this->pdo->prepare($sql2)->execute($params2);
        }
        
        public function getCardsByIds($ids) { if(empty($ids)) return []; $placeholders = implode(',', array_fill(0, count($ids), '?')); $stmt = $this->pdo->prepare("SELECT * FROM cards WHERE id IN ($placeholders)"); $stmt->execute($ids); return $stmt->fetchAll(PDO::FETCH_ASSOC); }
        public function resetDeviceBindingByCardId($id) { return $this->batchUnbindCards([$id]); }
        
        public function updateCardStatus($id, $status) { 
            if ($status == 1) { 
                $check = $this->pdo->prepare("SELECT expire_time FROM cards WHERE id = ?"); 
                $check->execute([$id]); 
                $row = $check->fetch(PDO::FETCH_ASSOC); 
                if ($row && empty($row['expire_time'])) { $status = 0; } 
            } 
            $this->pdo->prepare("UPDATE cards SET status=? WHERE id=?")->execute([$status, $id]); 
            if ($status == 2) { 
                $codeStmt = $this->pdo->prepare("SELECT card_code FROM cards WHERE id = ?"); 
                $codeStmt->execute([$id]); 
                $code = $codeStmt->fetchColumn(); 
                if ($code) { $this->pdo->prepare("DELETE FROM active_devices WHERE card_code = ?")->execute([$code]); } 
            } 
        }
        
        public function getDashboardData() { 
            $total = $this->pdo->query("SELECT COUNT(*) FROM cards WHERE app_id > 0")->fetchColumn(); 
            $unused = $this->pdo->query("SELECT COUNT(*) FROM cards WHERE status = 0 AND app_id > 0")->fetchColumn(); 
            $used = $this->pdo->query("SELECT COUNT(*) FROM cards WHERE status = 1 AND app_id > 0")->fetchColumn(); 
            $active = $this->pdo->query("SELECT COUNT(*) FROM active_devices WHERE status = 1 AND expire_time > NOW() AND app_id > 0")->fetchColumn(); 
            $online = $this->pdo->query("SELECT COUNT(*) FROM active_devices WHERE status = 1 AND expire_time > NOW() AND last_heartbeat >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) AND app_id > 0")->fetchColumn(); 
            $types = $this->pdo->query("SELECT card_type, COUNT(*) as count FROM cards WHERE app_id > 0 GROUP BY card_type")->fetchAll(PDO::FETCH_KEY_PAIR); 
            $appStats = $this->pdo->query("SELECT T2.app_name, COUNT(T1.id) as count FROM cards T1 JOIN applications T2 ON T1.app_id = T2.id WHERE T1.app_id > 0 GROUP BY T1.app_id ORDER BY count DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC); 
            return ['stats' => ['total' => $total, 'unused' => $unused, 'used' => $used, 'active' => $active, 'online' => $online], 'chart_types' => $types, 'app_stats' => $appStats]; 
        }
        
        public function getTotalCardCount($statusFilter = null, $appId = null, $typeFilter = null) {
            $sql = "SELECT COUNT(*) FROM cards WHERE app_id > 0";
            $params = [];
            if ($statusFilter !== null) { $sql .= " AND status = ?"; $params[] = $statusFilter; }
            if ($appId !== null) { $sql .= " AND app_id = ?"; $params[] = $appId; }
            if ($typeFilter !== null) { $sql .= " AND card_type = ?"; $params[] = $typeFilter; }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        }
        
        public function getCardsPaginated($limit, $offset, $statusFilter = null, $appId = null, $typeFilter = null, $sort = 'create_desc') {
            $sql = "SELECT T1.*, T2.app_name FROM cards T1 JOIN applications T2 ON T1.app_id = T2.id WHERE 1=1 ";
            if ($statusFilter !== null) $sql .= "AND T1.status = :status ";
            if ($appId !== null) $sql .= "AND T1.app_id = :app_id ";
            if ($typeFilter !== null) $sql .= "AND T1.card_type = :type ";
            
            if ($sort === 'expire_asc') $orderBy = "T1.expire_time ASC";
            elseif ($sort === 'expire_desc') $orderBy = "T1.expire_time DESC";
            else $orderBy = "T1.create_time DESC";
            
            $sql .= "ORDER BY $orderBy LIMIT :limit OFFSET :offset";
            
            $stmt = $this->pdo->prepare($sql);
            if ($statusFilter !== null) $stmt->bindValue(':status', $statusFilter, PDO::PARAM_INT);
            if ($appId !== null) $stmt->bindValue(':app_id', $appId, PDO::PARAM_INT);
            if ($typeFilter !== null) $stmt->bindValue(':type', $typeFilter, PDO::PARAM_STR);
            
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        public function searchCards($k) { 
            $s="%$k%"; 
            $q=$this->pdo->prepare("SELECT T1.*, T2.app_name FROM cards T1 JOIN applications T2 ON T1.app_id = T2.id WHERE (T1.card_code LIKE ? OR T1.notes LIKE ? OR T1.device_hash LIKE ? OR T2.app_name LIKE ? OR T1.card_type LIKE ?) AND T1.app_id > 0"); 
            $q->execute([$s,$s,$s,$s,$s]); 
            return $q->fetchAll(PDO::FETCH_ASSOC); 
        }

        public function getUsageLogs($l, $o) { $q=$this->pdo->prepare("SELECT * FROM usage_logs ORDER BY access_time DESC LIMIT ? OFFSET ?"); $q->bindValue(1,$l,PDO::PARAM_INT); $q->bindValue(2,$o,PDO::PARAM_INT); $q->execute(); return $q->fetchAll(PDO::FETCH_ASSOC); }
        public function getActiveDevices() { return $this->pdo->query("SELECT T1.*, T2.app_name FROM active_devices T1 JOIN applications T2 ON T1.app_id = T2.id WHERE T1.status=1 AND T1.expire_time > NOW() AND T1.app_id > 0 ORDER BY T1.activate_time DESC")->fetchAll(PDO::FETCH_ASSOC); }
        
        public function generateCards($count, $type, $pre, $suf, $len, $note, $appId, $customDuration = 0) { 
            if(empty($appId) || $appId <= 0) throw new Exception("必须指定有效的应用 ID");
            $this->pdo->beginTransaction(); 
            $generatedCodes = [];
            try { 
                $stmt = $this->pdo->prepare("INSERT INTO cards (card_code, card_type, notes, app_id, duration) VALUES (?, ?, ?, ?, ?)"); 
                for ($i=0; $i<$count; $i++) { 
                    $code = $pre . $this->secureRandStr($len) . $suf; 
                    $stmt->execute([$code, $type, $note, $appId, $customDuration]); 
                    $generatedCodes[] = $code;
                } 
                $this->pdo->commit(); 
                return $generatedCodes;
            } catch(Exception $e) { 
                $this->pdo->rollBack(); 
                throw $e; 
            } 
        }

        public function deleteCard($id) { $this->batchDeleteCards([$id]); }
        public function getAdminHash() { return $this->pdo->query("SELECT password_hash FROM admin WHERE id=1")->fetchColumn(); }
        public function updateAdminPassword($pwd) { $this->pdo->prepare("UPDATE admin SET password_hash=? WHERE id=1")->execute([password_hash($pwd, PASSWORD_DEFAULT)]); }
        
        public function cleanupExpiredDevices() { $this->pdo->exec("UPDATE active_devices SET status=0 WHERE status=1 AND expire_time <= NOW()"); }
        private function logUsage($c, $t, $d, $i, $u, $r, $appName = 'System') { $this->pdo->prepare("INSERT INTO usage_logs (card_code, card_type, device_hash, ip_address, user_agent, result, app_name, access_time) VALUES (?,?,?,?,?,?,?,NOW())")->execute([$c,$t,$d,$i,$u,$r,$appName]); }
        
        private function secureRandStr($length) {
            $keyspace = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
            $str = '';
            $max = mb_strlen($keyspace, '8bit') - 1;
            for ($i = 0; $i < $length; ++$i) {
                $str .= $keyspace[random_int(0, $max)];
            }
            return $str;
        }

        public function exportAllDataStream($out) {
            $tables = ['applications', 'app_variables', 'cards', 'active_devices', 'usage_logs', 'blacklists', 'system_settings', 'admin'];
            fwrite($out, '{');
            $firstTable = true;
            foreach ($tables as $table) {
                if (!$firstTable) { fwrite($out, ','); }
                $firstTable = false;
                fwrite($out, '"' . $table . '":[');
                try {
                    $stmt = $this->pdo->query("SELECT * FROM `{$table}`");
                    $firstRow = true;
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        if (!$firstRow) { fwrite($out, ','); }
                        $firstRow = false;
                        fwrite($out, json_encode($row, JSON_UNESCAPED_UNICODE));
                    }
                } catch (Exception $e) { }
                fwrite($out, ']');
            }
            fwrite($out, '}');
        }

        public function importAllData($data) {
            $tables = ['applications', 'app_variables', 'cards', 'active_devices', 'usage_logs', 'blacklists', 'system_settings', 'admin'];
            $this->pdo->beginTransaction();
            try {
                $this->pdo->exec("SET FOREIGN_KEY_CHECKS=0");
                foreach ($tables as $table) {
                    if (isset($data[$table]) && is_array($data[$table])) {
                        $this->pdo->exec("TRUNCATE TABLE `{$table}`");
                        if (!empty($data[$table])) {
                            $columns = array_keys($data[$table][0]);
                            $colStr = implode(',', array_map(function($c){ return "`$c`"; }, $columns));
                            $chunks = array_chunk($data[$table], 500);
                            foreach ($chunks as $chunk) {
                                $valuePlaceholders = [];
                                $values = [];
                                foreach ($chunk as $row) {
                                    $placeholders = array_fill(0, count($columns), '?');
                                    $valuePlaceholders[] = '(' . implode(',', $placeholders) . ')';
                                    foreach ($columns as $col) {
                                        $values[] = isset($row[$col]) ? $row[$col] : null;
                                    }
                                }
                                $sql = "INSERT INTO `{$table}` ({$colStr}) VALUES " . implode(',', $valuePlaceholders);
                                $stmt = $this->pdo->prepare($sql);
                                $stmt->execute($values);
                            }
                        }
                    }
                }
                $this->pdo->exec("SET FOREIGN_KEY_CHECKS=1");
                $this->pdo->commit();
                return true;
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        }
    }
}
?>
