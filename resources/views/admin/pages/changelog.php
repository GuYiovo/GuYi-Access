<?php if (!defined('DB_INSTALLED_CHECK')) exit;
// 安装器生成的 config 不保证有 BASE_PATH，这里自算兜底
$chlogRoot = dirname(__DIR__, 4);
if (defined('BASE_PATH') && is_dir(BASE_PATH)) $chlogRoot = BASE_PATH;
require_once $chlogRoot . '/app/Admin/Changelog.php';

$chlog = Changelog::load(isset($_GET['refresh']));
$items = $chlog['ok'] ? $chlog['items'] : [];
$syncedAt = intval($chlog['fetched_at'] ?? 0);
$syncedText = $syncedAt ? date('m-d H:i', $syncedAt) : '—';
?>
<style>
.cl-hero { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:22px; }
.cl-hero-card { flex:1 1 180px; background: var(--bg-layout); border:1px solid var(--border-color); border-radius:18px; padding:16px 18px; }
.cl-hero-card .k { font-size:11px; letter-spacing:.8px; text-transform:uppercase; color:var(--text-tertiary); font-weight:700; }
.cl-hero-card .v { font-size:17px; font-weight:700; color:var(--text-primary); margin-top:6px; }
.cl-item { border:1px solid var(--border-color); border-radius:16px; background: var(--bg-container, #fff); margin-bottom:12px; overflow:hidden; }
.cl-item summary { list-style:none; cursor:pointer; padding:16px 18px; display:flex; align-items:center; gap:12px; }
.cl-item summary::-webkit-details-marker { display:none; }
.cl-item summary:hover { background: var(--color-primary-bg); }
.cl-date { font-family:'JetBrains Mono',Consolas,monospace; font-size:13px; font-weight:700; color:var(--color-primary); flex-shrink:0; }
.cl-title { font-size:14px; font-weight:600; color:var(--text-primary); }
.cl-sum { font-size:12px; color:var(--text-tertiary); margin-top:2px; }
.cl-body { padding: 4px 22px 22px; border-top:1px solid var(--border-color); }
.cl-body h1, .cl-body h2, .cl-body h3, .cl-body h4 { font-size:15px; margin:18px 0 8px; color:var(--text-primary); }
.cl-body h1 { font-size:17px; }
.cl-body p, .cl-body li { font-size:13px; line-height:1.8; color:var(--text-secondary); }
.cl-body ul, .cl-body ol { padding-left:22px; }
.cl-body pre { background:#0f172a; color:#cbd5e1; border-radius:12px; padding:12px 14px; overflow-x:auto; font-size:12px; }
.cl-body code { font-family:'JetBrains Mono',Consolas,monospace; font-size:12px; }
.cl-body blockquote { margin:10px 0; padding:8px 14px; border-left:3px solid var(--border-color-input); color:var(--text-tertiary); font-size:13px; }
.cl-body hr { border:none; border-top:1px solid var(--border-color); margin:18px 0; }
.cl-body a { color: var(--color-primary); text-decoration:none; }
@media (max-width:768px){ .cl-hero-card{flex:1 1 100%;} .cl-item summary{flex-wrap:wrap;gap:6px;} }
</style>

<h2 class="page-title"><?= t('更新日志') ?></h2>
<p class="page-desc"><?= t('直接读取官网更新记录，不在后台重复维护；点开即可查看完整内容') ?></p>

<div class="cl-hero">
    <div class="cl-hero-card">
        <div class="k">LATEST</div>
        <div class="v"><?= $items ? htmlspecialchars($items[0]['date']) : '—' ?></div>
    </div>
    <div class="cl-hero-card">
        <div class="k">RECORDS</div>
        <div class="v"><?= count($items) ?></div>
    </div>
    <div class="cl-hero-card">
        <div class="k">SYNCED</div>
        <div class="v" style="font-size:13px;"><?= htmlspecialchars($syncedText) ?></div>
    </div>
</div>

<?php if (!$chlog['ok']): ?>
    <div class="e-card"><div class="e-card-body" style="padding:24px; color:var(--color-error);">
        <?= t('读取官网更新日志失败：') ?><?= htmlspecialchars($chlog['error'] ?? '') ?>
    </div></div>
<?php else: ?>
    <?php if (!empty($chlog['stale'])): ?>
        <div class="e-card" style="margin-bottom:14px;"><div class="e-card-body" style="padding:12px 18px; font-size:12px; color:var(--color-warning);">
            <?= t('官网暂时无法访问，当前显示的是缓存记录。') ?>
        </div></div>
    <?php endif; ?>

    <?php foreach ($items as $i => $item): ?>
    <details class="cl-item" <?= $i === 0 ? 'open' : '' ?>>
        <summary>
            <span class="cl-date"><?= htmlspecialchars($item['date']) ?></span>
            <span style="flex:1; min-width:0;">
                <span class="cl-title"><?= htmlspecialchars($item['title']) ?></span>
                <?php if (!empty($item['summary'])): ?>
                    <div class="cl-sum"><?= htmlspecialchars($item['summary']) ?></div>
                <?php endif; ?>
            </span>
            <i class="ph ph-caret-down" style="color:var(--text-tertiary);"></i>
        </summary>
        <div class="cl-body"><?= $item['html'] ?></div>
    </details>
    <?php endforeach; ?>

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:18px;">
        <a href="?tab=changelog&refresh=1" class="e-btn e-btn-default" style="height:40px; padding:0 18px; text-decoration:none;">
            <i class="ph ph-arrows-clockwise"></i> <?= t('刷新记录') ?>
        </a>
        <a href="https://guyi-access-wed.pages.dev/changelog.html" target="_blank" rel="noopener" class="e-btn e-btn-default" style="height:40px; padding:0 18px; text-decoration:none;">
            <i class="ph ph-arrow-square-out"></i> <?= t('在官网查看') ?>
        </a>
    </div>
<?php endif; ?>
