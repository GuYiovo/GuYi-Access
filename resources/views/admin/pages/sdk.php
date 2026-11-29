<?php if (!defined('DB_INSTALLED_CHECK')) exit; ?>
<style>
.sdk-hero { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:22px; }
.sdk-card { flex:1 1 180px; background: var(--bg-layout); border:1px solid var(--border-color); border-radius:18px; padding:16px 18px; }
.sdk-card .k { font-size:11px; letter-spacing:.8px; text-transform:uppercase; color:var(--text-tertiary); font-weight:700; }
.sdk-card .v { font-size:17px; font-weight:700; color:var(--text-primary); margin-top:6px; }
.sdk-item { display:flex; gap:16px; align-items:flex-start; padding:18px; border:1px solid var(--border-color); border-radius:16px; background: var(--bg-container, #fff); }
.sdk-icon { width:46px; height:46px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:22px; flex-shrink:0; }
.sdk-name { font-size:15px; font-weight:700; color:var(--text-primary); display:flex; align-items:center; gap:8px; }
.sdk-desc { font-size:12px; color:var(--text-tertiary); line-height:1.8; margin-top:6px; }
.sdk-code { background:#0f172a; color:#cbd5e1; border-radius:12px; padding:14px 16px; font-family:'JetBrains Mono',Consolas,monospace; font-size:12px; line-height:1.7; overflow-x:auto; margin-top:12px; white-space:pre; }
.sdk-muted { opacity:.55; }
@media (max-width:768px){ .sdk-hero > .sdk-card{flex:1 1 100%;} .sdk-item{flex-direction:column;} }
</style>

<h2 class="page-title"><?= t('对接示例') ?></h2>
<p class="page-desc"><?= t('客户端接入模块与示例代码，装好即可对接本系统的签名信封协议') ?></p>

<div class="sdk-hero">
    <div class="sdk-card"><div class="k">MODULES</div><div class="v">1</div></div>
    <div class="sdk-card"><div class="k">VERSION</div><div class="v">v2026.11.29</div></div>
    <div class="sdk-card"><div class="k">PROTOCOL</div><div class="v" style="font-size:14px;"><?= t('签名信封') ?></div></div>
</div>

<div class="e-card">
    <div class="e-card-header" style="font-weight:600;"><i class="ph-fill ph-package" style="color:var(--color-primary); margin-right:6px;"></i><?= t('可用模块') ?></div>
    <div class="e-card-body" style="padding: 16px 24px 24px;">
        <div class="sdk-item">
            <div class="sdk-icon" style="background: rgba(255,69,0,.1); color:#FF4500;"><i class="ph-fill ph-windows-logo"></i></div>
            <div style="flex:1; min-width:0;">
                <div class="sdk-name">
                    <?= t('易语言模块') ?>
                    <span class="e-tag e-tag-green">v2026.11.29</span>
                    <span class="e-tag"><?= t('推荐') ?></span>
                </div>
                <div class="sdk-desc">
                    <?= t('仅依赖精易模块 v11.1.5+，内置 HKDF、AES-256-CBC、HMAC-SHA256、防重放与会话缓存，不需要任何第三方 DLL。') ?><br>
                    <?= t('下载后导入工程，先运行 GuYi自检() 核对向量，再调用业务函数。') ?>
                </div>
                <pre class="sdk-code" data-src="LuWxgOmDqOWPmOmHjyDnu5PmnpwsIEd1WWnpqozor4Hnu5PmnpwKCkd1WWnliJ3lp4vljJYgKCkKLuWmguaenOecnyAoR3VZaeWujOaVtOmqjOivgSAo4oCcaHR0cHM6Ly/kvaDnmoTln5/lkI0vVmVyaWZ5ZmlsZS9hcGkucGhw4oCdLCDigJxneV9YWFhYWFhYWFhYWFhYWFhYWFhYWOKAnSwg4oCc5L2g55qENjTkvY1BcHBTZWNyZXTigJ0sIOe8lui+keahhl/ljaHlr4Yu5YaF5a65LCDnu5PmnpwpKQogICAg5L+h5oGv5qGGICjigJzliLDmnJ/vvJrigJ0g77yLIOe7k+aenC7liLDmnJ/ml7bpl7QsIDAsIOKAnOaOiOadg+aIkOWKn+KAnSkKLuWQpuWImQogICAg5L+h5oGv5qGGICjnu5Pmnpwu5raI5oGvLCAwLCDigJzmjojmnYPlpLHotKXigJ0pCi7lpoLmnpznnJ/nu5PmnZ8="></pre>
<script>
(function(){
  var el = document.querySelector('.sdk-code[data-src]');
  if (!el) return;
  try {
    var bin = atob(el.getAttribute('data-src'));
    var bytes = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    el.textContent = new TextDecoder('utf-8').decode(bytes);
  } catch (e) {}
})();
</script>
                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
                    <a href="https://share.feijipan.com/s/lLf839CR" target="_blank" rel="noopener noreferrer" class="e-btn e-btn-primary" style="height:42px; padding:0 22px; text-decoration:none;">
                        <i class="ph ph-download-simple"></i> <?= t('下载模块') ?>
                    </a>
                    <a href="?tab=endpoints" class="e-btn e-btn-default" style="height:42px; padding:0 18px; text-decoration:none;">
                        <i class="ph ph-list-dashes"></i> <?= t('接口列表') ?>
                    </a>
                    <a href="?tab=changelog" class="e-btn e-btn-default" style="height:42px; padding:0 18px; text-decoration:none;">
                        <i class="ph ph-clock-counter-clockwise"></i> <?= t('更新日志') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="e-card" style="margin-top:22px;">
    <div class="e-card-header" style="font-weight:600;"><i class="ph ph-code" style="color:var(--text-secondary); margin-right:6px;"></i><?= t('其他语言') ?></div>
    <div class="e-card-body" style="padding: 16px 24px 24px;">
        <p style="font-size:13px; color:var(--text-secondary); line-height:1.8;">
            <?= t('Python / Node.js / PHP 的参考实现已写在官网开发文档里，其他语言按同一套步骤接入即可：') ?>
        </p>
        <ol style="font-size:13px; color:var(--text-secondary); line-height:1.9; padding-left:22px;">
            <li><?= t('用 App Secret 经 HKDF-SHA256 派生请求 / 响应各两把密钥') ?></li>
            <li><?= t('加密载荷并做 HMAC-SHA256 签名，组装信封') ?></li>
            <li><?= t('收到响应先比对 nonce、验签，再解密取 code') ?></li>
        </ol>
        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:8px;">
            <a href="https://guyi-access-wed.pages.dev/docs.html" target="_blank" rel="noopener noreferrer" class="e-btn e-btn-default" style="height:40px; padding:0 18px; text-decoration:none;">
                <i class="ph ph-book-open"></i> <?= t('官网开发文档') ?>
            </a>
            <a href="?tab=api" class="e-btn e-btn-default" style="height:40px; padding:0 18px; text-decoration:none;">
                <i class="ph ph-shield-checkered"></i> <?= t('通讯与安全') ?>
            </a>
        </div>
    </div>
</div>
