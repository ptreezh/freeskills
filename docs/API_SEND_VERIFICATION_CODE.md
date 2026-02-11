# FreeAgentSkills.com - 验证码发送 API 文档

## 概述

验证码发送 API 用于向用户邮箱发送6位数字验证码，用于无密码登录或邮箱验证。

## 端点

```
POST /api/send_verification_code.php
```

## 请求格式

### Headers

```
Content-Type: application/json
```

### Body (JSON)

```json
{
  "email": "user@example.com"
}
```

| 字段 | 类型 | 必填 | 说明 |
|------|------|------|------|
| email | string | 是 | 用户邮箱地址 |

## 响应格式

### 成功响应 (200 OK)

```json
{
  "success": true,
  "message": "验证码已发送",
  "expires_in": 600
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| success | boolean | 操作是否成功 |
| message | string | 响应消息 |
| expires_in | number | 验证码有效期（秒） |

**测试模式（SMTP未配置）：**
```json
{
  "success": true,
  "message": "验证码已生成（SMTP未配置，仅用于测试）",
  "expires_in": 600,
  "debug_code": "123456"
}
```

### 错误响应

#### 1. 邮箱格式错误 (400 Bad Request)

```json
{
  "success": false,
  "error": "error_invalid_email",
  "message": "邮箱格式不正确"
}
```

或者

```json
{
  "success": false,
  "error": "error_invalid_email",
  "message": "邮箱地址不能为空"
}
```

#### 2. 频率限制 (429 Too Many Requests)

```json
{
  "success": false,
  "error": "error_rate_limit",
  "message": "发送过于频繁，请在 60 秒后重试",
  "remaining_time": 60
}
```

#### 3. 每日限制 (429 Too Many Requests)

```json
{
  "success": false,
  "error": "error_daily_limit",
  "message": "今日发送次数已达上限，请明天再试"
}
```

#### 4. 发送失败 (400 Bad Request)

```json
{
  "success": false,
  "error": "error_send_failed",
  "message": "验证码发送失败，请稍后重试"
}
```

#### 5. 方法不允许 (405 Method Not Allowed)

```json
{
  "success": false,
  "error": "method_not_allowed",
  "message": "只接受 POST 请求"
}
```

## 限制规则

### 频率限制
- 同一邮箱 **60秒** 内只能发送1次验证码
- 超过限制返回 `error_rate_limit` 错误

### 每日限制
- 每个邮箱每天最多发送 **5次** 验证码
- 超过限制返回 `error_daily_limit` 错误

### 验证码有效期
- 验证码有效期为 **10分钟**（600秒）
- 过期后需重新获取

### 验证尝试次数
- 每个验证码最多尝试 **3次**
- 超过次数后验证码失效，需重新获取

## 使用示例

### cURL

```bash
curl -X POST http://localhost:8090/api/send_verification_code.php \
  -H "Content-Type: application/json" \
  -d '{"email":"user@example.com"}'
```

### JavaScript (Fetch)

```javascript
fetch('/api/send_verification_code.php', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    email: 'user@example.com'
  })
})
.then(response => response.json())
.then(data => {
  if (data.success) {
    console.log('验证码已发送，有效期：', data.expires_in, '秒');
  } else {
    console.error('发送失败：', data.message);
  }
});
```

### jQuery

```javascript
$.ajax({
  url: '/api/send_verification_code.php',
  type: 'POST',
  contentType: 'application/json',
  data: JSON.stringify({
    email: 'user@example.com'
  }),
  success: function(data) {
    if (data.success) {
      alert('验证码已发送到您的邮箱');
    } else {
      alert(data.message);
    }
  },
  error: function() {
    alert('请求失败，请稍后重试');
  }
});
```

### PHP

```php
$data = json_encode(['email' => 'user@example.com']);

$context = stream_context_create([
  'http' => [
    'method' => 'POST',
    'header' => "Content-Type: application/json\r\n",
    'content' => $data
  ]
]);

$response = file_get_contents('http://localhost:8090/api/send_verification_code.php', false, $context);
$result = json_decode($response, true);

if ($result['success']) {
  echo "验证码已发送\n";
} else {
  echo "错误：{$result['message']}\n";
}
```

## 数据存储

验证码数据存储在以下 JSON 文件中：

- `data/verification_codes.json` - 验证码存储
- `data/email_send_log.json` - 发送日志

### 数据结构

**verification_codes.json:**
```json
{
  "user@example.com": {
    "code": "123456",
    "created_at": "2026-02-11T00:00:00+00:00",
    "expires_at": "2026-02-11T00:10:00+00:00",
    "attempts": 0
  }
}
```

**email_send_log.json:**
```json
{
  "user@example.com": {
    "last_sent": "2026-02-11T00:00:00+00:00",
    "today_count": 2,
    "date": "2026-02-11"
  }
}
```

## 安全特性

1. **XSS 防护**: 使用 `htmlspecialchars()` 过滤邮箱输入
2. **邮箱验证**: 使用 PHP `filter_var()` 验证邮箱格式
3. **频率限制**: 防止暴力攻击和垃圾邮件
4. **每日限制**: 防止滥用
5. **密码学安全**: 使用 `random_int()` 生成验证码
6. **文件锁**: 使用文件锁防止并发写入冲突
7. **自动清理**: 自动清理过期的验证码

## 配置

在 `config.php` 中配置 SMTP 设置：

```php
define('MAIL_SMTP_HOST', 'smtp.gmail.com');
define('MAIL_SMTP_PORT', 587);
define('MAIL_SMTP_USERNAME', 'your-email@gmail.com');
define('MAIL_SMTP_PASSWORD', 'your-app-password');
define('MAIL_SMTP_ENCRYPTION', 'tls');
define('MAIL_FROM_ADDRESS', 'noreply@freeagentskills.com');
define('MAIL_FROM_NAME', 'FreeAgentSkills.com');
```

### 测试模式

如果未配置 SMTP，API 会进入测试模式：
- 不会发送真实邮件
- 在响应中包含 `debug_code` 字段显示验证码
- 适用于开发和测试环境

## 错误处理

所有错误都会记录到 `logs/php_errors.log` 文件中，包括：

- 邮箱验证失败
- 频率限制触发
- 每日限制触发
- SMTP 发送失败
- 文件读写错误

## 测试

运行测试脚本：

```bash
# 确保服务器正在运行
php -S localhost:8090 -t public public/router.php

# 在另一个终端运行测试
php test_api_send_code.php
# 或
php manual_test_send_code.php
```

## 相关 API

- **验证登录**: `POST /api/verify_login_code.php` - 使用验证码登录
- **邮箱检查**: `POST /api/check_email.php` - 检查邮箱是否已注册

## 更新日志

- **2026-02-11**: 创建验证码发送 API
  - 实现6位数字验证码生成
  - 添加频率限制（60秒）
  - 添加每日限制（5次）
  - 支持 SMTP 邮件发送
  - 支持测试模式（无 SMTP）
