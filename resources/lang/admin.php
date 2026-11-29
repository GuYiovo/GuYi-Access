<?php
// admin/includes/lang.php
$sys_lang = $_COOKIE['sys_lang'] ?? 'zh';

// 全局海量翻译词库 (覆盖整个后台所有的边角文字)
$i18n_dict = [
    // 菜单与大标题
    '系统概览' => 'SYSTEM OVERVIEW', '核心业务' => 'CORE BUSINESS', '卡密管理' => 'CARD MANAGEMENT', '防御与监控' => 'SECURITY & MONITOR', '系统设置' => 'SYSTEM SETTINGS',
    '数据总览' => 'Dashboard', '应用管理' => 'App Management', '卡密库存' => 'Card Inventory', '批量制卡' => 'Batch Create', '防御与拉黑' => 'Defense & Blacklist', '访问日志' => 'Access Logs', '全局配置' => 'Global Config', '关于作者' => 'About Author', '安全退出' => 'Logout', '控制台' => 'Console', '检查更新' => 'Check Update', '检测中...' => 'Checking...',
    
    // 移动端底部导航与面板短词
    '概览' => 'Dash', '制卡' => 'Create', '设置' => 'Settings', '库存' => 'Stock', '更多' => 'More', '防御拉黑' => 'Blacklist', '全局设置' => 'Global Settings', '点击复制' => 'Click to Copy',

    // 页面头部描述
    '多项目与软件隔离授权管理' => 'Multi-project isolated authorization management',
    '系统基础环境参数与安全设置' => 'System environment and security settings',
    '恶意请求与违规设备管理' => 'Malicious Request & Block Management',
    '批量生成授权卡密' => 'Batch Generate Cards',
    '客户端验证请求流日志审计' => 'Client Request Logs Audit',
    
    // 卡密列表页
    '搜索卡密/设备/备注' => 'Search code / device / notes',
    '全部应用' => 'All Apps',
    '查询' => 'Search',
    '全部' => 'All', '未激活' => 'Inactive', '使用中' => 'In Use', '已封禁' => 'Banned', '待绑定' => 'Pending', '已过期' => 'Expired', '闲置' => 'Idle',
    '批量解绑' => 'Batch Unbind', '加时' => 'Add Time', '扣时' => 'Sub Time', '全局补偿' => 'Global Compensate', '导出 TXT' => 'Export TXT', '清理过期' => 'Clean Expired', '批量删除' => 'Batch Delete',
    '卡密' => 'Card Code', '应用' => 'App', '状态' => 'Status', '激活时间' => 'Activated Time', '到期时间' => 'Expire Time', '设备' => 'Device', '备注' => 'Notes', '操作' => 'Actions',
    '解绑' => 'Unbind', '解封' => 'Unban', '封禁' => 'Ban', '删除' => 'Delete', '编辑' => 'Edit', '正常' => 'Normal', '禁用' => 'Disabled', '启用' => 'Enable', '换盐' => 'Reset Secret',
    '暂无数据' => 'No Data Found', '条/页' => ' rows/page', '20 条/页' => '20 rows/page', '50 条/页' => '50 rows/page', '100 条/页' => '100 rows/page',
    '确定清理过期卡？' => 'Confirm to clean expired cards?',

    // 应用管理页
    '应用列表' => 'App List', '云端变量' => 'Cloud Variables', '应用名称' => 'App Name', '版本/备注' => 'Version / Notes', '库存统计' => 'Inventory',
    '警告：重置后客户端必须同步更换新的 Secret 才能通讯解密！确定重置？' => 'WARNING: Clients must update Secret to communicate! Confirm reset?',
    '需先清空卡密' => 'Must empty cards first', '暂无应用' => 'No Apps', '创建新应用' => 'Create New App', '例如：Android 客户端' => 'e.g. Android Client', '版本号' => 'Version', '例如：v1.0.0' => 'e.g. v1.0.0', '备注信息' => 'Notes Info', '立即创建' => 'Create Now',
    '接口与安全提示' => 'API & Security Tips', '客户端 API 接口通讯地址：' => 'Client API Address:', '安全建议：' => 'Security Advice:', '请求时使用' => 'Use', '作为身份标识；' => 'as identity;', '并将后台对应分配的' => 'and embed the allocated', '写死在客户端源码深处，专门用于接收响应数据的 AES 解密。' => 'deep into client source code for AES decryption of response data.',
    '所属应用' => 'Belongs to App', '变量 Key' => 'Variable Key', '变量 Value' => 'Variable Value', '权限' => 'Permission', '公开' => 'Public', '私有' => 'Private', '暂无变量' => 'No Variables', '添加变量' => 'Add Variable', '-- 请选择 --' => '-- Select --', '键名 (Key)' => 'Key Name', '变量值' => 'Variable Value', '设为公开变量 (客户端可见)' => 'Set as Public (Visible to Client)', '保存变量' => 'Save Variable', '应用设置' => 'App Settings', '更新链接' => 'Update URL', '更新日志' => 'Update Log', '强制更新拦截' => 'Force Update Block', '确定' => 'Confirm', '取消' => 'Cancel', '编辑变量' => 'Edit Variable',

    // 批量制卡页
    '目标应用' => 'Target App', '请选择应用...' => 'Select App...', '生成数量' => 'Amount', '卡密时长类型' => 'Card Duration Type', '自定义任意小时' => 'Custom Hours', '输入自定义时长 (小时)' => 'Input Custom Duration (Hours)', '展开高级选项 (前缀、备注等)' => 'Advanced Options (Prefix, Notes...)', '收起高级选项 (前缀、备注等)' => 'Hide Advanced Options', '卡密前缀 (可选)' => 'Prefix (Optional)', '如 VIP-' => 'e.g. VIP-', '例如：代理A批次' => 'e.g. Agent A Batch', '立即生成' => 'Generate Now', '生成并下载 TXT' => 'Generate & Download TXT', '制卡成功 - 直接输出' => 'Generation Successful', '一键复制全部卡密' => 'Copy All Cards', '天卡' => 'Day Card', '周卡' => 'Week Card', '月卡' => 'Month Card', '季卡' => 'Season Card', '年卡' => 'Year Card', '永久卡' => 'Lifetime Card', '小时' => 'Hours', '天' => 'Days',

    // 防御与日志
    '新增黑名单' => 'Add Blacklist', '类型' => 'Type', '设备特征码' => 'Device Hash', 'IP 地址' => 'IP Address', '拦截目标 (需准确无空格)' => 'Target (Exact, no spaces)', '拦截原因备注' => 'Block Reason', '强制拉黑' => 'Force Block', '拦截目标特征 (Value)' => 'Blocked Target (Value)', '添加时间' => 'Added Time', '暂无黑名单数据' => 'No Blacklist Data',
    '发生时间' => 'Time Occurred', '目标应用' => 'Target App', '记录动作' => 'Action Logged', '参数/详情' => 'Details / Params', '来源 IP' => 'Source IP', '无日志记录' => 'No Logs', '拦截' => 'Blocked',

    // 数据总览首页
    '总库存量' => 'Total Cards', '活跃设备' => 'Active Devices', '接入应用' => 'Connected Apps', '待售库存' => 'Unsold Cards', '在线' => 'Online', '实时活跃设备' => 'Real-time Active Devices', '当前宇宙非常安静，暂无活跃设备' => 'No active devices at the moment.', '最新审计日志' => 'Latest Logs', '查看全部' => 'View All', '动作记录' => 'Action Record', '详情 / 参数' => 'Details / Params', '系统公告' => 'System Announcements', '正在同步云端信息...' => 'Syncing cloud info...', '同步失败，请检查网络' => 'Sync failed, check network', '卡密类型分布' => 'Card Type Stats', '暂无分布数据' => 'No Data', '凌晨好！夜深了，注意休息哦' => 'Good late night! Take a rest.', '早上好！今天也要全力以赴' => 'Good morning! Give it your all today.', '上午好！新的一天元气满满' => 'Good morning! Full of energy.', '中午好！记得按时吃午饭哦' => 'Good afternoon! Remember to eat lunch.', '下午好！喝杯茶，继续努力吧' => 'Good afternoon! Keep up the good work.', '晚上好！愿你度过一个轻松的夜晚' => 'Good evening! Have a relaxing night.', '欢迎回来' => 'Welcome Back', '未分类' => 'Uncategorized',

    // 系统设置与相关新标签
    '安全与个性化设置' => 'Security & Personalization', '系统语言 / Language' => 'System Language', '切换系统显示语言' => 'Switch system display language', '开启 API 接口通讯加密 (AES-256-GCM)' => 'Enable API Encryption (AES-256-GCM)', '开启全局二次元背景图 (实验性)' => 'Enable Anime Background', '背景图透明度' => 'Background Opacity', '控制后面二次元壁纸的明显程度。' => 'Adjust background wallpaper visibility.', '面板白底透明度 (越低越透)' => 'Panel Opacity (Lower is more transparent)', '控制毛玻璃卡片的透明度。建议保持在 0.4 ~ 0.8 之间以保证阅读性。' => 'Control frosted glass panel opacity.', '强烈建议开启以防止被抓包破解。客户端需要对应解密逻辑。' => 'Highly recommended to prevent packet sniffing.', '在右侧主区域显示淡淡的 ACG 背景图，并开启全站毛玻璃拟物风。' => 'Show a faint ACG background image.', '保存修改并刷新' => 'Save Changes', '修改管理员密码' => 'Change Admin Password', '新密码' => 'New Password', '再次确认' => 'Confirm Password', '强制修改并退出' => 'Force Change & Logout', '系统数据迁移工具' => 'System Data Migration', '导出当前数据' => 'Export Current Data', '将当前所有应用、卡密、变量打包下载备份，防患于未然。' => 'Download all apps, cards, and variables as a backup.', '一键下载 JSON 备份' => 'Download JSON Backup', '导入恢复数据' => 'Import & Restore Data', '(危险: 将覆盖当前一切)' => '(Danger: Overwrites everything)', '上传备份 JSON 文件，彻底恢复历史数据，请谨慎操作。' => 'Upload backup JSON to completely restore historical data.', '执行恢复' => 'Execute Restore', '警告：该操作将彻底清空当前系统，恢复不可逆！' => 'WARNING: Irreversible restore operation!',
    '系统与外观' => 'System & Appearance', '管理员资料' => 'Admin Profile', '数据迁移' => 'Data Migration', 
    '保存系统与外观修改' => 'Save System Changes', '管理员资料设置' => 'Admin Profile Settings', 
    '登录账号' => 'Username', '头像设置' => 'Avatar Settings', '图片链接' => 'Image URL', 
    '本地上传' => 'Local Upload', '输入图片链接' => 'Enter Image URL', '保存资料修改' => 'Save Profile',
    '工业级高可用 · 多应用验证分发架构' => 'High Availability & Multi-App Verification Architecture',

    // 弹窗与系统提示动作 (actions.php 隐藏在后端的提示)
    '复制成功' => 'Copied!', '复制失败' => 'Copy Failed', '确定执行此操作？' => 'Confirm action?', '请先勾选目标' => 'Please select targets first', '确定批量执行？' => 'Confirm batch execution?', '增加小时数' => 'Add hours', '扣除小时数' => 'Subtract hours', '统一补偿小时数(应用于在用卡密):' => 'Global compensate hours:', '网络异常，正在刷新...' => 'Network error, refreshing...', '处理中...' => 'Processing...', '操作成功' => 'Operation successful!', '操作失败' => 'Operation failed', '保存成功' => 'Saved successfully', '删除成功' => 'Deleted successfully', '创建成功' => 'Created successfully', '修改成功' => 'Modified successfully', '密码修改成功，请重新登录' => 'Password changed, please login again', '密码不一致' => 'Passwords do not match', '恢复成功' => 'Restored successfully', '系统维护中，无法连接数据库。' => 'System maintenance, database connection failed.', '缺少参数' => 'Missing parameters', '找不到该卡密' => 'Card not found', '找不到应用' => 'App not found', '简体中文 (Chinese)' => 'Simplified Chinese',

    // ================= v2026.11.29 补全：英文模式残留中文 =================
    '系统配置' => 'System Configuration',
    '请先勾选' => 'Please select items first',
    '请先勾选需要导出的卡密' => 'Please select the cards to export first',
    '获取云端版本失败' => 'Failed to fetch cloud version',
    '发现新版本' => 'New Version Found',
    '检测到系统有可用更新，建议立即升级' => 'An update is available. Upgrading is recommended.',
    '当前版本' => 'Current Version',
    '最新版本' => 'Latest Version',
    '小白更新指南' => 'Quick Update Guide',
    '直接将当前所有目录删除，重新上传新版本的压缩包解压安装即可。' => 'Delete all current directories, then upload and extract the new package.',
    '系统数据全部存放在数据库中，完全不会丢失，请放心更新。' => 'All data lives in the database and will not be lost.',
    '更新内容请前往' => 'Release notes:',
    '官网查看' => 'official site',
    '更新包走 GitHub 线路，若下载失败请挂' => 'The package is served via GitHub. If the download fails, use',
    '香港节点' => 'a Hong Kong node',
    '后再试' => 'and retry',
    '暂不更新' => 'Later',
    '立即更新' => 'Update Now',
    '当前已是最新版本，无需更新' => 'Already on the latest version.',
    '检测失败，请检查网络连接' => 'Check failed. Please verify your connection.',
    '暂无日志记录' => 'No logs yet',
    '凌晨好，夜深了注意休息' => 'Good late night! Time to rest.',
    '早上好' => 'Good morning!',
    '上午好' => 'Good morning!',
    '中午好' => 'Good afternoon!',
    '下午好' => 'Good afternoon!',
    '晚上好' => 'Good evening!',

    // 应用管理
    'App Key (应用身份标识，明文暴露无危险)' => 'App Key (public identifier, safe to expose)',
    'API Secret (通讯加密盐，切勿泄露)' => 'API Secret (never share it)',
    '张' => 'cards',
    '公开变量' => 'Public Variable',
    '备注信息 (可选)' => 'Notes (Optional)',

    // 防御与拉黑
    'IP地址' => 'IP Address',
    '设备 Hash' => 'Device Hash',
    '解除封禁' => 'Unblock',

    // 系统设置
    '开启全局背景 (实验性)' => 'Enable Global Background (Experimental)',
    '在后台显示随机壁纸背景（PC/移动端自适应），侧边栏保持清晰，内容区启用轻毛玻璃。' => 'Show a random wallpaper behind the panel (auto-adapts to PC and mobile) while keeping the sidebar crisp and the content area frosted.',
    '背景透明度' => 'Background Opacity',
    '输入新密码' => 'Enter a new password',
    '再次输入新密码' => 'Re-enter the new password',
    '将当前所有应用、卡密、变量打包下载备份，防患于未然。建议定期备份并妥善保管您的 JSON 文件。' => 'Download every app, card and variable as one backup. Back up regularly and keep the JSON file safe.',

    // 关于作者
    '核心架构设计 · GuYiovo' => 'Core Architecture · GuYiovo',
    '作者个人站' => 'Author Site',
    '我的博客' => 'My Blog',
    '博客' => 'Blog',
    '阅读我的博客，了解更多关于我的信息。' => 'Read my blog to learn more about me.',
    '访问' => 'Visit',

    // 后台操作提示 (Actions.php)
    '应用名称不能为空' => 'App name is required',
    '应用名称已存在' => 'App name already exists',
    '应用创建成功' => 'App created',
    '状态已更新' => 'Status updated',
    '应用已删除' => 'App deleted',
    '信息已更新' => 'Information updated',
    '通讯加密密钥 (API Secret) 已重置' => 'API Secret has been reset',
    '变量名不能为空' => 'Variable name is required',
    '变量名重复' => 'Variable name already exists',
    '变量不存在' => 'Variable not found',
    '变量添加成功' => 'Variable added',
    '变量更新成功' => 'Variable updated',
    '变量已删除' => 'Variable deleted',
    '已删除' => 'Deleted',
    '已解绑' => 'Unbound',
    '已封禁' => 'Banned',
    '已解封' => 'Unbanned',
    '时间需大于0' => 'Duration must be greater than 0',
    '目标不能为空' => 'Target is required',
    '记录已添加' => 'Record added',
    '记录已删除' => 'Record deleted',
    '密码不能为空' => 'Password is required',
    '两次密码不一致' => 'Passwords do not match',
    '账号不能为空' => 'Username is required',
    '资料修改成功' => 'Profile updated',
    '配置已保存' => 'Settings saved',
    '数据已恢复，需重新登录' => 'Data restored, please sign in again',
    '无效的格式' => 'Invalid file format',
    '文件上传失败' => 'File upload failed',
    '必须指定有效的应用 ID' => 'A valid App ID is required',
    '无法删除：该应用下仍有 %d 张卡密。' => 'Cannot delete: %d card(s) still belong to this app.',
    '已删除 %d 张' => 'Deleted %d card(s)',
    '已解绑 %d 个' => 'Unbound %d device(s)',
    '已加时 %d 张' => 'Added time to %d card(s)',
    '已扣时 %d 张' => 'Deducted time from %d card(s)',
    '已统一补偿 %s 小时' => 'Compensated %s hour(s) globally',
    '成功生成 %d 张' => 'Generated %d card(s)',
    '已清理 %d 张' => 'Cleaned %d card(s)',

    // 登录页
    '登录' => 'Sign In',
    '登录密码' => 'Password',
    '管理员账号' => 'Admin Username',
    '请使用管理员账号继续访问控制台' => 'Sign in with your admin account to continue',
    '显示或隐藏密码' => 'Show or hide password',
    '立 即 登 录' => 'S I G N  I N',
    '系统维护中，请稍后重试。' => 'System under maintenance. Please try again later.',
    '页面已过期，请刷新' => 'Page expired, please refresh',
    '账号或密钥无效' => 'Invalid username or password',

    // 访问日志中的动作文案（数据库中存的中文，输出时翻译）
    '设备活跃' => 'Device Active',
    '激活成功' => 'Activated',
    '首次激活成功' => 'First Activation OK',
    '验证通过' => 'Verified',
    '触发系统安全规则' => 'Security rule triggered',
    'Security Alert: CSRF 校验失败。' => 'Security Alert: CSRF validation failed.',

    // ================= 通讯与安全页 =================
    '通讯与安全' => 'Network & Security',
    '通讯安全' => 'Security',
    '签名协议 · 密钥派生 · 防重放 · 多语言加密套件' => 'Signed protocol · key derivation · replay protection · multi-language cipher suites',
    '强制签名' => 'Strict (signed only)',
    '兼容迁移' => 'Compat (migration)',
    '个启用' => 'enabled',
    '传输策略' => 'Transport Policy',
    '接入模式' => 'Access Mode',
    '「兼容迁移」同时接受旧版明文请求；「强制签名」只接受 签名信封，未升级的客户端会被拒绝。' => 'Compat also accepts legacy plaintext calls. Strict accepts signed envelopes only and rejects outdated clients.',
    '加密套件' => 'Cipher Suites',
    '至少启用一个。易语言 / VB / Delphi 建议只启用 AES-256-CBC；现代语言可启用 AES-256-GCM。' => 'Enable at least one. For E-Language / VB / Delphi keep AES-256-CBC only; modern stacks can use AES-256-GCM.',
    '报文编码' => 'Payload Encoding',
    'Base64URL 无需二次转义，适合 URL / 表单场景；Hex 便于老语言调试。' => 'Base64URL needs no extra escaping and suits URL/form transport; Hex is easier to debug in legacy languages.',
    '时间戳窗口' => 'Timestamp Window',
    '请求 ts 与服务器时间相差超过该秒数即拒绝，用于阻断重放。' => 'Requests whose ts differs from server time by more than this many seconds are rejected.',
    '响应加密' => 'Encrypt Responses',
    '关闭后服务端返回明文 JSON（仅建议调试时关闭）。' => 'When off the server replies with plain JSON (debugging only).',
    '防重放 nonce' => 'Replay Guard (nonce)',
    '同一 nonce 只允许使用一次，窗口外自动回收。' => 'Each nonce is accepted once and expired ones are recycled automatically.',
    '兼容旧版明文客户端' => 'Allow Legacy Plaintext Clients',
    '全部客户端升级到新协议后请关闭此项。' => 'Turn this off once every client speaks the signed protocol.',
    '兼容旧版管理令牌' => 'Allow Legacy Admin Token',
    '仍接受历史默认令牌 GuYiAdmin123，迁移完成后请关闭。' => 'Still accepts the historical default token GuYiAdmin123. Disable after migration.',
    '保存通讯策略' => 'Save Transport Policy',
    '应用密钥' => 'Application Keys',
    '密钥指纹' => 'Key Fingerprint',
    '变量版本' => 'Vars Version',
    '轮换密钥' => 'Rotate Secret',
    '重置 App Key' => 'Reset App Key',
    '轮换密钥会立即让旧密钥失效：已发布客户端必须同步更新 App Secret。轮换前请确认历史版本已停用。' => 'Rotating invalidates the old secret immediately: shipped clients must update App Secret at the same time.',
    '管理对接令牌' => 'Admin API Token',
    '复制' => 'Copy',
    '重新生成' => 'Regenerate',
    '发卡网 / 后台对接生成卡密、封禁等接口时作为 api_token 使用，请勿写进客户端。' => 'Used as api_token for card generation and ban APIs. Never embed it in client software.',
    '协议速览' => 'Protocol Cheatsheet',
    '完整字段定义、各语言示例与易语言模块见仓库 docs/PROTOCOL.md。' => 'Full field definitions and per-language samples live in docs/PROTOCOL.md.',
    '通讯密钥已轮换' => 'Secret rotated',
    'App Key 已重置' => 'App Key reset',
    '对接令牌已重新生成' => 'Admin token regenerated',
    '接口加密、签名与防重放策略已迁移到「通讯与安全」页面统一配置。' => 'Encryption, signing and replay protection now live on the Network & Security page.',
    '前往配置' => 'Configure now',
    '秒' => 'sec',
    '版本' => 'Version',
    '// 1. 由 App Secret 派生四个方向密钥' => '// 1. derive four directional keys from App Secret',
    '// 2. 请求信封' => '// 2. request envelope',
    '// 3. 签名原文' => '// 3. signing string',
    '16 位随机 hex' => '16 hex chars',
    '秒票据' => 'sec ticket',
    '已关闭' => 'disabled',
    '兼容模式自动关闭' => 'Auto-close Compat Mode',
    '设置后倒计时结束自动切到强制签名，避免「兼容」长期开着变成后门。0 表示不自动关闭。' => 'When the countdown ends the server switches to strict signing automatically. 0 disables the countdown.',
    '剩余' => 'Remaining',
    '会话票据' => 'Session Ticket',
    '首次验证后签发短时票据，后续心跳改用票据密钥，长期 App Secret 不再反复出现在请求里。' => 'A short-lived ticket is issued after the first verify; later heartbeats use ticket keys so the long-term App Secret stops travelling with every request.',
    '票据有效期' => 'Ticket TTL',
    '兼容期已到期，当前已自动按「强制签名」处理。' => 'Compat period ended; strict signing is enforced automatically.',
    '每次成功调用自动续期（滑动窗口）。建议 900 ~ 3600 秒。' => 'Renewed on every successful call (sliding window). 900 - 3600 seconds recommended.',

    // ================= 接口列表 / 自定义响应码 =================
    '接口列表' => 'API Endpoints',
    '网络验证对外接口一览，可直接复制地址与会话参数' => 'Every public verification endpoint with copy-ready URL and parameters',
    '接入地址' => 'Endpoint URL',
    '必须使用 HTTPS；请求体为签名加密信封，字段格式见 docs/PROTOCOL.md。' => 'HTTPS required. The body is a signed encrypted envelope; see docs/PROTOCOL.md.',
    '接口一览' => 'Endpoint Overview',
    '管理类 action 需要在载荷里带 api_token，令牌在「通讯与安全」页面生成。' => 'Admin actions need api_token in the payload; generate it on the Network & Security page.',
    '请求示例（解密后的载荷）' => 'Request Sample (decrypted)',
    '首次验证成功后会下发会话票据，后续请求把 handle 放进信封的 s 字段即可复用票据密钥。' => 'After the first successful verify a session ticket is issued; put its handle into envelope field s to reuse ticket keys.',
    'App Secret / 会话票据' => 'App Secret / Session ticket',
    '卡密验证 / 心跳续期' => 'Card verify / heartbeat',
    '同上，语义化别名' => 'Alias of the above',
    '只取公开云端变量（公告、开关）' => 'Public cloud variables (notice, flags)',
    '客户端自助换绑（扣 12 小时）' => 'Self-service rebind (costs 12 hours)',
    '退出登录并解绑设备' => 'Logout and unbind device',
    '批量生成卡密' => 'Batch create cards',
    '封禁卡密' => 'Ban card',
    '解封卡密' => 'Unban card',
    '彻底删除卡密' => 'Delete card permanently',
    '踢下线并解绑设备' => 'Kick and unbind device',
    '写入云端黑名单' => 'Write cloud blacklist',
    '同上，旧名兼容' => 'Legacy alias',
    '自定义响应码' => 'Custom Response Codes',
    '把接口返回的 code 与提示文案改成你自己的规则，客户端无需改代码' => 'Rewrite API code/message pairs without touching client code',
    '响应码映射' => 'Code Mapping',
    '返回码建议保持 HTTP 语义（200 成功 / 4xx 业务失败 / 5xx 服务异常）；文案支持中文，最长 120 字。' => 'Keep HTTP semantics (200 ok / 4xx business / 5xx server error). Messages may be Chinese, up to 120 chars.',
    '带「前缀匹配」的场景（如云端封禁）会把原始详情替换为这里的文案。' => 'Prefix-matched scenarios (e.g. blacklist) replace the original detail with this message.',
    '保存响应码' => 'Save Codes',
    '恢复默认' => 'Reset to defaults',
    '恢复为默认响应码？' => 'Reset all codes to defaults?',
    '使用说明' => 'How it works',
    '接口内部按「场景」返回，这里只改映射值，不改业务判断逻辑。' => 'The API decides by scenario; this page only changes mapped values.',
    '例如把「卡密过期」的返回码改成 4010、文案改成 “授权已到期，请续费”，客户端收到的就是这一组。' => 'For example map card_expired to 4010 with a renewal message; clients receive exactly that.',
    '修改后立即生效，已连接的客户端下一次请求即可看到新值。' => 'Changes apply immediately; clients see them on their next request.',
    '响应码已保存' => 'Response codes saved',
    '已恢复默认响应码' => 'Response codes reset',
    '响应码' => 'Codes',


    // ================= 更新日志 / 对接示例 =================
    '更新日志' => 'Changelog',
    '直接读取官网更新记录，不在后台重复维护；点开即可查看完整内容' => 'Reads the changelog from the official site so nothing is duplicated; expand a record to see the full text.',
    '读取官网更新日志失败：' => 'Failed to load the official changelog: ',
    '官网暂时无法访问，当前显示的是缓存记录。' => 'Official site is unreachable; showing cached records.',
    '刷新记录' => 'Refresh',
    '在官网查看' => 'Open on website',
    '对接示例' => 'Integration Examples',
    '客户端接入模块与示例代码，装好即可对接本系统的签名信封协议' => 'Client modules and sample code for the signed envelope protocol',
    '签名信封' => 'Signed envelope',
    '可用模块' => 'Available Modules',
    '易语言模块' => 'E-Language Module',
    '推荐' => 'Recommended',
    '仅依赖精易模块 v11.1.5+，内置 HKDF、AES-256-CBC、HMAC-SHA256、防重放与会话缓存，不需要任何第三方 DLL。' => 'Only needs JingYi module v11.1.5+, with HKDF, AES-256-CBC, HMAC-SHA256, replay guard and session cache built in; no third-party DLL.',
    '下载后导入工程，先运行 GuYi自检() 核对向量，再调用业务函数。' => 'Import it, run GuYi自检() to verify the test vectors, then call the business functions.',
    '下载模块' => 'Download Module',
    '其他语言' => 'Other Languages',
    'Python / Node.js / PHP 的参考实现已写在官网开发文档里，其他语言按同一套步骤接入即可：' => 'Reference implementations for Python / Node.js / PHP live in the official docs; other languages follow the same steps:',
    '用 App Secret 经 HKDF-SHA256 派生请求 / 响应各两把密钥' => 'Derive request and response keys from App Secret via HKDF-SHA256',
    '加密载荷并做 HMAC-SHA256 签名，组装信封' => 'Encrypt the payload, sign it with HMAC-SHA256 and build the envelope',
    '收到响应先比对 nonce、验签，再解密取 code' => 'Compare the nonce, verify the MAC, decrypt, then read code',
    '官网开发文档' => 'Official Docs',

    // ================= 应用策略页 =================
    '应用策略' => 'App Policy',
    '按应用分别设置设备绑定、解绑规则、多开与心跳策略，保存后立即生效' => 'Per-app device binding, unbind rules, multi-device and heartbeat policy; changes apply immediately.',
    '选择应用' => 'Select App',
    '还没有应用，请先在「应用管理」里创建。' => 'No apps yet. Create one on the App Management page first.',
    '设备与网络绑定' => 'Device & Network Binding',
    '是否绑定机器码' => 'Bind Device',
    '关闭后任意设备都能验证，卡密不再与设备绑定。' => 'When off, any device can verify and the card is no longer tied to a device.',
    '是否绑定 IP' => 'Bind IP',
    '「绑定省 / 绑定市」在没有 GeoIP 库时按 /16、/24 网段近似比对。' => 'Without a GeoIP database, province/city binding falls back to /16 and /24 subnet matching.',
    '绑定省' => 'Bind Province',
    '绑定市' => 'Bind City',
    'IP 完全匹配' => 'Exact IP',
    '解绑规则' => 'Unbind Rules',
    '是否开启解绑' => 'Allow Unbind',
    '关闭后客户端调用解绑接口会直接被拒绝。' => 'When off, client unbind requests are rejected.',
    '允许解绑' => 'Allow',
    '禁止解绑' => 'Forbid',
    '解绑扣时' => 'Unbind Penalty',
    '每成功解绑一次扣除的有效期，0 表示不扣。' => 'Validity deducted per successful unbind; 0 means none.',
    '解绑设备验证' => 'Verify Unbind Device',
    '开启后只允许在已绑定的设备上发起解绑。' => 'Only the bound device may request unbind.',
    '解绑次数限制' => 'Unbind Limit',
    '0 表示不限次数，超过后接口返回「解绑次数已用完」。' => '0 means unlimited; beyond the limit the API returns a quota error.',
    '多开设置' => 'Multi-device',
    '设备多开' => 'Allow Multi-device',
    '允许后同一张卡密可在多台设备同时在线。' => 'Allow one card to stay online on several devices.',
    '允许多开' => 'Allow',
    '不允许多开' => 'Forbid',
    '设备多开数量' => 'Max Devices',
    '多开下线规则' => 'Overflow Rule',
    '达到上限后：拦截本次登录，或挤掉最早激活的那台设备。' => 'On overflow: block this login, or kick the oldest device.',
    '拦截当前登录' => 'Block this login',
    '挤掉之前的用户' => 'Kick the oldest device',
    '心跳策略' => 'Heartbeat',
    '心跳时间间隔' => 'Heartbeat Interval',
    '通过验证响应下发给客户端，由客户端按此间隔发送心跳。' => 'Delivered in the verify response; the client sends heartbeats at this interval.',
    '最多允许心跳失败次数' => 'Max Heartbeat Failures',
    '客户端连续失败达到该次数后应停止放行，属于客户端策略。' => 'After this many consecutive failures the client should stop; enforced client-side.',
    '心跳延时恢复' => 'Heartbeat Grace',
    '超过间隔后，在该秒数内补发心跳仍视为有效。' => 'A late heartbeat within this window is still accepted.',
    '保存策略' => 'Save Policy',
    '返回应用管理' => 'Back to Apps',
    '应用策略已保存' => 'App policy saved',
    '应用不存在' => 'App not found'
];

// 供菜单与标题手动调用的基础函数
function t($text) {
    global $sys_lang, $i18n_dict;
    if ($sys_lang === 'en' && isset($i18n_dict[$text])) {
        return $i18n_dict[$text];
    }
    return $text;
}

// 核心：全局输出翻译拦截引擎 (自动拦截替换所有角落里的中文)
function translate_output_buffer($buffer) {
    global $i18n_dict;
    $keys = array_keys($i18n_dict);
    // 按文本长度排序，防止部分短词被错误截断
    usort($keys, function($a, $b) {
        return strlen($b) - strlen($a);
    });
    
    $replace_arr = [];
    foreach ($keys as $k) {
        $replace_arr[$k] = $i18n_dict[$k];
    }
    // 强制将捕获到的输出 HTML 全部替换为英文
    return strtr($buffer, $replace_arr);
}
