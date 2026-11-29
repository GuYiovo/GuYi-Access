# GuYi Access · 通讯协议（v2026.11.29）

> 适用于 GuYi Access 2026 系列。旧版明文协议（无签名、无加密）仅在后台上开启「兼容迁移」时继续可用。
> 服务端实现：`app/Infrastructure/Crypto/GyCrypto.php` + `app/Api/GyProtocol.php`
> 易语言参考实现：`sdk/e-language/GuYi Access 通讯模块 v2026.11.29.txt`

---

## 1. 设计目标

| 问题（旧版） | 本协议的做法 |
| --- | --- |
| 明文 JSON，改个 `card_code` 就能伪造 | 整个载荷加密 + HMAC-SHA256 签名 |
| 抓包重发就能白嫖 | 时间戳窗口 + 一次性 nonce |
| App Secret 直接当 AES 密钥用 | HKDF-SHA256 派生 4 把方向密钥 |
| 各语言只会 AES-CBC，解不了 GCM | 套件协商：`aes256cbc-hmac256` / `aes256gcm` / `rc4-hmac256` |
| 密钥永不轮换 | 每个应用带 `key_version`，一键轮换 |

---

## 2. 密钥体系

```
secret       = 64 位 hex（32 字节，后台「轮换密钥」生成）
kid          = app_key，形如 gy_7Q9M2X4B8N1R5T7V3Z6C（公开，可抓包）
salt         = "GYSIGN|" + kid
master       = hex2bin(secret)          // 若为任意文本则 master = SHA256(secret)

req_enc = HKDF-SHA256(master, salt, "GYSIGN/req/enc", 32)
req_mac = HKDF-SHA256(master, salt, "GYSIGN/req/mac", 32)
res_enc = HKDF-SHA256(master, salt, "GYSIGN/res/enc", 32)
res_mac = HKDF-SHA256(master, salt, "GYSIGN/res/mac", 32)
```

HKDF-SHA256 是 RFC 5869：

```
prk = HMAC-SHA256(salt, master)
t1  = HMAC-SHA256(prk, info || 0x01)
t2  = HMAC-SHA256(prk, t1 || info || 0x02)
out = (t1 || t2 ...)[0:32]
```

请求与响应使用不同的密钥：攻击者即使完全控制客户端也无法把服务端响应「反射」成合法请求。

---

## 3. 信封格式

### 3.1 请求

```json
{
  "v": 4,
  "kid": "gy_7Q9M2X4B8N1R5T7V3Z6C",
  "ts": 1764390000,
  "n": "5f3a9c1d2b8e4a76",
  "enc": "aes256cbc-hmac256",
  "p": "Base64URL(IV | 密文 | MAC)",
  "sig": "HMAC-SHA256 的 64 位小写 hex"
}
```

| 字段 | 说明 |
| --- | --- |
| `v` | 固定 4 |
| `kid` | 应用 App Key |
| `ts` | Unix 秒级时间戳 |
| `n` | 8 字节随机数 → 16 位 hex，全局唯一 |
| `enc` | 套件：`aes256cbc-hmac256` / `aes256gcm` / `rc4-hmac256` |
| `p` | 密文块（见第 4 节） |
| `sig` | 对签名原文做 HMAC-SHA256（密钥 `req_mac`） |

**签名原文**（严格按行，`\n` 分隔，末尾无换行）：

```
GYSIGN
4
{kid}
{ts}
{n}
{enc}
{p}
```

### 3.2 响应

结构与请求一致，但：

* 使用 `res_enc` / `res_mac` 派生密钥；
* `kid` 回显请求的 kid，`enc` 回显请求套件；
* **`n` 必须原样回显请求的 `n`**，客户端解密前先比对，不一致直接丢弃（这是防「中间人回放旧的成功响应」的关键，不是可选项）；
* `ts` 由服务端重新生成，客户端可据此判断响应新鲜度；
* 明文载荷固定为 `{"code":200,"msg":"OK","data":{...}}`。

后台关闭「响应加密」时，服务端返回兼容结构：

```json
{"v":4,"code":200,"msg":"OK","data":{...}}
```

---

## 4. 密文块 `p`

先按后台「报文编码」把二进制块编码为 Base64URL（默认，无 `=` 填充）或 Hex。

### 4.1 `aes256cbc-hmac256`（通用，易语言默认）

```
IV   = HMAC-SHA256(req_enc, "GYSIGN/iv/" + ts + "/" + n)[0:16]
CT   = AES-256-CBC(PKCS7, key = req_enc, iv = IV, plaintext)
TAG  = HMAC-SHA256(req_mac, "GYSIGN/t" + IV + CT)              // 32 字节
blob = IV || CT || TAG
```

解密侧先校验 TAG（常数时间比较），再解密；TAG 覆盖 IV，避免 IV 被篡改。

### 4.2 `aes256gcm`

```
IV   = HMAC-SHA256(req_enc, "GYSIGN/iv/" + ts + "/" + n)[0:12]
AAD  = "GYSIGN|" + ts + "|" + n
CT|TAG16 = AES-256-GCM(key = req_enc, iv = IV, aad = AAD, plaintext)
blob = IV || CT || TAG16
```

### 4.3 `rc4-hmac256`（仅极老工具链）

```
IV   = HMAC-SHA256(req_enc, "GYSIGN/iv/" + ts + "/" + n)[0:16]
SUB  = HMAC-SHA256(req_enc, IV)                              // 每报文一次性 RC4 密钥
CT   = RC4(SUB, plaintext)
TAG  = HMAC-SHA256(req_mac, "GYSIGN/t" + IV + CT)
blob = IV || CT || TAG
```

---

## 5. 服务端校验顺序

> 后台「兼容模式自动关闭」会倒计时，到期后即使 `api_mode=compat` 也按 strict 处理，避免兼容开关长期变成后门。

1. 解析 JSON；`v` 必须是 4，否则走兼容/拒绝分支；
2. `kid` 查应用，必须存在且 `status = 1`；
3. 派生四把密钥，校验 `sig`（`hash_equals`）；
4. `|now - ts| <= 窗口`（默认 300 秒，后台可调）；
5. `nonce` 未使用过（`api_nonces` 表，TTL = 窗口 × 2）；
6. 解密载荷，必须是合法 JSON；
7. 执行业务动作，用响应密钥封装结果。

任一步失败返回：

| code | 含义 |
| --- | --- |
| 400 | 时间戳/随机数格式错误、不支持的套件、报文解密失败 |
| 401 | App Key 无效、签名校验失败、会话已过期 |
| 403 | 应用被禁用、请求过期 |
| 409 | 检测到重放请求（nonce 重复） |
| 413 | 请求体超过 256 KB |
| 426 | 客户端版本过低（后台已开启强制签名） |

---

## 6. 业务载荷

请求明文：

```json
{"action":"verify","card_code":"XXXX","device_hash":"...","custom_data":"..."}
```

| action | 说明 | 是否需卡密 |
| --- | --- | --- |
| `verify`（默认） | 验证卡密 / 心跳续期 | 是 |
| `vars` | 只取公开云端变量（公告、开关） | 否 |
| `unbind` | 自助换绑（扣 12 小时） | 是 |
| `logout` | 退出登录，清设备绑定 | 是 |
| `generate` / `ban` / `unban` / `del_card` / `kick` / `blacklist` / `ban_machine` | 管理端 / 发卡网对接，需 `api_token` | 视动作 |

成功响应 `data`：

```json
{
  "expire_time": "2026-12-31 23:59:59",
  "custom_data": "",
  "update": {"version":"1.2.0","url":"https://...","log":"...","force":0},
  "vars_version": 7,
  "variables": {"notice":"维护公告","switch_a":"1"},
  "server_time": 1764390001
}
```

### 云端变量

* 卡密验证通过后返回**全部变量**（含私有）；
* `action=vars` 只返回 `is_public=1` 的变量，适合登录页公告；
* 每次都带 `vars_version`，客户端下次请求带 `vars_etag`，版本一致时服务端返回 `"unchanged": true` 且不下发变量，省流量。

---

## 7. 会话票据（Session Ticket）

目的：让长期 `App Secret` **只在首次验证时出现一次**，之后请求改用一次性票据派生密钥。即使 Secret 日后泄露，攻击者能伪造的时间窗口也被压缩到票据 TTL（默认 30 分钟）。

### 7.1 签发

`verify` 成功后，响应 `data` 里多一个字段：

```json
"session": { "handle": "9f86d081884c7d659a2feaa0", "secret": "<64 位 hex>", "ttl": 1800, "expire": 1764391800 }
```

`secret` 只下发这一次，客户端必须落盘/内存保存。

### 7.2 使用

后续请求在信封里加 `"s": "<handle>"`：

```json
{"v":4,"kid":"gy_...","ts":...,"n":"...","enc":"aes256cbc-hmac256","s":"9f86d081884c7d659a2feaa0","p":"...","sig":"..."}
```

密钥派生换成会话盐：

```
salt = "GYSIGN|sess|" + handle
req_enc = HKDF-SHA256(hex2bin(secret), salt, "GYSIGN/req/enc", 32)
…（req_mac / res_enc / res_mac 同上）
```

业务载荷可以省略 `card_code` 与 `device_hash`，服务端从票据里取。响应外层会回显 `"s"`。

### 7.3 过期与续期

* 每次成功调用服务端自动续期（滑动窗口），新的 `ttl` 在响应 `data.session.ttl` 里；
* 票据过期或未知 → `401 会话已过期，请重新验证`，客户端应清除本地票据，用 `App Secret` 重新走一次 `verify`；
* `logout` 会删除该卡密的全部票据；
* 后台可关闭该功能（`api_session=0`），关闭后所有请求回落到长期密钥。

### 7.4 安全边界

票据是 bearer token：**必须走 HTTPS**。票据泄露只能在该票据有效期内冒充，且服务端仍会校验卡密状态、设备绑定与黑名单。

---

## 8. 多语言接入

### PHP

```php
$keys = GyCrypto::derive_keys($secret, $kid);
$p    = GyCrypto::seal('aes256cbc-hmac256', ['enc'=>$keys['req_enc'],'mac'=>$keys['req_mac']], $ts, $n, $json);
$sig  = GyCrypto::sign($keys['req_mac'], 4, $kid, $ts, $n, 'aes256cbc-hmac256', $p);
```

### JavaScript（Web Crypto，GCM）

```js
const key = await crypto.subtle.importKey('raw', hkdfKey, 'AES-GCM', false, ['encrypt']);
const iv  = hmacSha256(reqEnc, `GYSIGN/iv/${ts}/${n}`).slice(0, 12);
const ct  = await crypto.subtle.encrypt({name:'AES-GCM', iv, additionalData: enc('GYSIGN|'+ts+'|'+n)}, key, enc(json));
```

### C# / Java / Go / Python

* AES-256-CBC：`Rijndael` / `Cipher.getInstance("AES/CBC/PKCS5Padding")` / `cipher.NewCBCEncrypter` / `cryptography.hazmat` 均可；
* HMAC-SHA256、HKDF 各语言标准库都有；
* 编码统一 Base64URL（`-` `_`，去掉 `=`）。

### 易语言

使用 `sdk/e-language/GuYi Access 通讯模块 v2026.11.29.txt`：

* 加密套件固定 `aes256cbc-hmac256`（精易模块 `对称加密` / `对称解密`，`#对称算法_AES_256_CBC` + `#对称填充_PKCS7_PADDING`）；
* HMAC 用 `校验_取sha256` 实现（模块内已封装，附自检向量）；
* 无需任何第三方 DLL。

---

## 9. 密钥轮换

1. 后台「通讯与安全 → 应用密钥 → 轮换密钥」；
2. `api_secret` 立即替换，`key_version + 1`；
3. 旧密钥立刻失效：已发布客户端会收到 `401 签名校验失败`；
4. 建议先在测试应用验证新密钥，再安排客户端强制更新窗口。

---

## 10. 自检向量

见文档末尾 `docs/PROTOCOL-VECTORS.md`（由参考实现生成，覆盖 HKDF、HMAC、CBC、GCM 与完整信封）。
各语言 SDK 请务必先跑通向量再接业务。
