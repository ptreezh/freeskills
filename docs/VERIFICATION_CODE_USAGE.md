# VerificationCode 类使用文档

## 概述

`VerificationCode` 类提供了完整的验证码生成、存储、验证和邮件发送功能，支持频率限制、每日限制和过期处理。

## 核心功能

### 1. 生成验证码

```php
$vc = new VerificationCode();
$code = $vc->generateCode();  // 生成6位随机数字，如 "123456"
```

### 2. 发送验证码（完整流程）

```php
$result = $vc->sendVerificationCode('user@example.com');

// 返回格式：
// [
//     'success' => true,
//     'message' => '验证码已发送到您的邮箱',
//     'debug_code' => '123456'  // 仅在SMTP未配置时存在
// ]
```

**完整流程包括：**
1. 检查频率限制（60秒）
2. 检查每日限制（5次）
3. 生成验证码
4. 保存到文件
5. 发送邮件
6. 记录发送日志
7. 清理过期验证码

### 3. 验证验证码

```php
$result = $vc->verifyCode('user@example.com', '123456');

// 返回格式：
// [
//     'success' => true,
//     'message' => '验证码验证成功'
// ]
```

**验证规则：**
- 验证码正确：验证成功，删除验证码
- 验证码错误：尝试次数+1，返回剩余次数
- 过期：自动删除，提示重新获取
- 尝试次数过多：自动删除，提示重新获取

### 4. 检查是否可发送

```php
$canSend = $vc->canSend('user@example.com');

// 返回格式：
// [
//     'can_send' => true,
//     'message' => '可以发送验证码'
// ]
// 或
// [
//     'can_send' => false,
//     'message' => '发送过于频繁，请在 45 秒后重试',
//     'remaining_time' => 45
// ]
```

### 5. 手动记录发送

```php
$vc->recordSend('user@example.com');
```

### 6. 清理过期验证码

```php
$cleanedCount = $vc->cleanup();  // 返回清理的数量
```

## 配置常量

在 `VerificationCode` 类中定义的常量：

```php
const CODE_LENGTH = 6;          // 验证码长度
const CODE_EXPIRY = 600;        // 有效期：10分钟（秒）
const MAX_ATTEMPTS = 3;         // 最大尝试次数
const RATE_LIMIT = 60;          // 频率限制：60秒
const DAILY_LIMIT = 5;          // 每日限制：5次
```

## 数据文件

### verification_codes.json

存储验证码数据：

```json
{
  "user@email.com": {
    "code": "123456",
    "created_at": "2026-02-10T10:30:00Z",
    "expires_at": "2026-02-10T10:40:00Z",
    "attempts": 0
  }
}
```

### email_send_log.json

存储发送日志：

```json
{
  "user@email.com": {
    "last_sent": "2026-02-10T10:30:00Z",
    "today_count": 2,
    "date": "2026-02-10"
  }
}
```

## 集成示例

### 示例1：API 端点

```php
// public/api/send_verification_code.php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/verification_code.php';

header('Content-Type: application/json');

$email = $_POST['email'] ?? '';

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => '邮箱不能为空']);
    exit;
}

$vc = new VerificationCode();
$result = $vc->sendVerificationCode($email);

echo json_encode($result);
```

```php
// public/api/verify_code.php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/verification_code.php';

header('Content-Type: application/json');

$email = $_POST['email'] ?? '';
$code = $_POST['code'] ?? '';

if (empty($email) || empty($code)) {
    echo json_encode(['success' => false, 'message' => '邮箱和验证码不能为空']);
    exit;
}

$vc = new VerificationCode();
$result = $vc->verifyCode($email, $code);

if ($result['success']) {
    // 验证成功，创建用户会话
    // 登录逻辑...
}

echo json_encode($result);
```

### 示例2：定时任务

```php
// includes/cron_cleanup_codes.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/verification_code.php';

$vc = new VerificationCode();
$count = $vc->cleanup();

error_log("[Cleanup] Cleaned {$count} expired verification codes");
```

## 安全性

1. **密码学安全**：使用 `random_int()` 而非 `rand()`
2. **文件锁**：使用 `flock()` 实现并发控制
3. **频率限制**：防止暴力破解和滥发
4. **自动清理**：过期验证码自动删除
5. **尝试限制**：防止暴力破解

## 邮件配置

验证码发送依赖 `config.php` 中的邮件配置：

```php
define('MAIL_SMTP_HOST', 'smtp.gmail.com');
define('MAIL_SMTP_PORT', 587);
define('MAIL_SMTP_USERNAME', 'your-email@gmail.com');
define('MAIL_SMTP_PASSWORD', 'your-app-password');
define('MAIL_SMTP_ENCRYPTION', 'tls');
define('MAIL_FROM_ADDRESS', 'noreply@freeagentskills.com');
define('MAIL_FROM_NAME', 'FreeAgentSkills.com');
```

## 测试

运行单元测试：

```bash
php test_verification_code.php
```

运行集成测试：

```bash
php test_verification_integration.php
```

## 注意事项

1. **验证码明文存储**：当前实现是明文存储，方便调试。生产环境建议使用 hash 存储。
2. **SMTP配置**：未配置 SMTP 时，验证码会在返回结果的 `debug_code` 字段中（仅用于测试）。
3. **时区**：所有时间使用 UTC 时区（在 config.php 中设置）。
4. **文件权限**：确保 `data/` 目录可写（0755）。

## 后续优化建议

1. 使用 Redis 替代 JSON 文件存储（更好的性能）
2. 验证码使用 hash 存储（提高安全性）
3. 支持短信验证码
4. 添加图形验证码防止机器人
5. 添加 IP 级别的频率限制
