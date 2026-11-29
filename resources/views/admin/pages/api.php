<?php if (!defined('DB_INSTALLED_CHECK')) exit;

// 安装器生成的 config.php 不含 BASE_PATH，这里必须自算兜底，否则整页 500
$gyRoot = dirname(__DIR__, 4);
if (defined('BASE_PATH') && is_dir(BASE_PATH)) {
    $gyRoot = BASE_PATH;
}
$gyNeed = [
    '/app/Api/GyProtocol.php',
    '/app/Infrastructure/Crypto/GyCrypto.php',
    '/app/Infrastructure/Cache/SharedStore.php',
];
$gyMissing = [];
foreach ($gyNeed as $rel) {
    if (!is_file($gyRoot . $rel)) $gyMissing[] = $rel;
}
if ($gyMissing) {
    echo '<div class="e-card"><div class="e-card-body" style="padding:24px; color:var(--color-error); line-height:1.8;">'
        . '通讯模块文件缺失，请重新完整上传：<br><code>' . htmlspecialchars(implode('<br>', $gyMissing)) . '</code>'
        . '</div></div>';
    return;
}
require_once $gyRoot . '/app/Api/GyProtocol.php';

try {
    GyProtocol::ensure_defaults($db);
    $apiConf   = GyProtocol::settings($db);
    $apiApps   = $db->getApps();
    $apiSuites = GyCrypto::suites();
} catch (Throwable $e) {
    echo '<div class="e-card"><div class="e-card-body" style="padding:24px; color:var(--color-error);">通讯模块初始化失败：' . htmlspecialchars($e->getMessage()) . '</div></div>';
    return;
}

$compatLeft = 0;
if (!empty($apiConf['compat_until']) && $apiConf['compat_until'] > time()) {
    $compatLeft = (int)ceil(($apiConf['compat_until'] - time()) / 86400);
}
$storeLabel = ['redis' => 'Redis', 'apcu' => 'APCu', 'mysql' => 'MySQL'];
?>
<style>
.api-hero { display:flex; gap:14px; flex-wrap:wrap; margin-bottom: 22px; }
.api-hero-card { flex:1 1 180px; background: var(--bg-layout); border:1px solid var(--border-color); border-radius: 18px; padding: 16px 18px; }
.api-hero-card .k { font-size: 11px; letter-spacing: .8px; text-transform: uppercase; color: var(--text-tertiary); font-weight: 700; }
.api-hero-card .v { font-size: 18px; font-weight: 700; color: var(--text-primary); margin-top: 6px; display:flex; align-items:center; gap:8px; }
.api-hero-card .v small { font-size: 12px; font-weight: 500; color: var(--text-tertiary); }
.api-row { display:flex; align-items:center; justify-content:space-between; gap:16px; padding: 14px 16px; border-radius: 14px; background: var(--bg-layout); border:1px solid transparent; transition: all .2s; }
.api-row + .api-row { margin-top: 10px; }
.api-row:hover { border-color: rgba(59,130,246,.18); }
.api-row .t { font-size: 14px; font-weight: 600; color: var(--text-primary); }
.api-row .d { font-size: 12px; color: var(--text-tertiary); margin-top: 3px; line-height: 1.5; }
.api-suite { display:flex; gap:10px; flex-wrap: wrap; margin-top: 10px; }
.api-suite label { display:flex; align-items:center; gap:8px; font-size: 13px; padding: 10px 14px; border-radius: 12px; background: var(--bg-layout); border: 1px solid var(--border-color); cursor: pointer; }
.api-code { background: #0f172a; color:#cbd5e1; border-radius: 14px; padding: 14px 16px; font-family: 'JetBrains Mono', Consolas, monospace; font-size: 12px; line-height: 1.7; overflow-x:auto; }
.api-code .c { color:#64748b; }
.api-code .s { color:#7dd3fc; }
/* iOS 风格开关（本页独立使用，settings.php 里的同名样式不会随 AJAX 换页带过来） */
.ios-switch { position: relative; display: inline-block; width: 44px; height: 24px; flex-shrink: 0; }
.ios-switch input { opacity: 0; width: 0; height: 0; }
.ios-slider {
    position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
    background-color: var(--border-color-input); transition: .3s cubic-bezier(0.4, 0, 0.2, 1);
    border-radius: 24px;
}
.ios-slider:before {
    position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px;
    background-color: white; transition: .3s cubic-bezier(0.4, 0, 0.2, 1); border-radius: 50%;
    box-shadow: 0 2px 4px rgba(0,0,0,0.15);
}
.ios-switch input:checked + .ios-slider { background-color: var(--color-primary); }
.ios-switch input:checked + .ios-slider:before { transform: translateX(20px); }
.api-token { font-family: 'JetBrains Mono', Consolas, monospace; font-size: 13px; background: var(--bg-layout); border:1px dashed var(--border-color-input); border-radius: 12px; padding: 10px 14px; display:flex; justify-content:space-between; align-items:center; gap:12px; word-break: break-all; }
@media (max-width: 768px) {
    .api-hero-card { flex: 1 1 100%; }
    .api-row { flex-direction: column; align-items: flex-start; }
    .api-suite label { width: 100%; }
}
</style>

<h2 class="page-title"><?= t('通讯与安全') ?></h2>
<p class="page-desc"><?= t('签名协议 · 密钥派生 · 防重放 · 多语言加密套件') ?></p>

<div class="api-hero">
    <div class="api-hero-card">
        <div class="k">PROTOCOL</div>
        <div class="v"><i class="ph-fill ph-shield-check" style="color:var(--color-primary)"></i> v2026.11.29</div>
    </div>
    <div class="api-hero-card">
        <div class="k">MODE</div>
        <div class="v"><?= $apiConf['mode'] === 'strict' ? t('强制签名') : t('兼容迁移') ?></div>
    </div>
    <div class="api-hero-card">
        <div class="k">SUITES</div>
        <div class="v"><?= count($apiConf['suites']) ?> <small><?= t('个启用') ?></small></div>
    </div>
    <div class="api-hero-card">
        <div class="k">REPLAY WINDOW</div>
        <div class="v"><?= intval($apiConf['window']) ?> <small><?= t('秒') ?></small></div>
    </div>
    <div class="api-hero-card">
        <div class="k">SESSION</div>
        <div class="v"><?= $apiConf['session'] ? intval($apiConf['session_ttl']) : 0 ?> <small><?= $apiConf['session'] ? t('秒票据') : t('已关闭') ?></small></div>
    </div>
    <div class="api-hero-card">
        <div class="k">NONCE STORE</div>
        <div class="v"><?= $storeLabel[$apiConf['store']] ?? 'MySQL' ?></div>
    </div>
</div>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
    <input type="hidden" name="save_api_settings" value="1">

    <div class="e-card">
        <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-lock-key" style="color:var(--color-primary); margin-right:6px;"></i><?= t('传输策略') ?></div>
        <div class="e-card-body" style="padding: 18px 24px 24px;">
            <div class="api-row">
                <div style="flex:1; min-width: 220px;">
                    <div class="t"><?= t('接入模式') ?></div>
                    <div class="d"><?= t('「兼容迁移」同时接受旧版明文请求；「强制签名」只接受 签名信封，未升级的客户端会被拒绝。') ?></div>
                </div>
                <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-end; flex-shrink:0;">
                    <select name="api_mode" class="e-select" style="width: 190px;">
                        <option value="compat" <?= $apiConf['mode_raw'] === 'compat' ? 'selected' : '' ?>><?= t('兼容迁移') ?></option>
                        <option value="strict" <?= $apiConf['mode_raw'] === 'strict' ? 'selected' : '' ?>><?= t('强制签名') ?></option>
                    </select>
                    <?php if ($apiConf['mode_raw'] === 'compat' && $apiConf['mode'] === 'strict'): ?>
                        <div style="font-size:12px; color:var(--color-warning); font-weight:600; max-width:190px; text-align:right;"><?= t('兼容期已到期，当前已自动按「强制签名」处理。') ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="api-row" style="align-items:flex-start;">
                <div style="flex:1; min-width: 220px;">
                    <div class="t"><?= t('加密套件') ?></div>
                    <div class="d"><?= t('至少启用一个。易语言 / VB / Delphi 建议只启用 AES-256-CBC；现代语言可启用 AES-256-GCM。') ?></div>
                    <div class="api-suite">
                        <?php foreach ($apiSuites as $sid => $label): ?>
                        <label>
                            <input type="checkbox" name="api_suites[]" value="<?= $sid ?>" <?= in_array($sid, $apiConf['suites'], true) ? 'checked' : '' ?>>
                            <span><?= htmlspecialchars($label) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="api-row">
                <div style="flex:1; min-width: 220px;">
                    <div class="t"><?= t('报文编码') ?></div>
                    <div class="d"><?= t('Base64URL 无需二次转义，适合 URL / 表单场景；Hex 便于老语言调试。') ?></div>
                </div>
                <select name="api_encoding" class="e-select" style="width: 190px;">
                    <option value="b64u" <?= $apiConf['encoding'] === 'b64u' ? 'selected' : '' ?>>Base64URL</option>
                    <option value="hex" <?= $apiConf['encoding'] === 'hex' ? 'selected' : '' ?>>Hex</option>
                </select>
            </div>

            <div class="api-row">
                <div style="flex:1; min-width: 220px;">
                    <div class="t"><?= t('时间戳窗口') ?></div>
                    <div class="d"><?= t('请求 ts 与服务器时间相差超过该秒数即拒绝，用于阻断重放。') ?></div>
                </div>
                <input type="number" name="api_ts_window" class="e-input" min="30" max="3600" value="<?= intval($apiConf['window']) ?>" style="width: 190px;">
            </div>

            <div class="api-row">
                <div style="flex:1; min-width: 220px;">
                    <div class="t"><?= t('兼容模式自动关闭') ?></div>
                    <div class="d"><?= t('设置后倒计时结束自动切到强制签名，避免「兼容」长期开着变成后门。0 表示不自动关闭。') ?>
                        <?php if ($compatLeft > 0): ?>
                            <span style="color:var(--color-warning); font-weight:600;"><?= t('剩余') ?> <?= $compatLeft ?> <?= t('天') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <input type="number" name="api_compat_days" class="e-input" min="0" max="365" value="<?= $compatLeft ?>" style="width: 190px;">
            </div>

            <div class="api-row">
                <div style="flex:1;"><div class="t"><?= t('会话票据') ?></div><div class="d"><?= t('首次验证后签发短时票据，后续心跳改用票据密钥，长期 App Secret 不再反复出现在请求里。') ?></div></div>
                <label class="ios-switch"><input type="checkbox" name="api_session" value="1" <?= $apiConf['session'] ? 'checked' : '' ?>><span class="ios-slider"></span></label>
            </div>
            <div class="api-row">
                <div style="flex:1; min-width: 220px;">
                    <div class="t"><?= t('票据有效期') ?></div>
                    <div class="d"><?= t('每次成功调用自动续期（滑动窗口）。建议 900 ~ 3600 秒。') ?></div>
                </div>
                <input type="number" name="api_session_ttl" class="e-input" min="300" max="86400" value="<?= intval($apiConf['session_ttl']) ?>" style="width: 190px;">
            </div>

            <div class="api-row">
                <div style="flex:1;"><div class="t"><?= t('响应加密') ?></div><div class="d"><?= t('关闭后服务端返回明文 JSON（仅建议调试时关闭）。') ?></div></div>
                <label class="ios-switch"><input type="checkbox" name="api_resp_encrypt" value="1" <?= $apiConf['resp_enc'] ? 'checked' : '' ?>><span class="ios-slider"></span></label>
            </div>
            <div class="api-row">
                <div style="flex:1;"><div class="t"><?= t('防重放 nonce') ?></div><div class="d"><?= t('同一 nonce 只允许使用一次，窗口外自动回收。') ?></div></div>
                <label class="ios-switch"><input type="checkbox" name="api_replay" value="1" <?= $apiConf['replay'] ? 'checked' : '' ?>><span class="ios-slider"></span></label>
            </div>
            <div class="api-row">
                <div style="flex:1;"><div class="t"><?= t('兼容旧版明文客户端') ?></div><div class="d"><?= t('全部客户端升级到新协议后请关闭此项。') ?></div></div>
                <label class="ios-switch"><input type="checkbox" name="api_legacy_plain" value="1" <?= $apiConf['legacy_plain'] ? 'checked' : '' ?>><span class="ios-slider"></span></label>
            </div>
            <div class="api-row">
                <div style="flex:1;"><div class="t"><?= t('兼容旧版管理令牌') ?></div><div class="d"><?= t('仍接受历史默认令牌 GuYiAdmin123，迁移完成后请关闭。') ?></div></div>
                <label class="ios-switch"><input type="checkbox" name="api_legacy_token" value="1" <?= $apiConf['legacy_token'] ? 'checked' : '' ?>><span class="ios-slider"></span></label>
            </div>

            <div style="margin-top: 22px;">
                <button type="submit" class="e-btn e-btn-primary" style="height:44px; padding: 0 26px;"><i class="ph ph-floppy-disk"></i> <?= t('保存通讯策略') ?></button>
            </div>
        </div>
    </div>
</form>

<div class="e-card" style="margin-top: 22px;">
    <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-key" style="color:#8b5cf6; margin-right:6px;"></i><?= t('应用密钥') ?></div>
    <div class="e-card-body" style="padding: 12px 24px 24px;">
        <div class="e-table-wrap">
            <table class="e-table">
                <thead>
                    <tr>
                        <th><?= t('应用') ?></th>
                        <th>App Key (kid)</th>
                        <th><?= t('密钥指纹') ?></th>
                        <th><?= t('版本') ?></th>
                        <th><?= t('变量版本') ?></th>
                        <th><?= t('操作') ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($apiApps as $a): ?>
                    <tr>
                        <td style="font-weight:600; color:var(--text-primary);"><?= htmlspecialchars($a['app_name']) ?></td>
                        <td class="mono" style="font-size:12px;"><?= htmlspecialchars($a['app_key']) ?></td>
                        <td class="mono" style="font-size:12px; color:var(--text-tertiary);"><?= GyCrypto::fingerprint($a['api_secret'] ?? '') ?></td>
                        <td><span class="e-tag">v<?= intval($a['key_version'] ?? 1) ?></span></td>
                        <td><span class="e-tag e-tag-blue">#<?= intval($a['vars_version'] ?? 0) ?></span></td>
                        <td>
                            <div class="flex gap-2">
                                <button type="button" class="e-btn e-btn-link" onclick="singleActionForm('rotate_app_secret', <?= $a['id'] ?>, 'app_id')"><?= t('轮换密钥') ?></button>
                                <button type="button" class="e-btn e-btn-link" style="color:var(--color-warning);" onclick="singleActionForm('rotate_app_key', <?= $a['id'] ?>, 'app_id')"><?= t('重置 App Key') ?></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; if (empty($apiApps)): ?>
                    <tr><td colspan="6" style="text-align:center;"><?= t('暂无应用') ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p style="font-size:12px; color:var(--text-tertiary); margin-top:12px; line-height:1.6;">
            <?= t('轮换密钥会立即让旧密钥失效：已发布客户端必须同步更新 App Secret。轮换前请确认历史版本已停用。') ?>
        </p>
    </div>
</div>

<div class="e-card" style="margin-top: 22px;">
    <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-robot" style="color:var(--color-success); margin-right:6px;"></i><?= t('管理对接令牌') ?></div>
    <div class="e-card-body" style="padding: 12px 24px 24px;">
        <div class="api-token">
            <span id="adminTokenText"><?= htmlspecialchars($apiConf['admin_token']) ?></span>
            <span style="display:flex; gap:8px; flex-shrink:0;">
                <button type="button" class="e-btn e-btn-default" onclick="copy('<?= htmlspecialchars($apiConf['admin_token']) ?>')"><?= t('复制') ?></button>
                <button type="button" class="e-btn e-btn-danger" onclick="singleActionForm('regen_admin_token', 1)"><?= t('重新生成') ?></button>
            </span>
        </div>
        <p style="font-size:12px; color:var(--text-tertiary); margin-top:12px; line-height:1.6;">
            <?= t('发卡网 / 后台对接生成卡密、封禁等接口时作为 api_token 使用，请勿写进客户端。') ?>
        </p>
    </div>
</div>

<div class="e-card" style="margin-top: 22px;">
    <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-code" style="color:var(--text-secondary); margin-right:6px;"></i><?= t('协议速览') ?></div>
    <div class="e-card-body" style="padding: 0 24px 24px;">
        <div class="api-code">
<span class="c"><?= t('// 1. 由 App Secret 派生四个方向密钥') ?></span>
key = HKDF-SHA256(secret, salt="GYSIGN|" + kid, info="GYSIGN/req/enc", 32)
<span class="c"><?= t('// 2. 请求信封') ?></span>
{ "v":4, "kid":"<?= htmlspecialchars($apiApps[0]['app_key'] ?? 'gy_XXXX') ?>", "ts":<?= time() ?>, "n":"<?= t('16 位随机 hex') ?>",
  "enc":"aes256cbc-hmac256", "p":"Base64URL(IV | cipher | HMAC)", "sig":"HMAC-SHA256 hex" }
<span class="c"><?= t('// 3. 签名原文') ?></span>
<span class="s">"GYSIGN\n4\n{kid}\n{ts}\n{n}\n{enc}\n{p}"</span>
        </div>
        <p style="font-size:12px; color:var(--text-tertiary); margin-top:12px;">
            <?= t('完整字段定义、各语言示例与易语言模块见仓库 docs/PROTOCOL.md。') ?>
        </p>
    </div>
</div>
