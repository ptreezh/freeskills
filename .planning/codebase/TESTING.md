# FreeAgentSkills.com - Testing Guide

## Overview

FreeAgentSkills.com uses a hybrid testing approach:
- **PHPUnit** for PHP unit and integration tests
- **Playwright** for end-to-end browser tests

Test files are located in the `tests/` directory with separate subdirectories by test type.

## Test Directory Structure

```
tests/
├── unit/                      # PHPUnit unit tests
│   ├── SkillRankingTest.php
│   ├── TemplateEngineTest.php
│   ├── I18nTest.php
│   ├── Security/
│   │   ├── CsrfProtectionTest.php
│   │   ├── SessionManagerTest.php
│   │   └── ...
│   ├── Performance/
│   │   ├── PageLoadPerformanceTest.php
│   │   └── ...
│   └── ...
├── Integration/               # PHPUnit integration tests
│   ├── AuthenticationAPITest.php
│   ├── BookmarkAPITest.php
│   └── ...
├── E2E/                      # Playwright E2E tests
│   ├── authentication.spec.js
│   ├── skill-browsing.spec.js
│   └── ...
├── helpers/                   # Test helpers
│   ├── TestHelper.php
│   └── ApiTestHelper.php
├── data/                      # Test data (JSON files)
│   ├── skills.json
│   └── users.json
├── fixtures/                  # Test fixtures
├── global-setup.js            # Playwright global setup
├── global-teardown.js         # Playwright global teardown
└── README.md
```

## PHPUnit Tests

### Configuration

PHPUnit is configured via `phpunit.xml` at the project root:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/9.5/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         failOnRisky="true"
         failOnWarning="true">
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/unit</directory>
        </testsuite>
        <testsuite name="Integration">
            <directory>tests/Integration</directory>
        </testsuite>
    </testsuites>
    <coverage>
        <include>
            <directory suffix=".php">includes</directory>
        </include>
        <report>
            <html outputDirectory="coverage"/>
        </report>
    </coverage>
</phpunit>
```

### Running PHPUnit Tests

```bash
# Run all tests (unit + integration)
composer test
# Equivalent to: phpunit --testdox

# Run with coverage report
composer test-coverage
# Equivalent to: phpunit --coverage-html coverage

# Run specific test file
vendor/bin/phpunit tests/unit/SkillRankingTest.php

# Run specific testsuite
vendor/bin/phpunit --testsuite Unit
vendor/bin/phpunit --testsuite Integration

# Run with verbose output
vendor/bin/phpunit --verbose

# Run single test method
vendor/bin/phpunit --filter testCalculateRankingScore tests/unit/SkillRankingTest.php
```

### PHPUnit Test Example

```php
<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * SkillRanking 技能排名系统单元测试
 */
class SkillRankingTest extends TestCase
{
    private SkillRanking $skillRanking;
    private string $testDataDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testDataDir = __DIR__ . '/../../tests/data';
        
        if (!is_dir($this->testDataDir)) {
            mkdir($this->testDataDir, 0755, true);
        }
        
        $this->createTestIndexFile();
        $this->skillRanking = new SkillRanking(14);
    }

    protected function tearDown(): void
    {
        $indexFile = $this->testDataDir . '/skills_index.json';
        if (file_exists($indexFile)) {
            unlink($indexFile);
        }
        unset($this->skillRanking);
        parent::tearDown();
    }

    public function testCalculateRankingScoreForLocalSkill(): void
    {
        $skill = [
            'id' => 'test_skill_1',
            'name' => 'Test Skill',
            'downloads' => 100,
            'rating' => 4.5,
            'likes' => 50,
            'upload_date' => date('Y-m-d H:i:s', strtotime('-7 days')),
        ];

        $score = $this->skillRanking->calculateRankingScore($skill);
        
        // 40% downloads + 30% rating + 20% likes + 10% priority
        $expectedScore = min(100/100, 1) * 40  // downloads
                       + (4.5/5) * 30           // rating
                       + min(50/50, 1) * 20     // likes
                       + 10;                     // priority (within 14 days)
        
        $this->assertEquals(round($expectedScore, 2), $score);
    }
}
```

### Test Data Management

- Test data stored in `tests/data/` directory
- Use isolated test data files (not production `data/` files)
- Create test data in `setUp()`, clean up in `tearDown()`
- Use `tests/fixtures/` for reusable test fixtures

### PHPStan Static Analysis

```bash
# Run static analysis
composer analyze
# Equivalent to: phpstan analyse includes --level=7

# Run with higher strictness
vendor/bin/phpstan analyse includes --level=8
```

## Playwright E2E Tests

### Configuration

Playwright is configured via `package.json`:

```json
{
  "scripts": {
    "test": "playwright test",
    "test:ui": "playwright test --ui",
    "test:headed": "playwright test --headed",
    "e2e": "playwright test tests/homepage-walkthrough.test.js"
  },
  "dependencies": {
    "@playwright/test": "^1.57.0",
    "playwright": "^1.57.0"
  }
}
```

### Running Playwright Tests

```bash
# Install Playwright browsers (first time)
npx playwright install

# Run all E2E tests
npm test
# or
npx playwright test

# Run with UI mode (interactive)
npm run test:ui
# or
npx playwright test --ui

# Run with headed browser (visible)
npm run test:headed
# or
npx playwright test --headed

# Run specific test file
npx playwright test tests/E2E/authentication.spec.js

# Run specific test by name
npx playwright test -g "should be able to access login page"

# Run with HTML reporter
npx playwright test --reporter=html

# Run E2E walkthrough (defined in package.json)
npm run e2e
```

### Playwright Test Example

```javascript
const { test, expect } = require('@playwright/test');

/**
 * FreeAgentSkills.com - 用户认证流程 E2E 测试
 */
test.describe('用户认证流程', () => {
  test.use({ timeout: 60000 });

  test('应该能够访问登录页面', async ({ page }) => {
    // 访问首页
    await page.goto('/');
    await page.waitForTimeout(2000);

    // 查找登录按钮或链接
    const loginButton = await page.$('a[href*="login"], button:has-text("登录")');
    
    if (loginButton) {
      await loginButton.click();
      await page.waitForTimeout(1000);
    }

    // 页面应该加载成功
    expect(page.url()).toBeTruthy();
  });

  test('应该能够输入邮箱地址', async ({ page }) => {
    await page.goto('/');
    await page.waitForTimeout(2000);

    const emailInput = await page.$('input[type="email"], input[name="email"]');
    
    if (emailInput) {
      await emailInput.fill('test@example.com');
      const value = await emailInput.inputValue();
      expect(value).toBe('test@example.com');
    }
  });
});
```

### Global Setup & Teardown

```javascript
// tests/global-setup.js
const { chromium } = require('playwright');

async function globalSetup() {
  // Start PHP development server for tests
  // (Playwright tests can also use an already-running server on port 8090)
}

module.exports = globalSetup;
```

### Test Server

Playwright tests expect a running PHP server:

```bash
# Start PHP development server (port 8000)
php -S localhost:8000 -t public public/router.php

# Or use npm script
npm run start-server

# Playwright tests use port 8090 by default (configurable)
# Global setup starts server automatically if not running
```

## Test Patterns

### Unit Test Pattern

```php
// Test isolated functionality
public function testMethodDoesSomething(): void
{
    $input = 'test input';
    $result = $object->method($input);
    $this->assertEquals('expected', $result);
}
```

### Integration Test Pattern

```php
// Test API endpoints with actual HTTP calls
public function testApiEndpoint(): void
{
    $response = $this->makeRequest('POST', '/api/rating.php', [
        'skill_id' => 'test_skill',
        'rating' => 5
    ]);
    
    $this->assertEquals(200, $response['status']);
    $this->assertArrayHasKey('success', $response['body']);
}
```

### E2E Test Pattern

```javascript
// Test complete user flows
test('complete user registration flow', async ({ page }) => {
  // 1. Start at home page
  await page.goto('/');
  
  // 2. Navigate to registration
  await page.click('a:has-text("Register")');
  
  // 3. Fill form
  await page.fill('input[name="email"]', 'test@example.com');
  await page.fill('input[name="password"]', 'password123');
  
  // 4. Submit
  await page.click('button[type="submit"]');
  
  // 5. Verify result
  await expect(page.locator('.success-message')).toBeVisible();
});
```

## Test Helpers

### PHP Test Helper

```php
// tests/helpers/TestHelper.php
namespace Tests\Helpers;

class TestHelper
{
    public static function createTestUser(): string
    {
        // Create test user in tests/data/users.json
    }
    
    public static function createTestSkill(): string
    {
        // Create test skill in tests/data/skills.json
    }
    
    public static function cleanup(): void
    {
        // Remove test data
    }
}
```

### API Test Helper

```php
// tests/helpers/ApiTestHelper.php
class ApiTestHelper
{
    public function makeRequest(string $method, string $endpoint, array $data = []): array
    {
        // Make HTTP request to API endpoint
    }
}
```

## Coverage Goals

| Test Type | Coverage Target |
|-----------|----------------|
| Unit Tests | 90% |
| Integration Tests | 85% |
| E2E Tests | 100% critical paths |

## Continuous Integration

Tests can be run in CI environment:

```bash
# Install dependencies
composer install --no-dev
npm install

# Run PHPUnit tests
composer test

# Run Playwright tests
npx playwright test

# Generate coverage report
composer test-coverage
```

## Troubleshooting

### Common Issues

1. **Port already in use**: Change server port in `package.json` or kill existing processes
2. **Test data pollution**: Run cleanup before tests, use isolated test data
3. **Permission issues**: Ensure `tests/data/`, `tests/cache/` are writable
4. **Playwright browser not found**: Run `npx playwright install`

### Log Files

- **PHP Errors**: `logs/php_errors.log`
- **Test Logs**: `logs/test.log`
- **Playwright Report**: `playwright-report/`
- **Coverage Report**: `coverage/`
