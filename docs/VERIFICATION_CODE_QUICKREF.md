# VerificationCode 类快速参考

## 基本使用

```php
// 初始化
require_once __DIR__ . '/includes/verification_code.php';
$vc = new VerificationCode();

// 发送验证码（推荐）
$result = $vc->sendVerificationCode('user@example.com');
if ($result['success']) {
    echo $result['message'];  // "验证码已发送到您的邮箱"
}

// 验证验证码
$result = $vc->verifyCode('user@example.com', '123456');
if ($result['success']) {
    echo "验证成功，可以登录";
} else {
    echo $result['message'];  // "验证码错误，还可尝试 2 次"
}
```

## 方法清单

| 方法 | 用途 | 返回值 |
|------|------|--------|
| `sendVerificationCode($email)` | **完整发送流程** | `['success' => bool, 'message' => string]` |
| `verifyCode($email, $code)` | **验证验证码** | `['success' => bool, 'message' => string]` |
| `generateCode()` | 生成6位验证码 | `string` (如 "123456") |
| `saveCode($email, $code)` | 保存验证码 | `bool` |
| `canSend($email)` | 检查发送限制 | `['can_send' => bool, 'message' => string]` |
| `sendCode($email, $code)` | 发送邮件 | `['success' => bool, 'message' => string]` |
| `recordSend($email)` | 记录发送日志 | `bool` |
| `cleanup()` | 清理过期验证码 | `int` (清理数量) |

## 限制配置

| 常量 | 值 | 说明 |
|------|-----|------|
| `CODE_LENGTH` | 6 | 验证码长度（位） |
| `CODE_EXPIRY` | 600 | 有效期（10分钟） |
| `MAX_ATTEMPTS` | 3 | 最大尝试次数 |
| `RATE_LIMIT` | 60 | 频率限制（60秒） |
| `DAILY_LIMIT` | 5 | 每日限制（5次） |

## 文件位置

| 文件 | 路径 | 用途 |
|------|------|------|
| 核心类 | `includes/verification_code.php` | VerificationCode 类 |
| 验证码数据 | `data/verification_codes.json` | 验证码存储 |
| 发送日志 | `data/email_send_log.json` | 发送记录 |
| 单元测试 | `test_verification_code.php` | 功能测试 |
| 集成测试 | `test_verification_integration.php` | 场景测试 |

## API 集成示例

```php
// public/api/send_verification_code.php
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
header('Content-Type: application/json');

$email = $_POST['email'] ?? '';
$code = $_POST['code'] ?? '';

if (empty($email) || empty($code)) {
    echo json_encode(['success' => false, 'message' => '参数不完整']);
    exit;
}

$vc = new VerificationCode();
$result = $vc->verifyCode($email, $code);

if ($result['success']) {
    // 创建会话，登录成功
    $_SESSION['user_email'] = $email;
}

echo json_encode($result);
```

## 错误处理

| 场景 | 返回消息 |
|------|----------|
| 发送过快 | "发送过于频繁，请在 60 秒后重试" |
| 达到每日限制 | "今日发送次数已达上限，请明天再试" |
| 验证码错误 | "验证码错误，还可尝试 2 次" |
| 尝试次数过多 | "验证码尝试次数过多，请重新获取" |
| 验证码过期 | "验证码已过期，请重新获取" |
| 验证码不存在 | "验证码不存在或已过期" |

## 测试命令

```bash
# 单元测试
php test_verification_code.php

# 集成测试
php test_verification_integration.php

# 语法检查
php -l includes/verification_code.php
```

## 常见问题

**Q: SMTP 未配置时能测试吗？**
A: 可以。未配置 SMTP 时，验证码在返回结果的 `debug_code` 字段中。

**Q: 如何修改验证码有效期？**
A: 修改 `VerificationCode::CODE_EXPIRY` 常量（单位：秒）。

**Q: 如何修改发送限制？**
A: 修改 `RATE_LIMIT`（频率限制）或 `DAILY_LIMIT`（每日限制）常量。

**Q: 验证码是明文存储的吗？**
A: 是的，方便调试。生产环境建议改为 hash 存储。

**Q: 支持并发吗？**
A: 支持，使用 `flock()` 文件锁保证数据一致性。
