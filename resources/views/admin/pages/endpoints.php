<?php if (!defined('DB_INSTALLED_CHECK')) exit;

$epScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$epHost   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$epScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/admin/cards.php');
$epBase   = rtrim(str_replace('\\', '/', dirname(dirname($epScript))), '/');
$epApiUrl = $epScheme . '://' . $epHost . ($epBase === '' || $epBase === '/' ? '' : $epBase) . '/Verifyfile/api.php';

$epRows = [
    ['verify',    'POST', t('卡密验证 / 心跳续期'),        'card_code、device_hash',        0],
    ['heartbeat', 'POST', t('同上，语义化别名'),            'card_code、device_hash',        0],
    ['vars',      'POST', t('只取公开云端变量（公告、开关）'), ApiCodes::bi('无', 'None'),                        0],
    ['unbind',    'POST', t('客户端自助换绑（扣 12 小时）'),   'card_code',                     0],
    ['logout',    'POST', t('退出登录并解绑设备'),            'card_code',                     0],
    ['generate',  'POST', t('批量生成卡密'),                  'app_id 或 app_key、num、type',   1],
    ['ban',       'POST', t('封禁卡密'),                      'card_code',                     1],
    ['unban',     'POST', t('解封卡密'),                      'card_code',                     1],
    ['del_card',  'POST', t('彻底删除卡密'),                  'card_code',                     1],
    ['kick',      'POST', t('踢下线并解绑设备'),              'card_code',                     1],
    ['blacklist', 'POST', t('写入云端黑名单'),                'device_hash 或 client_ip',      1],
    ['ban_machine', 'POST', t('同上，旧名兼容'),              'device_hash',                   1],
];
?>
<style>
.ep-hero { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:22px; }
.ep-hero-card { flex:1 1 200px; background: var(--bg-layout); border:1px solid var(--border-color); border-radius:18px; padding:16px 18px; }
.ep-hero-card .k { font-size:11px; letter-spacing:.8px; text-transform:uppercase; color:var(--text-tertiary); font-weight:700; }
.ep-hero-card .v { font-size:15px; font-weight:700; color:var(--text-primary); margin-top:8px; display:flex; align-items:center; gap:8px; word-break:break-all; }
.ep-hero-card .v small { font-size:12px; font-weight:500; color:var(--text-tertiary); }
.ep-code { font-family:'JetBrains Mono',Consolas,monospace; font-size:12px; background:var(--bg-layout); border:1px dashed var(--border-color-input); border-radius:12px; padding:10px 14px; word-break:break-all; display:flex; justify-content:space-between; gap:12px; align-items:center; }
.ep-action { font-family:'JetBrains Mono',Consolas,monospace; font-size:12px; color:var(--color-primary); }
.ep-note { font-size:12px; color:var(--text-tertiary); line-height:1.8; }
@media (max-width:768px){ .ep-hero-card{flex:1 1 100%;} }
</style>

<h2 class="page-title"><?= t('接口列表') ?></h2>
<p class="page-desc"><?= t('网络验证对外接口一览，可直接复制地址与会话参数') ?></p>

<div class="ep-hero">
    <div class="ep-hero-card">
        <div class="k">API ENDPOINT</div>
        <div class="v"><?= htmlspecialchars($epApiUrl) ?></div>
    </div>
    <div class="ep-hero-card">
        <div class="k">METHOD</div>
        <div class="v">POST <small>application/json</small></div>
    </div>
    <div class="ep-hero-card">
        <div class="k">AUTH</div>
        <div class="v"><?= t('App Secret / 会话票据') ?></div>
    </div>
</div>

<div class="e-card">
    <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-link" style="color:var(--color-primary); margin-right:6px;"></i><?= t('接入地址') ?></div>
    <div class="e-card-body" style="padding: 16px 24px 20px;">
        <div class="ep-code">
            <span><?= htmlspecialchars($epApiUrl) ?></span>
            <button type="button" class="e-btn e-btn-default" style="flex-shrink:0;" onclick="copy('<?= htmlspecialchars($epApiUrl) ?>')"><?= t('复制') ?></button>
        </div>
        <p class="ep-note" style="margin-top:10px;">
            <?= t('必须使用 HTTPS；请求体为签名加密信封，字段格式见 docs/PROTOCOL.md。') ?>
        </p>
    </div>
</div>

<div class="e-card" style="margin-top:22px;">
    <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-list-dashes" style="color:#8b5cf6; margin-right:6px;"></i><?= t('接口一览') ?></div>
    <div class="e-card-body" style="padding: 10px 24px 24px;">
        <div class="e-table-wrap">
            <table class="e-table">
                <thead>
                    <tr>
                        <th>action</th>
                        <th><?= ApiCodes::bi('方法', 'Method') ?></th>
                        <th><?= ApiCodes::bi('说明', 'Description') ?></th>
                        <th><?= ApiCodes::bi('必填参数', 'Required Params') ?></th>
                        <th><?= ApiCodes::bi('需管理令牌', 'Admin Token') ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($epRows as $row): ?>
                    <tr>
                        <td class="ep-action"><?= htmlspecialchars($row[0]) ?></td>
                        <td><?= htmlspecialchars($row[1]) ?></td>
                        <td><?= htmlspecialchars($row[2]) ?></td>
                        <td class="mono" style="font-size:12px;"><?= htmlspecialchars($row[3]) ?></td>
                        <td><?= $row[4] ? '<span class="e-tag e-tag-warning">' . ApiCodes::bi('是', 'Yes') . '</span>' : '<span class="e-tag">' . ApiCodes::bi('否', 'No') . '</span>' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="ep-note" style="margin-top:12px;">
            <?= t('管理类 action 需要在载荷里带 api_token，令牌在「通讯与安全」页面生成。') ?>
        </p>
        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
            <a href="?tab=api" class="e-btn e-btn-default" style="height:40px; padding:0 18px; text-decoration:none;"><?= t('通讯与安全') ?></a>
            <a href="?tab=codes" class="e-btn e-btn-default" style="height:40px; padding:0 18px; text-decoration:none;"><?= t('自定义响应码') ?></a>
        </div>
    </div>
</div>

<div class="e-card" style="margin-top:22px;">
    <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-code" style="color:var(--text-secondary); margin-right:6px;"></i><?= t('请求示例（解密后的载荷）') ?></div>
    <div class="e-card-body" style="padding: 0 24px 24px;">
        <pre class="ep-code" style="display:block; white-space:pre-wrap; margin:0;">{"action":"verify","card_code":"GY-TEST-0001","device_hash":"&lt;device_hash&gt;","vars_etag":7}</pre>
        <p class="ep-note" style="margin-top:10px;">
            <?= t('首次验证成功后会下发会话票据，后续请求把 handle 放进信封的 s 字段即可复用票据密钥。') ?>
        </p>
    </div>
</div>
