# FreeAgentSkills.com 测试目录

## 目录结构

```
tests/
├── data/                    # 测试数据目录
│   ├── skills.json         # 测试技能数据
│   ├── users.json          # 测试用户数据
│   ├── comments/           # 测试评论数据
│   └── config/             # 测试配置文件
├── uploads/                 # 测试上传文件
│   └── skills/             # 测试技能包
├── cache/                   # 测试缓存
│   ├── templates/          # 模板缓存
│   └── sessions/           # 会话缓存
├── unit/                    # 单元测试
│   ├── Config/             # 配置类测试
│   ├── Security/           # 安全组件测试
│   └── ...                 # 其他单元测试
├── Integration/             # 集成测试
│   ├── BookmarkAPITest.php
│   ├── GitHubSkillsFetcherTest.php
│   └── ...                 # 其他集成测试
├── E2E/                     # E2E 测试
│   └── ...                 # Playwright 测试
├── fixtures/                # 测试夹具
│   ├── skills/             # 技能测试夹具
│   └── users/              # 用户测试夹具
├── helpers/                 # 测试辅助函数
│   └── TestHelper.php
├── global-setup.js          # Playwright 全局设置
├── global-teardown.js       # Playwright 全局清理
└── README.md                # 本文件
```

## 测试数据管理

### 测试数据目录 (tests/data/)

测试数据目录包含独立的 JSON 文件，用于存储测试期间的数据：

- **skills.json**: 测试技能数据
- **users.json**: 测试用户数据
- **comments/**: 测试评论数据
- **config/**: 测试配置文件

### 测试上传目录 (tests/uploads/)

用于存储测试期间上传的文件：

- **skills/**: 测试技能包上传

### 测试缓存目录 (tests/cache/)

用于存储测试期间的缓存文件：

- **templates/**: 模板缓存
- **sessions/**: 会话缓存

## 测试夹具 (fixtures/)

测试夹具是预定义的测试数据，用于快速设置测试场景：

### 技能夹具 (fixtures/skills/)

- `valid_skill.zip`: 有效的技能包
- `invalid_skill.zip`: 无效的技能包
- `malicious_skill.zip`: 恶意技能包（用于安全测试）

### 用户夹具 (fixtures/users/)

- `test_user.json`: 测试用户数据
- `admin_user.json`: 管理员用户数据

## 测试辅助函数 (helpers/)

### TestHelper.php

提供通用的测试辅助函数：

```php
use Tests\Helpers\TestHelper;

// 创建测试用户
$userId = TestHelper::createTestUser();

// 创建测试技能
$skillId = TestHelper::createTestSkill();

// 清理测试数据
TestHelper::cleanup();
```

## 运行测试

### PHPUnit 测试

```bash
# 运行所有测试
composer test

# 运行单元测试
composer test-unit

# 运行集成测试
composer test-integration

# 运行特定测试
php vendor/bin/phpunit tests/Unit/Config/SecurityConfigTest.php
```

### Playwright 测试

```bash
# 运行所有 E2E 测试
npx playwright test

# 运行特定测试
npx playwright test tests/E2E/homepage.spec.js

# 运行并生成报告
npx playwright test --reporter=html
```

## 测试环境设置

1. 复制测试环境配置：
   ```bash
   cp .env.testing.example .env.testing
   ```

2. 创建测试数据目录：
   ```bash
   mkdir -p tests/data tests/uploads tests/cache
   ```

3. 设置目录权限：
   ```bash
   chmod -R 755 tests/data tests/uploads tests/cache
   ```

## 测试清理

测试完成后，运行清理脚本：

```bash
# PHP 清理
php tests/cleanup.php

# 或手动清理
rm -rf tests/data/* tests/uploads/* tests/cache/*
```

## 测试最佳实践

1. **隔离性**: 每个测试应该独立运行，不依赖其他测试
2. **可重复性**: 测试应该产生一致的结果
3. **快速**: 测试应该快速执行
4. **清晰**: 测试应该清晰表达意图
5. **完整**: 测试应该覆盖所有主要场景

## 测试覆盖率目标

- **单元测试**: 90% 覆盖率
- **集成测试**: 85% 覆盖率
- **E2E 测试**: 关键路径 100% 覆盖

## 故障排除

### 常见问题

1. **测试数据污染**: 运行清理脚本后重试
2. **权限问题**: 检查目录权限设置
3. **端口占用**: 更改测试服务器端口
4. **依赖缺失**: 运行 `composer install` 和 `npm install`

### 日志文件

- **测试日志**: `logs/test.log`
- **安全日志**: `logs/test-security.log`
- **Playwright 日志**: `playwright-report/`
