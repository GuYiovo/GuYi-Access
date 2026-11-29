<?php
if (isset($_GET['action']) && $_GET['action'] === 'export_system') {
    ini_set('memory_limit', '512M'); set_time_limit(240);
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="System_Migrate_'.date('YmdHis').'.json"');
    $out = fopen('php://output', 'w'); $db->exportAllDataStream($out); fclose($out); exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batch_export'])) {
    verifyCSRF(); $ids = $_POST['ids'] ?? [];
    if (empty($ids)) { echo "<script>alert('请先勾选需要导出的卡密'); history.back();</script>"; exit; }
    $data = $db->getCardsByIds($ids);
    header('Content-Type: text/plain'); header('Content-Disposition: attachment; filename="cards_export_'.date('YmdHis').'.txt"');
    foreach ($data as $row) { echo "{$row['card_code']}\r\n"; } exit;
}

$msg = ''; $errorMsg = ''; $generatedCardsText = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCSRF();
    try {
        if (isset($_POST['create_app'])) {
            $appName = trim($_POST['app_name']); if (empty($appName)) throw new Exception("应用名称不能为空");
            $db->createApp(htmlspecialchars($appName), htmlspecialchars($_POST['app_version'] ?? ''), htmlspecialchars($_POST['app_notes']));
            $msg = "应用创建成功";
        } elseif (isset($_POST['toggle_app'])) { $db->toggleAppStatus(intval($_POST['app_id'])); $msg = "状态已更新";
        } elseif (isset($_POST['delete_app'])) { $db->deleteApp(intval($_POST['app_id'])); $msg = "应用已删除";
        } elseif (isset($_POST['edit_app'])) { 
            $appName = trim($_POST['app_name']); if (empty($appName)) throw new Exception("应用名称不能为空");
            $db->updateApp(intval($_POST['app_id']), htmlspecialchars($appName), htmlspecialchars($_POST['app_version'] ?? ''), htmlspecialchars($_POST['app_notes']), htmlspecialchars($_POST['update_url'] ?? ''), isset($_POST['force_update']) ? 1 : 0);
            $msg = "信息已更新";
        } elseif (isset($_POST['reset_secret'])) {
            $db->resetAppSecret(intval($_POST['app_id']));
            $msg = "通讯加密密钥 (API Secret) 已重置";
        } elseif (isset($_POST['add_var'])) {
            $varKey = trim($_POST['var_key']); if (empty($varKey)) throw new Exception("变量名不能为空");
            $db->addAppVariable(intval($_POST['var_app_id']), htmlspecialchars($varKey), htmlspecialchars(trim($_POST['var_value'])), isset($_POST['var_public']) ? 1 : 0);
            $msg = "变量添加成功";
        } elseif (isset($_POST['edit_var'])) {
            $varKey = trim($_POST['var_key']); if (empty($varKey)) throw new Exception("变量名不能为空");
            $db->updateAppVariable(intval($_POST['var_id']), htmlspecialchars($varKey), htmlspecialchars(trim($_POST['var_value'])), isset($_POST['var_public']) ? 1 : 0);
            $msg = "变量更新成功";
        } elseif (isset($_POST['del_var'])) { $db->deleteAppVariable(intval($_POST['var_id'])); $msg = "变量已删除";
        } elseif (isset($_POST['batch_delete'])) { $count = $db->batchDeleteCards($_POST['ids'] ?? []); $msg = sprintf(t('已删除 %d 张'), $count);
        } elseif (isset($_POST['batch_unbind'])) { $count = $db->batchUnbindCards($_POST['ids'] ?? []); $msg = sprintf(t('已解绑 %d 个'), $count);
        } elseif (isset($_POST['batch_add_time'])) { $hours = floatval($_POST['add_hours']); $count = $db->batchAddTime($_POST['ids'] ?? [], $hours); $msg = sprintf(t('已加时 %d 张'), $count);
        } elseif (isset($_POST['batch_sub_time'])) { $hours = floatval($_POST['sub_hours']); $count = $db->batchSubTime($_POST['ids'] ?? [], $hours); $msg = sprintf(t('已扣时 %d 张'), $count);
        } elseif (isset($_POST['global_compensate'])) {
            $hours = floatval($_POST['comp_hours']); $targetApp = isset($_GET['app_id']) && $_GET['app_id'] !== '' ? intval($_GET['app_id']) : null;
            $db->globalCompensate($hours, $targetApp); $msg = sprintf(t('已统一补偿 %s 小时'), $hours);
        } elseif (isset($_POST['gen_cards'])) {
            $type = $_POST['type']; $customHours = ($type === 'custom') ? floatval($_POST['custom_hours']) : 0;
            if ($type === 'custom' && $customHours <= 0) throw new Exception("时间需大于0");
            $newCodes = $db->generateCards($_POST['num'], $type, $_POST['pre'], '',16, htmlspecialchars($_POST['note']), intval($_POST['app_id']), intval($customHours * 3600));
            $generatedCardsText = implode("\r\n", $newCodes);
            if (isset($_POST['auto_export']) && $_POST['auto_export'] == '1' && !empty($newCodes)) {
                if (ob_get_level()) ob_end_clean(); header('Content-Type: text/plain'); header('Content-Disposition: attachment; filename="new_cards_'.date('YmdHis').'.txt"');
                echo $generatedCardsText; exit;
            }
            $msg = sprintf(t('成功生成 %d 张'), intval($_POST['num']));
        } elseif (isset($_POST['add_blacklist'])) {
            $bl_value = preg_replace('/\s+/', '', trim($_POST['bl_value'])); if (empty($bl_value)) throw new Exception("目标不能为空");
            $db->pdo->prepare("INSERT IGNORE INTO blacklists (type, value, reason) VALUES (?, ?, ?)")->execute([$_POST['bl_type'], $bl_value, htmlspecialchars($_POST['bl_reason']??'')]);
            $msg = "记录已添加";
        } elseif (isset($_POST['del_blacklist'])) { $db->pdo->prepare("DELETE FROM blacklists WHERE id=?")->execute([intval($_POST['id'])]); $msg = "记录已删除";
        } elseif (isset($_POST['del_card'])) { $db->deleteCard(intval($_POST['id'])); $msg = "已删除";
        } elseif (isset($_POST['unbind_card'])) { $db->resetDeviceBindingByCardId(intval($_POST['id'])); $msg = "已解绑";
        } elseif (isset($_POST['update_pwd'])) {
            $pwd1 = $_POST['new_pwd'] ?? ''; $pwd2 = $_POST['confirm_pwd'] ?? '';
            if (empty($pwd1)) throw new Exception("密码不能为空"); if ($pwd1 !== $pwd2) throw new Exception("两次密码不一致");
            $db->updateAdminPassword($pwd1); setcookie('admin_trust', '', time() - 3600, '/'); session_destroy(); header('Location: ../login/login.php'); exit;
        } elseif (isset($_POST['update_profile'])) {
            // [新增] 账号头像双修更新逻辑
            $admin_username = trim($_POST['admin_username']);
            if (empty($admin_username)) throw new Exception("账号不能为空");
            $db->updateAdminUsername($admin_username);

            $avatar_val = '';
            if (isset($_POST['avatar_type']) && $_POST['avatar_type'] === 'upload' && isset($_FILES['admin_avatar_file']) && $_FILES['admin_avatar_file']['error'] === UPLOAD_ERR_OK) {
                // 回退两级到根目录下的 assets/ResourceStorage
                $upload_dir = dirname(dirname(__DIR__)) . '/assets/ResourceStorage/';
                if (!is_dir($upload_dir)) {
                    @mkdir($upload_dir, 0755, true);
                }
                $ext = strtolower(pathinfo($_FILES['admin_avatar_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                    $filename = 'avatar_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['admin_avatar_file']['tmp_name'], $upload_dir . $filename)) {
                        $avatar_val = '../assets/ResourceStorage/' . $filename;
                    }
                }
            }
            if (empty($avatar_val) && isset($_POST['avatar_type']) && $_POST['avatar_type'] === 'url') {
                $avatar_val = trim($_POST['admin_avatar_url'] ?? '');
            }
            if (!empty($avatar_val)) {
                $db->saveSystemSettings(['admin_avatar' => $avatar_val]);
            }
            $msg = "资料修改成功";
            echo "<script>alert('$msg');location.href='cards.php?tab=settings';</script>"; exit;
        } elseif (isset($_POST['update_settings'])) {
            $db->saveSystemSettings([
                'site_title' => $conf_site_title, 'favicon' => $conf_favicon, 'admin_avatar' => $conf_avatar, 
                'enable_bg_image' => isset($_POST['enable_bg_image']) ? '1' : '0',
                'bg_img_opacity' => floatval($_POST['bg_img_opacity'] ?? 0.2), 'card_opacity' => floatval($_POST['card_opacity'] ?? 0.7)
            ]);
            $msg = "配置已保存"; echo "<script>alert('$msg');location.href='cards.php?tab=settings';</script>"; exit;
        } elseif (isset($_POST['ban_card'])) { $db->updateCardStatus(intval($_POST['id']), 2); $msg = "已封禁";
        } elseif (isset($_POST['unban_card'])) { $db->updateCardStatus(intval($_POST['id']), 1); $msg = "已解封";
        } elseif (isset($_POST['clean_expired'])) { $count = $db->cleanupExpiredCards(); $msg = sprintf(t('已清理 %d 张'), $count);
        } elseif (isset($_POST['save_api_settings'])) {
            $allowed = array_keys(GyCrypto::suites());
            $picked  = array_values(array_intersect($allowed, array_map('strval', (array)($_POST['api_suites'] ?? []))));
            if (!$picked) $picked = ['aes256cbc-hmac256'];

            $cur = $db->getSystemSettings();
            $curUntil = intval($cur['api_compat_until'] ?? 0);
            $days = intval($_POST['api_compat_days'] ?? 0);
            $newUntil = $curUntil;
            if ($days <= 0) {
                $newUntil = 0;
            } elseif ($curUntil <= time()) {
                $newUntil = time() + $days * 86400;
            }

            $db->saveSystemSettings([
                'api_mode'         => (($_POST['api_mode'] ?? 'compat') === 'strict') ? 'strict' : 'compat',
                'api_compat_until' => (string)$newUntil,
                'api_suites'       => implode(',', $picked),
                'api_encoding'     => (($_POST['api_encoding'] ?? 'b64u') === 'hex') ? 'hex' : 'b64u',
                'api_ts_window'    => (string)max(30, min(3600, intval($_POST['api_ts_window'] ?? 300))),
                'api_replay'       => isset($_POST['api_replay']) ? '1' : '0',
                'api_resp_encrypt' => isset($_POST['api_resp_encrypt']) ? '1' : '0',
                'api_legacy_plain' => isset($_POST['api_legacy_plain']) ? '1' : '0',
                'api_legacy_token' => isset($_POST['api_legacy_token']) ? '1' : '0',
                'api_session'      => isset($_POST['api_session']) ? '1' : '0',
                'api_session_ttl'  => (string)max(300, min(86400, intval($_POST['api_session_ttl'] ?? 1800))),
            ]);
            $msg = "配置已保存"; echo "<script>alert('$msg');location.href='cards.php?tab=api';</script>"; exit;
        } elseif (isset($_POST['rotate_app_secret'])) {
            $db->rotateAppSecret(intval($_POST['app_id']));
            $msg = "通讯密钥已轮换"; echo "<script>alert('$msg');location.href='cards.php?tab=api';</script>"; exit;
        } elseif (isset($_POST['rotate_app_key'])) {
            $db->rotateAppKey(intval($_POST['app_id']));
            $msg = "App Key 已重置"; echo "<script>alert('$msg');location.href='cards.php?tab=api';</script>"; exit;
        } elseif (isset($_POST['save_app_policy'])) {
            $appId = intval($_POST['app_id'] ?? 0);
            if ($appId <= 0) throw new Exception("应用不存在");
            $db->saveAppPolicy($appId, $_POST);
            $msg = "应用策略已保存";
            echo "<script>alert('$msg');location.href='cards.php?tab=apps';</script>"; exit;
        } elseif (isset($_POST['save_api_codes'])) {
            ApiCodes::save($db, (array)($_POST['codes'] ?? []));
            $msg = "响应码已保存"; echo "<script>alert('$msg');location.href='cards.php?tab=codes';</script>"; exit;
        } elseif (isset($_POST['reset_api_codes'])) {
            ApiCodes::reset($db);
            $msg = "已恢复默认响应码"; echo "<script>alert('$msg');location.href='cards.php?tab=codes';</script>"; exit;
        } elseif (isset($_POST['regen_admin_token'])) {
            $db->saveSystemSettings(['api_admin_token' => bin2hex(random_bytes(24))]);
            $msg = "对接令牌已重新生成"; echo "<script>alert('$msg');location.href='cards.php?tab=api';</script>"; exit;
        } elseif (isset($_POST['import_system'])) {
            ini_set('memory_limit', '512M'); set_time_limit(240);
            if (isset($_FILES['backup_file']) && $_FILES['backup_file']['error'] == UPLOAD_ERR_OK) {
                $content = file_get_contents($_FILES['backup_file']['tmp_name']); $data = json_decode($content, true);
                if (is_array($data)) { $db->importAllData($data); echo "<script>alert('数据已恢复，需重新登录');location.href='cards.php?logout=1';</script>"; exit; } else throw new Exception("无效的格式");
            } else throw new Exception("文件上传失败");
        }
    } catch(Exception $e) { $errorMsg = $e->getMessage(); }
}
?>
