<?php
// FreeAgentSkills.com - Configuration File
// Main configuration with i18n and template support

// Load environment configuration if available
$envConfigFile = __DIR__ . '/config.env.php';
if (file_exists($envConfigFile)) {
    require_once $envConfigFile;
}

// Basic Configuration
define('APP_NAME', 'FreeAgentSkills.com');
define('APP_VERSION', '1.0.0');
define('APP_ROOT', __DIR__);
define('APP_URL', getenv('APP_URL') ?: 'http://localhost:8000'); // Changed to 8000 for consistency

// Default Language (English as primary)
define('DEFAULT_LANGUAGE', 'en');
define('SUPPORTED_LANGUAGES', ['en', 'zh', 'ja', 'ko']);

// Template Configuration
define('TEMPLATE_ENGINE', 'native'); // Options: twig, smarty, blade, native
define('TEMPLATE_DIR', __DIR__ . '/templates/');
define('TEMPLATE_CACHE_DIR', __DIR__ . '/cache/templates/');
define('TEMPLATE_AUTO_RELOAD', false); // Set to false in production for better performance

// File Upload Configuration
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB
define('ALLOWED_FILE_TYPES', ['application/zip', 'application/x-zip-compressed']);
define('UPLOAD_DIR', __DIR__ . '/uploads/skills/');

// Security Configuration
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour
define('RATE_LIMIT_WINDOW', 300); // 5 minutes
define('MAX_REQUESTS_PER_WINDOW', 100);

// Cache Configuration
define('CACHE_ENABLED', true);
define('CACHE_TTL', 3600); // 60 minutes
define('CACHE_DIR', __DIR__ . '/cache/');
define('OPCACHE_ENABLED', true);
define('SKILLS_CACHE_FILE', __DIR__ . '/cache/skills.cache.json');
define('RANKING_CACHE_FILE', __DIR__ . '/cache/ranking.cache.json');

// Pagination Configuration
define('PAGINATION_LIMIT', 20);
define('SEARCH_RESULTS_LIMIT', 50);

// OAuth Configuration (with fallback to env vars or defaults)
if (!defined('GITHUB_CLIENT_ID')) {
    define('GITHUB_CLIENT_ID', getenv('GITHUB_CLIENT_ID') ?: '');
}
if (!defined('GITHUB_CLIENT_SECRET')) {
    define('GITHUB_CLIENT_SECRET', getenv('GITHUB_CLIENT_SECRET') ?: '');
}
if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
}
if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
}

// Email Configuration (with fallback to env vars or defaults)
// For testing with mock OAuth
define('MOCK_OAUTH_ENABLED', true); // Set to false for real OAuth
if (!defined('MAIL_SMTP_HOST')) {
    define('MAIL_SMTP_HOST', getenv('MAIL_SMTP_HOST') ?: 'smtp.gmail.com');
}
if (!defined('MAIL_SMTP_PORT')) {
    define('MAIL_SMTP_PORT', (int)(getenv('MAIL_SMTP_PORT') ?: 587));
}
if (!defined('MAIL_SMTP_USERNAME')) {
    define('MAIL_SMTP_USERNAME', getenv('MAIL_SMTP_USERNAME') ?: '');
}
if (!defined('MAIL_SMTP_PASSWORD')) {
    define('MAIL_SMTP_PASSWORD', getenv('MAIL_SMTP_PASSWORD') ?: '');
}
if (!defined('MAIL_SMTP_ENCRYPTION')) {
    define('MAIL_SMTP_ENCRYPTION', getenv('MAIL_SMTP_ENCRYPTION') ?: 'tls'); // 'tls' or 'ssl'
}
if (!defined('MAIL_FROM_ADDRESS')) {
    define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: 'noreply@freeagentskills.com');
}
if (!defined('MAIL_FROM_NAME')) {
    define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'FreeAgentSkills.com');
}

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    // Set session save path to a directory that exists
    ini_set('session.save_path', __DIR__ . '/cache/sessions');

    // Create session directory if it doesn't exist
    $sessionDir = __DIR__ . '/cache/sessions';
    if (!is_dir($sessionDir)) {
        mkdir($sessionDir, 0755, true);
    }

    // Start session
    session_start();
}

// Error Reporting
if (defined('DEBUG') && DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/php_errors.log');
}

// Timezone
date_default_timezone_set('UTC');

// Create necessary directories
$requiredDirs = [
    UPLOAD_DIR,
    CACHE_DIR,
    TEMPLATE_CACHE_DIR,
    __DIR__ . '/data/',
    __DIR__ . '/data/security_scan_results/',
    __DIR__ . '/data/ratings/',
    __DIR__ . '/data/favorites/',
    __DIR__ . '/logs/',
    __DIR__ . '/locales/',
    __DIR__ . '/public/assets/css/',
    __DIR__ . '/public/assets/js/',
];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}