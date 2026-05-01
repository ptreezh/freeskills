# FreeAgentSkills.com - Coding Conventions

## PHP Coding Standards

### PHP Version & Compatibility
- **Minimum Version**: PHP 7.4 (PHP 8.2 in Docker)
- **Strict Typing**: Use `declare(strict_types=1);` in test files
- **Tags**: Always use full `<?php` opening tags (no short tags)

### Naming Conventions

| Element | Convention | Examples |
|---------|-------------|---------|
| Classes | PascalCase | `SkillRanking`, `ErrorHandler`, `I18n` |
| Methods | camelCase | `detectLanguage()`, `calculateRankingScore()` |
| Properties | camelCase with $ prefix | `$language`, `$translations`, `$priorityPeriod` |
| Constants | UPPER_SNAKE_CASE | `APP_NAME`, `DEFAULT_LANGUAGE`, `CACHE_TTL` |
| Files (classes) | PascalCase or snake_case | `error_handler.php`, `SkillRankingTest.php` |
| Functions | snake_case or camelCase | `t()` (i18n), `json_encode()` |
| Configuration keys | UPPER_SNAKE_CASE | `TEMPLATE_ENGINE`, `MAX_FILE_SIZE` |

### Code Style

```php
<?php
// File: includes/utils/error_handler.php

/**
 * ErrorHandler - Central error handling system
 * Integrates ErrorLogger and ErrorFormatter
 * SOLID Principle: Single Responsibility - coordinates error handling flow
 */
class ErrorHandler
{
    private ErrorLogger $logger;
    private ErrorFormatter $formatter;
    private ?array $lastFormattedError = null;

    /**
     * Constructor
     * @param ErrorLogger $logger Error logger instance
     * @param ErrorFormatter $formatter Error formatter instance
     */
    public function __construct(ErrorLogger $logger, ErrorFormatter $formatter)
    {
        $this->logger = $logger;
        $this->formatter = $formatter;
    }

    /**
     * Handle a Throwable (Exception or Error) or AppError
     * @param Throwable|AppError $errorOrThrowable The error to handle
     * @return void
     */
    public function handle($errorOrThrowable): void
    {
        $error = $this->convertToAppError($errorOrThrowable);
        $context = $this->buildContextFromError($errorOrThrowable);
        $this->logger->log($error, $context);
        $this->lastFormattedError = $this->formatter->format($error);
    }
}
```

### Documentation Standards

- Use PHPDoc blocks for classes, methods, and properties
- Include `@param`, `@return`, `@throws` where applicable
- Use Chinese or English comments consistently per file
- Document complex algorithms (e.g., ranking formulas)

```php
/**
 * Calculate ranking score for a skill
 * New skills get priority for first 14 days
 * Also handles GitHub skills with different metrics
 */
public function calculateRankingScore($skill)
{
    // Check if this is a GitHub skill
    $isGithubSkill = isset($skill['is_github_skill']) && $skill['is_github_skill'];
    // ...
}
```

### Configuration Pattern

```php
// config.php - Define constants for configuration
define('APP_NAME', 'FreeAgentSkills.com');
define('APP_VERSION', '1.0.0');
define('CACHE_ENABLED', true);
define('CACHE_TTL', 3600); // 60 minutes

// Environment-specific overrides in config.env.php
if (!defined('GITHUB_CLIENT_ID')) {
    define('GITHUB_CLIENT_ID', getenv('GITHUB_CLIENT_ID') ?: '');
}
```

### JSON Data Storage

- All JSON files use `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE`
- Data files stored in `data/` directory
- Cache files stored in `cache/` directory

```php
// Reading JSON
$data = json_decode(file_get_contents($filePath), true);

// Writing JSON
file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
```

### Error Handling Pattern

```php
// Centralized error handling via ErrorHandler class
// - ErrorLogger: logs to logs/php_errors.log
// - ErrorFormatter: formats for display
// - AppError: structured error with code, severity, type

try {
    // operation
} catch (InvalidArgumentException $e) {
    $error = new AppError($e->getMessage(), 'ERR-001', ErrorSeverity::WARNING, ErrorType::VALIDATION);
    $handler->handleAppError($error);
}
```

### Template Engine

- **Current Engine**: `native` (configured in `config.php`)
- **Syntax**: Twig-like `{{ variable }}` in templates
- **Template Directory**: `templates/`
- **Cache Directory**: `cache/templates/`

```php
// In templates (native PHP mode)
echo $variable; // Direct variable access
echo t('app.name'); // Internationalization function
```

### Internationalization (i18n)

```php
// Initialize global i18n instance
global $i18n;
$i18n = new I18n();

// In templates
<h1><?php echo t('app.name'); ?></h1>
<p><?php echo t('welcome.message', ['name' => $username]); ?></p>

// Translation files: locales/{lang}/messages.json
// Supports dot notation: 'app.name' => 'FreeAgentSkills.com'
```

### File Organization

```
includes/
├── utils/           # Utility classes (i18n, error_handler, cache_manager)
├── auth/            # Authentication (auth, session_manager, email)
├── recommendation/   # Ranking, GitHub fetcher
├── validation/       # Skill validators
├── security/         # Security validators and scanners
├── personalization/  # Recommendation engines
└── models/          # Data models (error, user, skill)
```

### Backward Compatibility Pattern

```php
<?php
/**
 * 兼容性别名文件 - 目录整理后保留向后兼容
 * 原文件已移动到 auth/ 子目录
 */
require_once __DIR__ . '/auth/auth.php';
```

### Security Practices

- CSRF token validation on forms
- Rate limiting on API endpoints
- Input validation via `skill_validator.php`
- Output escaping in templates
- Session security: `HttpOnly`, `Secure` flags
- File upload validation (type, size)

### Language Support

- **Supported Languages**: `en`, `zh`, `ja`, `ko`
- **Default Language**: `en`
- **Detection Order**: URL param `?lang=xx` → Session → Accept-Language header

## JavaScript Conventions (Playwright Tests)

### File Structure

```javascript
const { test, expect } = require('@playwright/test');

/**
 * FreeAgentSkills.com - Feature E2E Test
 */
test.describe('Feature Name', () => {
  test.use({ timeout: 60000 });

  test('should do something', async ({ page }) => {
    await page.goto('/');
    await page.waitForTimeout(2000);
    // ...
  });
});
```

### Naming Conventions

| Element | Convention | Examples |
|---------|-------------|---------|
| Test files | kebab-case | `authentication.spec.js`, `skill-browsing.spec.js` |
| Test descriptions | Sentence case | `'should be able to access login page'` |
| Variables | camelCase | `emailInput`, `submitButton` |

### Selector Strategy

```javascript
// Prefer specific selectors
const loginButton = await page.$('a[href*="login"]');
const emailInput = await page.$('input[type="email"]');
const submitButton = await page.$('button[type="submit"]');

// Fallback with multiple options
const button = await page.$('button:has-text("登录"), button:has-text("Login")');
```
