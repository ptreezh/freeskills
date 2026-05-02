<?php
// FreeAgentSkills.com - 环境配置文件模板
//
// 请复制此文件为 config.env.php 并填写您的实际配置
// 不要将 config.env.php 提交到版本控制系统
//
// 使用方法:
// 1. 复制此文件: cp config.env.example.php config.env.php
// 2. 编辑 config.env.php 并填入您的实际值
// 3. 在 config.php 中引入此文件

// GitHub OAuth 配置
define('GITHUB_CLIENT_ID', getenv('GITHUB_CLIENT_ID') ?: 'your_github_client_id_here');
define('GITHUB_CLIENT_SECRET', getenv('GITHUB_CLIENT_SECRET') ?: 'your_github_client_secret_here');

// Google OAuth 配置
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: 'your_google_client_id_here');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: 'your_google_client_secret_here');

// 邮件配置
define('MAIL_SMTP_HOST', getenv('MAIL_SMTP_HOST') ?: 'smtp.gmail.com');
define('MAIL_SMTP_PORT', (int)(getenv('MAIL_SMTP_PORT') ?: 587));
define('MAIL_SMTP_USERNAME', getenv('MAIL_SMTP_USERNAME') ?: 'your_email@gmail.com');
define('MAIL_SMTP_PASSWORD', getenv('MAIL_SMTP_PASSWORD') ?: 'your_app_password');
define('MAIL_SMTP_ENCRYPTION', getenv('MAIL_SMTP_ENCRYPTION') ?: 'tls'); // 'tls' or 'ssl'
define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: 'noreply@freeagentskills.com');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'FreeAgentSkills.com');

// 数据库配置 (如果将来需要)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'freeagentskills');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// 其他配置
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: false, FILTER_VALIDATE_BOOLEAN));
define('APP_ENV', getenv('APP_ENV') ?: 'production'); // 'development' or 'production'

// 安全配置
define('CSRF_SECRET', getenv('CSRF_SECRET') ?: 'your_random_csrf_secret_here');
define('SESSION_SECRET', getenv('SESSION_SECRET') ?: 'your_random_session_secret_here');