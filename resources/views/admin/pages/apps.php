<?php $appList = $db->getApps(); ?>
<style>
@media (max-width: 768px) {
    .app-cards-grid { grid-template-columns: 1fr !important; gap: 20px !important; }
    .modal-body form .flex { flex-direction: column !important; gap: 16px !important; }
    .modal-body form .flex .e-form-item { width: 100% !important; margin-bottom: 0 !important; }
    .modal-body .flex.justify-end { flex-direction: row !important; margin-top: 16px !important; }
}
</style>

<h2 class="page-title"><?= htmlspecialchars($currentTitle) ?></h2>
<p class="page-desc">多项目与软件隔离授权管理</p>

<div class="mb-4">
    <div class="e-segmented" id="app_tabs">
        <div class="e-segmented-item active" data-view="apps" onclick="switchAppView('apps', this)">应用列表</div>
        <div class="e-segmented-item" data-view="vars" onclick="switchAppView('vars', this)">云端变量</div>
    </div>
</div>

<div id="view_apps">
    <div class="e-card">
        <div class="e-table-wrap">
            <table class="e-table">
                <thead><tr><th>应用名称</th><th>版本/备注</th><th>App Key / Secret (点击复制)</th><th>库存统计</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                    <?php foreach($appList as $app): $apPolicy = [
                        'bind_device'        => intval($app['bind_device'] ?? 1),
                        'bind_ip_mode'       => $app['bind_ip_mode'] ?? 'off',
                        'allow_unbind'       => intval($app['allow_unbind'] ?? 1),
                        'unbind_penalty'     => floatval($app['unbind_penalty'] ?? 12),
                        'unbind_verify'      => intval($app['unbind_verify'] ?? 0),
                        'unbind_limit'       => intval($app['unbind_limit'] ?? 0),
                        'multi_device'       => intval($app['multi_device'] ?? 0),
                        'multi_device_max'   => intval($app['multi_device_max'] ?? 1),
                        'multi_rule'         => $app['multi_rule'] ?? 'block',
                        'heartbeat_interval' => intval($app['heartbeat_interval'] ?? 300),
                        'heartbeat_max_fail' => intval($app['heartbeat_max_fail'] ?? 3),
                        'heartbeat_grace'    => intval($app['heartbeat_grace'] ?? 60),
                    ]; ?>
                    <tr>
                        <td style="font-weight: 500; color:var(--text-primary);"><?= htmlspecialchars($app['app_name']) ?></td>
                        <td><span class="e-tag"><?= htmlspecialchars($app['app_version']?:'1.0') ?></span> <span style="font-size:12px;color:var(--text-tertiary); margin-left:6px;"><?= htmlspecialchars($app['notes']) ?></span></td>
                        
                        <td style="min-width: 150px;">
                            <div class="mono e-tag e-tag-blue" onclick="copy('<?= $app['app_key'] ?>')" style="cursor:pointer; margin-bottom:4px; display:inline-block;" title="App Key (应用身份标识，明文暴露无危险)"><i class="ph ph-copy"></i> Key: <?= substr($app['app_key'],0,6) ?>...</div><br>
                            <div class="mono e-tag e-tag-purple" onclick="copy('<?= $app['api_secret'] ?>')" style="cursor:pointer; display:inline-block;" title="API Secret (通讯加密盐，切勿泄露)"><i class="ph ph-copy"></i> Sec: <?= substr($app['api_secret'],0,6) ?>...</div>
                        </td>

                        <td><span class="e-tag e-tag-warning"><?= number_format($app['card_count']) ?> <?= t('张') ?></span></td>
                        <td><?= $app['status']==1 ? '<span class="e-tag e-tag-green">正常</span>' : '<span class="e-tag e-tag-red">禁用</span>' ?></td>
                        <td>
                            <div class="flex gap-2">
                                <button class="e-btn e-btn-link" onclick="openPolicyModal({id:<?= intval($app['id']) ?>,name:<?= htmlspecialchars(json_encode($app['app_name']), ENT_QUOTES) ?>,bind_device:<?= intval($apPolicy['bind_device']) ?>,bind_ip_mode:'<?= $apPolicy['bind_ip_mode'] ?>',allow_unbind:<?= intval($apPolicy['allow_unbind']) ?>,unbind_penalty:<?= floatval($apPolicy['unbind_penalty']) ?>,unbind_verify:<?= intval($apPolicy['unbind_verify']) ?>,unbind_limit:<?= intval($apPolicy['unbind_limit']) ?>,multi_device:<?= intval($apPolicy['multi_device']) ?>,multi_device_max:<?= intval($apPolicy['multi_device_max']) ?>,multi_rule:'<?= $apPolicy['multi_rule'] ?>',heartbeat_interval:<?= intval($apPolicy['heartbeat_interval']) ?>,heartbeat_max_fail:<?= intval($apPolicy['heartbeat_max_fail']) ?>,heartbeat_grace:<?= intval($apPolicy['heartbeat_grace']) ?>})"><?= ApiCodes::bi('策略', 'Policy') ?></button>
                                <button class="e-btn e-btn-link" onclick="openAppModal(<?= $app['id'] ?>,'<?= addslashes($app['app_name']) ?>','<?= addslashes($app['app_version']) ?>','<?= addslashes($app['notes']) ?>','<?= addslashes($app['update_url'] ?? '') ?>',<?= $app['force_update'] ?? 0 ?>)">编辑</button>
                                <button class="e-btn e-btn-link" onclick="singleActionForm('toggle_app',<?= $app['id'] ?>,'app_id')"><?= $app['status']==1?'禁用':'启用' ?></button>
                                <button class="e-btn e-btn-link" style="color:var(--color-warning);" onclick="if(confirm('警告：重置后客户端必须同步更换新的 Secret 才能通讯解密！确定重置？')) singleActionForm('reset_secret',<?= $app['id'] ?>,'app_id')">换盐</button>
                                <button class="e-btn e-btn-link" style="color:var(--color-error);" onclick="<?= $app['card_count'] > 0 ? "alert('需先清空卡密')" : "singleActionForm('delete_app',{$app['id']},'app_id')" ?>">删除</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; if(empty($appList)): ?><tr><td colspan="6" style="text-align:center;">暂无应用</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="grid grid-cols-2 gap-4 mt-4 app-cards-grid">
        <div class="e-card">
            <div class="e-card-header">创建新应用</div>
            <div class="e-card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>"><input type="hidden" name="create_app" value="1">
                    <div class="e-form-item"><label class="e-label">应用名称</label><input type="text" name="app_name" class="e-input" required placeholder="例如：Android 客户端"></div>
                    <div class="e-form-item"><label class="e-label">版本号</label><input type="text" name="app_version" class="e-input" placeholder="例如：v1.0.0"></div>
                    <div class="e-form-item"><label class="e-label">备注信息</label><input type="text" name="app_notes" class="e-input"></div>
                    <button type="submit" class="e-btn e-btn-primary w-full" style="height: 48px;">立即创建</button>
                </form>
            </div>
        </div>
        <div class="e-card">
            <div class="e-card-header">接口与安全提示</div>
            <div class="e-card-body">
                <?php $apiUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on'?"https":"http")."://".$_SERVER['HTTP_HOST'].rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])),'/')."/Verifyfile/api.php"; ?>
                <p style="color:var(--text-secondary); margin-bottom:10px;">客户端 API 接口通讯地址：</p>
                <div class="e-input mono" style="background:var(--bg-layout); cursor:pointer;" onclick="copy('<?= $apiUrl ?>')"><?= $apiUrl ?></div>
                <p style="font-size:13px; color:var(--text-tertiary); margin-top:16px; line-height:1.6;">
                    <strong>安全建议：</strong>请求时使用 <span class="mono">App Key</span> 作为身份标识；<br>并将后台对应分配的 <span class="mono" style="color:var(--color-primary);">API Secret</span> 写死在客户端源码深处，用于请求签名与响应解密（具体算法见「通讯与安全」）。
                </p>
            </div>
        </div>
    </div>
</div>

<div id="view_vars" style="display:none;">
    <div class="e-card">
        <div class="e-table-wrap">
            <table class="e-table">
                <thead><tr><th>所属应用</th><th>变量 Key</th><th>变量 Value</th><th>权限</th><th>操作</th></tr></thead>
                <tbody>
                    <?php $has=false; foreach($appList as $app): $vars=$db->getAppVariables($app['id']); foreach($vars as $v): $has=true; ?>
                    <tr>
                        <td><span class="e-tag e-tag-blue"><?= htmlspecialchars($app['app_name']) ?></span></td>
                        <td class="mono font-medium"><?= htmlspecialchars($v['key_name']) ?></td>
                        <td style="max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:var(--text-primary);"><?= htmlspecialchars($v['value']) ?></td>
                        <td><?= $v['is_public'] ? '<span class="e-tag e-tag-green">公开</span>' : '<span class="e-tag">私有</span>' ?></td>
                        <td>
                            <button class="e-btn e-btn-link" onclick="openVarModal(<?= $v['id'] ?>,'<?= addslashes($v['key_name']) ?>','<?= str_replace(["\r\n","\r","\n"], '\n', addslashes($v['value'])) ?>',<?= $v['is_public'] ?>)">编辑</button>
                            <button class="e-btn e-btn-link" style="color:var(--color-error);" onclick="singleActionForm('del_var',<?= $v['id'] ?>,'var_id')">删除</button>
                        </td>
                    </tr>
                    <?php endforeach; endforeach; if(!$has): ?><tr><td colspan="5" style="text-align:center;">暂无变量</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="e-card mt-4" style="max-width: 600px;">
        <div class="e-card-header">添加变量</div>
        <div class="e-card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>"><input type="hidden" name="add_var" value="1">
                <div class="flex gap-4">
                    <div class="e-form-item" style="flex:1;"><label class="e-label">所属应用</label><select name="var_app_id" class="e-select" required><option value="">-- 请选择 --</option><?php foreach($appList as $app): ?><option value="<?= $app['id'] ?>"><?= htmlspecialchars($app['app_name']) ?></option><?php endforeach; ?></select></div>
                    <div class="e-form-item" style="flex:1;"><label class="e-label">键名 (Key)</label><input type="text" name="var_key" class="e-input mono" required></div>
                </div>
                <div class="e-form-item"><label class="e-label">变量值</label><textarea name="var_value" class="e-textarea"></textarea></div>
                <label class="flex items-center gap-2 mb-4 cursor-pointer">
                    <input type="checkbox" name="var_public" value="1" style="accent-color: var(--color-primary); width: 18px; height: 18px;"> <span style="font-size:15px; color:var(--text-secondary);">设为公开变量 (客户端可见)</span>
                </label>
                <button type="submit" class="e-btn e-btn-primary" style="height: 48px; width: 100%;">保存变量</button>
            </form>
        </div>
    </div>
</div>

<div id="appModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">应用设置</div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>"><input type="hidden" name="edit_app" value="1"><input type="hidden" id="e_app_id" name="app_id">
                <div class="e-form-item"><label class="e-label">应用名称</label><input type="text" id="e_app_name" name="app_name" class="e-input" required></div>
                <div class="flex gap-4">
                    <div class="e-form-item"><label class="e-label">版本号</label><input type="text" id="e_app_ver" name="app_version" class="e-input"></div>
                    <div class="e-form-item" style="flex:1;"><label class="e-label">更新链接</label><input type="text" id="e_app_url" name="update_url" class="e-input"></div>
                </div>
                <div class="e-form-item"><label class="e-label">更新日志</label><textarea id="e_app_note" name="app_notes" class="e-textarea"></textarea></div>
                <label class="flex items-center gap-2 mb-4"><input type="checkbox" id="e_app_force" name="force_update" value="1" style="accent-color: var(--color-primary); width: 18px; height: 18px;"> <span style="font-size: 15px;">强制更新拦截</span></label>
                <div class="flex justify-end gap-2"><button type="button" class="e-btn e-btn-default" onclick="document.getElementById('appModal').style.display='none'">取消</button><button type="submit" class="e-btn e-btn-primary">确定</button></div>
            </form>
        </div>
    </div>
</div>

<div id="varModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">编辑变量</div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>"><input type="hidden" name="edit_var" value="1"><input type="hidden" id="e_var_id" name="var_id">
                <div class="e-form-item"><label class="e-label">键名 (Key)</label><input type="text" id="e_var_key" name="var_key" class="e-input mono" required></div>
                <div class="e-form-item"><label class="e-label">变量值</label><textarea id="e_var_val" name="var_value" class="e-textarea"></textarea></div>
                <label class="flex items-center gap-2 mb-4"><input type="checkbox" id="e_var_pub" name="var_public" value="1" style="accent-color: var(--color-primary); width: 18px; height: 18px;"> <span style="font-size: 15px;">公开变量</span></label>
                <div class="flex justify-end gap-2"><button type="button" class="e-btn e-btn-default" onclick="document.getElementById('varModal').style.display='none'">取消</button><button type="submit" class="e-btn e-btn-primary">确定</button></div>
            </form>
        </div>
    </div>
</div>

<style>
.pm-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px 18px; }
.pm-field { display:flex; flex-direction:column; gap:6px; }
.pm-label { font-size:12px; font-weight:600; color:var(--text-secondary); }
.pm-hint { font-size:11px; color:var(--text-tertiary); line-height:1.5; }
.pm-radios { display:flex; gap:12px; flex-wrap:wrap; align-items:center; min-height:34px; }
.pm-radio { display:inline-flex; align-items:center; gap:5px; font-size:13px; color:var(--text-secondary); cursor:pointer; }
.pm-radio input { accent-color: var(--color-primary); }
.pm-num { width:100%; height:38px; }
.pm-section { margin: 18px 0 6px; font-size:12px; font-weight:700; color:var(--text-tertiary); letter-spacing:.5px; }
@media (max-width: 640px){ .pm-grid { grid-template-columns:1fr; } }
</style>

<div id="policyModal" class="modal-overlay" style="display:none;">
    <div class="modal-content" style="max-width:640px;">
        <div class="modal-header"><?= t('应用策略') ?> · <span id="p_app_name" style="font-weight:500; font-size:13px; color:var(--text-tertiary);"></span></div>
        <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="save_app_policy" value="1">
                <input type="hidden" id="p_app_id" name="app_id">

                <div class="pm-section"><?= t('设备与网络') ?></div>
                <div class="pm-grid">
                    <div class="pm-field">
                        <span class="pm-label"><?= t('是否绑定机器码') ?></span>
                        <div class="pm-radios">
                            <label class="pm-radio"><input type="radio" name="bind_device" value="1"> <?= ApiCodes::bi('开', 'On') ?></label>
                            <label class="pm-radio"><input type="radio" name="bind_device" value="0"> <?= ApiCodes::bi('关', 'Off') ?></label>
                        </div>
                    </div>
                    <div class="pm-field">
                        <span class="pm-label"><?= t('是否绑定 IP') ?></span>
                        <div class="pm-radios">
                            <label class="pm-radio"><input type="radio" name="bind_ip_mode" value="off"> <?= ApiCodes::bi('关', 'Off') ?></label>
                            <label class="pm-radio"><input type="radio" name="bind_ip_mode" value="province"> <?= t('绑定省') ?></label>
                            <label class="pm-radio"><input type="radio" name="bind_ip_mode" value="city"> <?= t('绑定市') ?></label>
                            <label class="pm-radio"><input type="radio" name="bind_ip_mode" value="exact"> <?= t('IP 完全匹配') ?></label>
                        </div>
                    </div>
                </div>

                <div class="pm-section"><?= t('解绑规则') ?></div>
                <div class="pm-grid">
                    <div class="pm-field">
                        <span class="pm-label"><?= t('是否开启解绑') ?></span>
                        <div class="pm-radios">
                            <label class="pm-radio"><input type="radio" name="allow_unbind" value="1"> <?= t('允许解绑') ?></label>
                            <label class="pm-radio"><input type="radio" name="allow_unbind" value="0"> <?= t('禁止解绑') ?></label>
                        </div>
                    </div>
                    <div class="pm-field">
                        <span class="pm-label"><?= t('解绑设备验证') ?></span>
                        <div class="pm-radios">
                            <label class="pm-radio"><input type="radio" name="unbind_verify" value="1"> <?= ApiCodes::bi('开', 'On') ?></label>
                            <label class="pm-radio"><input type="radio" name="unbind_verify" value="0"> <?= ApiCodes::bi('关', 'Off') ?></label>
                        </div>
                    </div>
                    <div class="pm-field">
                        <span class="pm-label"><?= t('解绑扣时') ?></span>
                        <input type="number" class="e-input pm-num" name="unbind_penalty" min="0" max="8760" step="0.5">
                        <span class="pm-hint"><?= t('每成功解绑一次扣除的有效期，0 表示不扣。') ?></span>
                    </div>
                    <div class="pm-field">
                        <span class="pm-label"><?= t('解绑次数限制') ?></span>
                        <input type="number" class="e-input pm-num" name="unbind_limit" min="0" max="9999">
                        <span class="pm-hint"><?= t('0 表示不限次数，超过后接口返回「解绑次数已用完」。') ?></span>
                    </div>
                </div>

                <div class="pm-section"><?= t('多开设置') ?></div>
                <div class="pm-grid">
                    <div class="pm-field">
                        <span class="pm-label"><?= t('设备多开') ?></span>
                        <div class="pm-radios">
                            <label class="pm-radio"><input type="radio" name="multi_device" value="1"> <?= t('允许多开') ?></label>
                            <label class="pm-radio"><input type="radio" name="multi_device" value="0"> <?= t('不允许多开') ?></label>
                        </div>
                    </div>
                    <div class="pm-field">
                        <span class="pm-label"><?= t('设备多开数量') ?></span>
                        <input type="number" class="e-input pm-num" name="multi_device_max" min="1" max="99">
                    </div>
                    <div class="pm-field" style="grid-column:1/-1;">
                        <span class="pm-label"><?= t('多开下线规则') ?></span>
                        <div class="pm-radios">
                            <label class="pm-radio"><input type="radio" name="multi_rule" value="block"> <?= t('拦截当前登录') ?></label>
                            <label class="pm-radio"><input type="radio" name="multi_rule" value="kick"> <?= t('挤掉之前的用户') ?></label>
                        </div>
                    </div>
                </div>

                <div class="pm-section"><?= t('心跳策略') ?></div>
                <div class="pm-grid">
                    <div class="pm-field">
                        <span class="pm-label"><?= t('心跳时间间隔') ?></span>
                        <input type="number" class="e-input pm-num" name="heartbeat_interval" min="30" max="86400">
                        <span class="pm-hint"><?= t('通过验证响应下发给客户端，由客户端按此间隔发送心跳。') ?></span>
                    </div>
                    <div class="pm-field">
                        <span class="pm-label"><?= t('最多允许心跳失败次数') ?></span>
                        <input type="number" class="e-input pm-num" name="heartbeat_max_fail" min="0" max="99">
                    </div>
                    <div class="pm-field">
                        <span class="pm-label"><?= t('心跳延时恢复') ?></span>
                        <input type="number" class="e-input pm-num" name="heartbeat_grace" min="0" max="3600">
                        <span class="pm-hint"><?= t('超过间隔后，在该秒数内补发心跳仍视为有效。') ?></span>
                    </div>
                </div>

                <div class="flex justify-end gap-2" style="margin-top:20px;">
                    <button type="button" class="e-btn e-btn-default" onclick="document.getElementById('policyModal').style.display='none'"><?= t('取消') ?></button>
                    <button type="submit" class="e-btn e-btn-primary"><?= t('保存策略') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.openPolicyModal = function (p) {
    var modal = document.getElementById('policyModal');
    if (!modal) return;
    document.getElementById('p_app_id').value = p.id;
    document.getElementById('p_app_name').textContent = p.name || '';
    var setRadio = function (name, val) {
        var nodes = modal.querySelectorAll('input[name="' + name + '"]');
        for (var i = 0; i < nodes.length; i++) {
            nodes[i].checked = (nodes[i].value === String(val));
        }
    };
    var setNum = function (name, val) {
        var el = modal.querySelector('input[name="' + name + '"]');
        if (el) el.value = val;
    };
    setRadio('bind_device', p.bind_device);
    setRadio('bind_ip_mode', p.bind_ip_mode);
    setRadio('allow_unbind', p.allow_unbind);
    setRadio('unbind_verify', p.unbind_verify);
    setRadio('multi_device', p.multi_device);
    setRadio('multi_rule', p.multi_rule);
    setNum('unbind_penalty', p.unbind_penalty);
    setNum('unbind_limit', p.unbind_limit);
    setNum('multi_device_max', p.multi_device_max);
    setNum('heartbeat_interval', p.heartbeat_interval);
    setNum('heartbeat_max_fail', p.heartbeat_max_fail);
    setNum('heartbeat_grace', p.heartbeat_grace);
    modal.style.display = 'flex';
};
</script>
