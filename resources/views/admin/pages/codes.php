<?php if (!defined('DB_INSTALLED_CHECK')) exit;

$codeDefaults = ApiCodes::defaults();
$codeMap      = ApiCodes::all($db);
$customCount  = 0;
foreach ($codeDefaults as $k => $d) {
    if ($codeMap[$k]['code'] !== $d['code'] || $codeMap[$k]['msg'] !== $d['msg']) $customCount++;
}
?>
<style>
.cd-row { display:grid; grid-template-columns: 1.2fr 70px 1.6fr; gap:14px; align-items:center; }
.cd-head { font-size:11px; letter-spacing:.6px; text-transform:uppercase; color:var(--text-tertiary); font-weight:700; padding: 0 4px 8px; }
.cd-item { padding: 10px 12px; border-radius:12px; background: var(--bg-layout); border:1px solid transparent; }
.cd-item:focus-within { border-color: rgba(59,130,246,.25); }
.cd-label { font-size:13px; font-weight:600; color:var(--text-primary); }
.cd-key { font-family:'JetBrains Mono',Consolas,monospace; font-size:11px; color:var(--text-tertiary); margin-top:3px; }
.cd-input { height:40px; font-size:13px; }
.cd-warn { font-size:12px; color:var(--text-tertiary); line-height:1.8; }
.cd-hero { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:22px; }
.cd-hero-card { flex:1 1 180px; background: var(--bg-layout); border:1px solid var(--border-color); border-radius:18px; padding:16px 18px; }
.cd-hero-card .k { font-size:11px; letter-spacing:.8px; text-transform:uppercase; color:var(--text-tertiary); font-weight:700; }
.cd-hero-card .v { font-size:20px; font-weight:700; color:var(--text-primary); margin-top:6px; }
@media (max-width:768px){
    .cd-row { grid-template-columns: 1fr; gap:8px; }
    .cd-head { display:none; }
}
</style>

<h2 class="page-title"><?= t('自定义响应码') ?></h2>
<p class="page-desc"><?= t('把接口返回的 code 与提示文案改成你自己的规则，客户端无需改代码') ?></p>

<div class="cd-hero">
    <div class="cd-hero-card"><div class="k">SCENARIOS</div><div class="v"><?= count($codeDefaults) ?></div></div>
    <div class="cd-hero-card"><div class="k">CUSTOMIZED</div><div class="v"><?= $customCount ?></div></div>
    <div class="cd-hero-card"><div class="k">RANGE</div><div class="v">100 - 9999</div></div>
</div>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
    <input type="hidden" name="save_api_codes" value="1">

    <div class="e-card">
        <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-sliders" style="color:var(--color-primary); margin-right:6px;"></i><?= t('响应码映射') ?></div>
        <div class="e-card-body" style="padding: 16px 24px 24px;">
            <div class="cd-row cd-head">
                <div><?= ApiCodes::bi('场景', 'Scenario') ?></div>
                <div><?= ApiCodes::bi('返回码', 'Code') ?></div>
                <div><?= ApiCodes::bi('提示文案', 'Message') ?></div>
            </div>

            <?php foreach ($codeDefaults as $key => $def): $cur = $codeMap[$key]; ?>
            <div class="cd-row" style="margin-bottom:10px;">
                <div class="cd-item">
                    <div class="cd-label"><?= htmlspecialchars(ApiCodes::bi($def['label'], $def['label_en'] ?? $def['label'])) ?></div>
                    <div class="cd-key"><?= htmlspecialchars($key) ?></div>
                </div>
                <div class="cd-item">
                    <input type="number" class="e-input cd-input" name="codes[<?= htmlspecialchars($key) ?>][code]"
                           min="100" max="9999" value="<?= intval($cur['code']) ?>">
                </div>
                <div class="cd-item">
                    <input type="text" class="e-input cd-input" name="codes[<?= htmlspecialchars($key) ?>][msg]"
                           maxlength="120" value="<?= htmlspecialchars($cur['msg']) ?>">
                </div>
            </div>
            <?php endforeach; ?>

            <p class="cd-warn" style="margin-top:16px;">
                <?= t('返回码建议保持 HTTP 语义（200 成功 / 4xx 业务失败 / 5xx 服务异常）；文案支持中文，最长 120 字。') ?>
                <br>
                <?= t('带「前缀匹配」的场景（如云端封禁）会把原始详情替换为这里的文案。') ?>
            </p>

            <div style="display:flex; gap:12px; margin-top:22px; flex-wrap:wrap;">
                <button type="submit" class="e-btn e-btn-primary" style="height:44px; padding:0 26px;">
                    <i class="ph ph-floppy-disk"></i> <?= t('保存响应码') ?>
                </button>
                <button type="button" class="e-btn e-btn-default" style="height:44px; padding:0 22px;"
                        onclick="if(confirm('<?= t('恢复为默认响应码？') ?>')){document.getElementById('resetCodesForm').submit();}">
                    <i class="ph ph-arrow-counter-clockwise"></i> <?= t('恢复默认') ?>
                </button>
            </div>
        </div>
    </div>
</form>

<form method="POST" id="resetCodesForm" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
    <input type="hidden" name="reset_api_codes" value="1">
</form>

<div class="e-card" style="margin-top:22px;">
    <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-info" style="color:var(--text-secondary); margin-right:6px;"></i><?= t('使用说明') ?></div>
    <div class="e-card-body" style="padding: 0 24px 24px;">
        <p class="cd-warn">
            <?= t('接口内部按「场景」返回，这里只改映射值，不改业务判断逻辑。') ?><br>
            <?= t('例如把「卡密过期」的返回码改成 4010、文案改成 “授权已到期，请续费”，客户端收到的就是这一组。') ?><br>
            <?= t('修改后立即生效，已连接的客户端下一次请求即可看到新值。') ?>
        </p>
        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:6px;">
            <a href="?tab=endpoints" class="e-btn e-btn-default" style="height:40px; padding:0 18px; text-decoration:none;"><?= t('接口列表') ?></a>
            <a href="?tab=api" class="e-btn e-btn-default" style="height:40px; padding:0 18px; text-decoration:none;"><?= t('通讯与安全') ?></a>
        </div>
    </div>
</div>
