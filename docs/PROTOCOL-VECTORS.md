# 通讯协议自检向量

> 由 Node 参考实现生成，用于各语言 SDK 对拍。所有 hex 均为小写。

## 1. 密钥派生

```
kid       = gy_7Q9M2X4B8N1R5T7V3Z6C
secret    = 0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef
req_enc   = 66b996fb3a8af561aa82fd22a057d952619a076bb6625f4eec8b569a49b08a76
req_mac   = c44322af40da9487718f28e76f0f2359f16f68a5209e57e943d7c3536a8cfa0b
res_enc   = 921b231fe04ebd14d474c7d9add76772578800eb67450762e9d93a3e135622f7
res_mac   = b1f0ac0d6e7022c28ec66c51de4843262f952b5e2f8b147a402aa5b84e6edcc9
```

## 2. RFC 4231 HMAC-SHA256 用例 1（易语言模块自检用）

```
key       = 0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b0b
data      = Hi There
hmac      = b0344c61d8db38535ca8afceaf0bf12b881dc200c9833da726e9376c2e32cff7
sha256("") = e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855
```

## 3. 请求信封（aes256cbc-hmac256）

```
ts        = 1764390000
n         = 5f3a9c1d2b8e4a76
plain     = {"action":"verify","card_code":"GY-TEST-0001","device_hash":"d41d8cd98f00b204e9800998ecf8427e"}
iv        = 160adab70fe2b96efaef0deb9e1101f7
cipher    = 483a253ce9575c7fe0b19baf56717e7a288eb5a4e19139e02cbca6386c9e51a17b5de50a1b26e6eeb3c02ee9a4eaa57d694d63e4fa3eb7a4e95317f2ae49a04f728adb48f5cc1c749a6357a7b51457303b88e94bd1733c260619878c3c36cc0b
tag       = 97f3e0c83ac528e2a8e68d43e7032fd097bc26aeb4d855d773b53adde3eb0377
p         = Fgratw_iuW767w3rnhEB90g6JTzpV1x_4LGbr1ZxfnoojrWk4ZE54Cy8pjhsnlGhe13lChsm5u6zwC7ppOqlfWlNY-T6Prek6VMX8q5JoE9yittI9cwcdJpjV6e1FFcwO4jpS9FzPCYGGYeMPDbMC5fz4Mg6xSjiqOaNQ-cDL9CXvCautNhV13O1Ot3j6wN3
sig       = bc90cd58f2ab81b3af751d7fe44c8fe2a3f218cfe2f508c42fc0d0022d918a29
```

## 4. 请求信封（aes256gcm）

```
iv        = 160adab70fe2b96efaef0deb
cipher    = 9ebccca21068bfb21cba1343534e3fb520b4fea3b5b0c7c741c3d2b8ca9f9366a1c148e122e5e0713e7fdfd11a41c50d41f2631500cc7c64374b8c607848a9b6617955bf5d0cc5d3fde32113f45c93ce575d4afb827ab576c168e7f5af8f37
tag       = 5e1a1731093270e737a0a4da85c259f4
p         = Fgratw_iuW767w3rnrzMohBov7IcuhNDU04_tSC0_qO1sMfHQcPSuMqfk2ahwUjhIuXgcT5_39EaQcUNQfJjFQDMfGQ3S4xgeEiptmF5Vb9dDMXT_eMhE_Rck85XXUr7gnq1dsFo5_WvjzdeGhcxCTJw5zegpNqFwln0
sig       = 32a4dc6c9c000faaaf183831378624a9333aaa809244352678d387d9fa0ad01a
```

## 5. 请求信封（rc4-hmac256）

```
iv        = 160adab70fe2b96efaef0deb9e1101f7
cipher    = a38536d4b2b03d04878081273d4245ddee682f7366a33ebcd3122c8228de34d6eaf6b66f2657f6cab8c943c4026ecdd0d4e057f3215dffac05e43fecce9ce0f6b93709b35d77c6aaf5ac75c9aecdc420ad60702b8960f489eadb36ab8fbe38
tag       = 4d184d215a9d3e1d3aee4a7e9e69a106dbd2abfbbe2eb0e4258f1e4676a2d419
p         = Fgratw_iuW767w3rnhEB96OFNtSysD0Eh4CBJz1CRd3uaC9zZqM-vNMSLIIo3jTW6va2byZX9sq4yUPEAm7N0NTgV_MhXf-sBeQ_7M6c4Pa5NwmzXXfGqvWsdcmuzcQgrWBwK4lg9Inq2zarj744TRhNIVqdPh067kp-nmmhBtvSq_u-LrDkJY8eRnai1Bk
sig       = ea382346208812208b80a6d09d4baeac961a56cd6f635009a921c9f303c5d164
```

## 6. 完整请求 JSON

```json
{"v":4,"kid":"gy_7Q9M2X4B8N1R5T7V3Z6C","ts":1764390000,"n":"5f3a9c1d2b8e4a76","enc":"aes256cbc-hmac256","p":"Fgratw_iuW767w3rnhEB90g6JTzpV1x_4LGbr1ZxfnoojrWk4ZE54Cy8pjhsnlGhe13lChsm5u6zwC7ppOqlfWlNY-T6Prek6VMX8q5JoE9yittI9cwcdJpjV6e1FFcwO4jpS9FzPCYGGYeMPDbMC5fz4Mg6xSjiqOaNQ-cDL9CXvCautNhV13O1Ot3j6wN3","sig":"bc90cd58f2ab81b3af751d7fe44c8fe2a3f218cfe2f508c42fc0d0022d918a29"}
```


## 7. 响应信封（res 方向，n 回显请求 n）

```
ts        = 1764390001
n         = 5f3a9c1d2b8e4a76   (必须等于请求 n)
plain     = {"code":200,"msg":"OK","data":{"expire_time":"2026-12-31 23:59:59","vars_version":7}}
p         = Bx57jP4DdzIL7iGp6t389KL6dTw_J_EEbf0azTJlqpNwf8K4lcX33riS7eQoyZvETCl1QzOa6Hbr8kmWwNgzpNXLRK1yeiaiSV9zQbKTWTvGEGMOYGHQg78rapclPNa06ulkY3Vkf9bFubmhMhID5VvJYXeUr18w1koswht6h4EimZofcXuzk62CzeSycE2k
sig       = 3abbca057f9c585569d04651747829a84771c0272ef282c6147361f589a12b1b
```

## 8. 会话票据密钥（salt = GYSIGN|sess|{handle}）

```
handle    = 9f86d081884c7d659a2feaa0
sess_secret = aab1c2d3e4f5061728394a5b6c7d8e9f00112233445566778899aabbccddeeff
salt      = GYSIGN|sess|9f86d081884c7d659a2feaa0
req_enc   = 7d314ef54a5938af1c181d85772e438aa5b7b2053b209dcd907621e829a44c2e
req_mac   = ce14a17c91b6a0a7c3f1e254973d4f9f07e5f430bda14c5c2d93f82180088453
res_enc   = 316f01d4cc0bf7f9d87e053c181055c0cb16a3c1f4aa56566bb80fb979671911
res_mac   = acb5d75f54597a46b35c5f5e799a7c0add33a705f0a827dc4ddd4156ff6e7550
```
## 9. 反向校验

解密明文还原结果：{"action":"verify","card_code":"GY-TEST-0001","device_hash":"d41d8cd98f00b204e9800998ecf8427e"}
与原文一致：YES