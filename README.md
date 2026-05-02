# CodeBuddy Skills Security

安全改进项目，为 CodeBuddy Skills 应用程序提供全面的会话管理和 SSL/TLS 证书验证。

## 概述

本项目解决了 CodeBuddy Skills 应用程序中识别的两个高严重级别安全漏洞：

1. **SSL/TLS 验证禁用**: 为 GitHub API 请求启用 SSL 证书验证
2. **弱会话/匿名 ID 生成**: 使用加密安全的方法生成会话 ID

## 功能

### 配置管理
- 环境检测（production/development/testing）
- 可配置的会话参数
- CA 证书包配置
- SSL 验证控制

### 会话管理
- 加密安全的会话 ID 生成（使用 `random_bytes()`）
- 会话过期检查和自动清理
- 会话 ID 定期重新生成（防止会话固定）
- 安全的 Cookie 配置（HttpOnly、Secure、SameSite）
- 支持认证和匿名用户

### SSL/TLS 验证
- cURL 请求的自动 SSL 配置
- 可配置的 CA 证书包路径
- 开发环境 SSL 验证控制
- SSL 连接日志记录

### 安全日志
- SSL 连接事件记录
- 会话事件记录（创建、销毁、过期、重新生成）
- 可疑活动告警
- JSON 格式日志输出

## 安装

### 要求

- PHP >= 7.4
- Composer
- cURL 扩展
- OpenSSL 扩展

### 步骤

1. 克隆仓库：
   ```bash
   git clone <repository-url>
   cd freeagentskills
   ```

2. 安装依赖：
   ```bash
   composer install
   ```

3. 配置环境变量：
   ```bash
   cp .env.example .env
   # 编辑 .env 文件
   ```

4. 配置 CA 证书包：
   ```bash
   curl -o cacert.pem https://curl.se/ca/cacert.pem
   ```

5. 更新 `.env` 中的 CA 证书路径：
   ```env
   CA_CERT_PATH=/path/to/cacert.pem
   ```

## 配置

### 环境变量

| 变量 | 默认值 | 说明 |
|-----|--------|------|
| APP_ENV | production | 应用程序环境（production/development/testing） |
| SESSION_TIMEOUT | 3600 | 会话超时时间（秒） |
| SESSION_COOKIE_LIFETIME | 86400 | 会话 Cookie 生命周期（秒） |
| SESSION_REGENERATE_INTERVAL | 600 | 会话 ID 重新生成间隔（秒） |
| CA_CERT_PATH | null | CA 证书包路径 |
| DISABLE_SSL_IN_DEV | false | 是否在开发环境禁用 SSL 验证 |

### 会话配置

会话配置在应用程序启动时自动设置：

- `session.cookie_secure`: 根据 HTTPS 连接自动设置
- `session.cookie_httponly`: 始终设置为 `1`
- `session.use_strict_mode`: 始终设置为 `1`
- `session.cookie_samesite`: 始终设置为 `Strict`
- `session.gc_maxlifetime`: 从 `SESSION_COOKIE_LIFETIME` 配置
- `session.use_only_cookies`: 始终设置为 `1`

## 使用

### 使用 SecurityConfig

```php
use CodeBuddy\Skills\Config\SecurityConfig;

$config = new SecurityConfig();

// 检查环境
if ($config->isProduction()) {
    echo "Running in production mode";
}

// 检查 SSL 连接
if ($config->isSecureConnection()) {
    echo "HTTPS enabled";
}

// 获取配置
$timeout = $config->getSessionTimeout();
$lifetime = $config->getSessionCookieLifetime();
```

### 使用 SessionManager

```php
use CodeBuddy\Skills\Config\SecurityConfig;
use CodeBuddy\Skills\Security\SessionIdGenerator;
use CodeBuddy\Skills\Security\SessionManager;

// 初始化
$config = new SecurityConfig();
$idGenerator = new SessionIdGenerator();
$sessionManager = new SessionManager($config, $idGenerator, $logger);

// 启动会话
$sessionManager->startSession();

// 检查认证
if ($sessionManager->isAuthenticated()) {
    $userId = $sessionManager->getCurrentUserId();
    echo "User ID: " . $userId;
} else {
    echo "Not authenticated";
}
```

### 使用 SessionIdGenerator

```php
use CodeBuddy\Skills\Security\SessionIdGenerator;

$generator = new SessionIdGenerator();

// 生成匿名会话 ID
$anonymousId = $generator->generateAnonymousId();
// 输出: anon_1a2b3c4d5e6f7g8h9i0j1k2l3m4n5o

// 生成会话 ID
$sessionId = $generator->generateSessionId();
// 输出: 1a2b3c4d5e6f7g8h9i0j1k2l3m4n5o6p7q8r9s0t1u2v3w4x5y6z7a8b9c

// 验证会话 ID
if ($generator->isValidAnonymousId($anonymousId)) {
    echo "Valid anonymous ID";
}
```

### 使用 SSLCertificateValidator

```php
use CodeBuddy\Skills\Config\SecurityConfig;
use CodeBuddy\Skills\Security\SSLCertificateValidator;

// 初始化
$config = new SecurityConfig();
$validator = new SSLCertificateValidator($config);

// 配置 cURL 资源
$ch = curl_init('https://api.github.com');
$validator->configureCurlResource($ch);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

// 执行请求
$response = curl_exec($ch);
curl_close($ch);
```

### 使用 SecurityLogger

```php
use CodeBuddy\Skills\Security\SecurityLogger;

$logger = new SecurityLogger();

// 记录 SSL 连接
$logger->logSSLConnection('https://api.github.com', true);

// 记录会话事件
$logger->logSessionEvent('session_started', ['user_id' => 'user_123']);

// 记录可疑活动
$logger->logSuspiciousActivity('invalid_session_id', ['provided_id' => 'malicious']);
```

## 测试

### 运行单元测试

```bash
# 运行所有测试
composer test

# 运行特定测试文件
php vendor/bin/phpunit tests/Unit/Config/SecurityConfigTest.php

# 运行特定测试方法
php vendor/bin/phpunit --filter testDetectsEnvironmentFromEnvVar
```

### 运行集成测试

```bash
# 运行所有集成测试
php vendor/bin/phpunit --testsuite Integration
```

### 生成代码覆盖率报告

```bash
composer test-coverage

# 报告将生成在 coverage/ 目录
```

### 静态分析

```bash
composer analyze
```

## 集成

### GitHub Skills Fetcher

`includes/github_skills_fetcher.php` 已修改以使用 SSLCertificateValidator：

```php
$fetcher = new GithubSkillsFetcher('your-github-token');
$fetcher->fetchAndIntegratePopularSkills(30);
```

SSL 验证现在自动启用，会记录所有 SSL 连接事件。

### Bookmark API

`public/api/bookmark.php` 已修改以使用 SessionManager：

- 自动启动安全会话
- 为匿名用户生成加密安全的会话 ID
- 验证会话 ID 格式
- 设置安全的 Cookie 属性
- 记录所有会话事件

## 安全最佳实践

本项目实现了以下安全最佳实践：

1. **加密安全的随机数生成**: 使用 `random_bytes()` 而不是 `uniqid()`
2. **SSL/TLS 验证**: 所有外部 API 请求都验证 SSL 证书
3. **会话固定防护**: 定期重新生成会话 ID
4. **Cookie 安全**: 设置 HttpOnly、Secure 和 SameSite 标志
5. **会话过期**: 自动清理过期会话
6. **安全日志**: 记录所有安全相关事件
7. **环境隔离**: 开发和生产环境有不同的配置选项

## 部署

详细的部署说明请参阅 [DEPLOYMENT.md](DEPLOYMENT.md)。

## 故障排除

### SSL 验证失败

如果 GitHub API 请求失败：

1. 确保 CA 证书包已下载
2. 验证 `CA_CERT_PATH` 配置正确
3. 检查证书文件权限
4. 在开发环境设置 `DISABLE_SSL_IN_DEV=true` 用于测试

### 会话问题

如果会话不工作：

1. 检查 `session.save_path` 目录权限
2. 确保浏览器接受 Cookie
3. 验证 HTTPS 配置（如果使用 Secure 标志）
4. 检查会话配置参数

## 许可证

本项目是 CodeBuddy Skills 应用程序的一部分。

## 贡献

欢迎贡献！请遵循以下步骤：

1. Fork 本仓库
2. 创建功能分支 (`git checkout -b feature/AmazingFeature`)
3. 提交更改 (`git commit -m 'Add some AmazingFeature'`)
4. 推送到分支 (`git push origin feature/AmazingFeature`)
5. 开启 Pull Request

## 支持

如有问题或需要帮助，请：
1. 查看 [DEPLOYMENT.md](DEPLOYMENT.md) 故障排除部分
2. 检查 `logs/security.log` 文件
3. 查看 PHP 错误日志
4. 联系技术支持团队

## 更新日志

### 版本 1.0.0 (2026-01-23)

#### 新增功能
- 实现了 SecurityConfig 配置管理类
- 实现了 SecurityLogger 日志记录类
- 实现了 SessionIdGenerator 会话 ID 生成类
- 实现了 SessionManager 会话管理类
- 实现了 SSLCertificateValidator SSL 验证类
- 集成了 SSLCertificateValidator 到 GitHub Skills Fetcher
- 集成了 SessionManager 到 Bookmark API

#### 安全改进
- 启用了 GitHub API 请求的 SSL/TLS 证书验证
- 使用 `random_bytes()` 生成加密安全的会话 ID
- 实现了会话过期检查和自动清理
- 实现了会话 ID 定期重新生成
- 配置了安全的 Cookie 属性（HttpOnly、Secure、SameSite）
- 添加了全面的安全日志记录

#### 测试
- 添加了 60+ 个单元测试
- 添加了集成测试
- 实现了 90% 以上的测试覆盖率

#### 文档
- 创建了完整的部署文档
- 创建了 API 使用示例
- 创建了故障排除指南
