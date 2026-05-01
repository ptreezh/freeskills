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
// 注册应用: https://github.com/settings/developers
// 回调地址: http://localhost:8090/auth/github/callback
define('GITHUB_CLIENT_ID', getenv('GITHUB_CLIENT_ID') ?: 'YOUR_GITHUB_CLIENT_ID');
define('GITHUB_CLIENT_SECRET', getenv('GITHUB_CLIENT_SECRET') ?: 'YOUR_GITHUB_CLIENT_SECRET');

// Google OAuth 配置
define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: 'YOUR_GOOGLE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: 'YOUR_GOOGLE_CLIENT_SECRET');

// 微软 OAuth 配置
// 注册应用: https://portal.azure.com/#blade/Microsoft_AAD_IAM/ActiveDirectoryMenuBlade/RegisteredApps
// 回调地址: http://localhost:8090/auth/microsoft/callback
define('MICROSOFT_CLIENT_ID', getenv('MICROSOFT_CLIENT_ID') ?: 'YOUR_MICROSOFT_CLIENT_ID');
define('MICROSOFT_CLIENT_SECRET', getenv('MICROSOFT_CLIENT_SECRET') ?: 'YOUR_MICROSOFT_CLIENT_SECRET');
define('MICROSOFT_TENANT_ID', getenv('MICROSOFT_TENANT_ID') ?: 'common'); // 使用 'common' 或你的租户 ID

// 飞书 OAuth 配置
// 注册应用: https://open.feishu.cn/app
// 回调地址: http://localhost:8090/auth/lark/callback
define('LARK_CLIENT_ID', getenv('LARK_CLIENT_ID') ?: 'YOUR_LARK_CLIENT_ID');
define('LARK_CLIENT_SECRET', getenv('LARK_CLIENT_SECRET') ?: 'YOUR_LARK_CLIENT_SECRET');
define('LARK_APP_ID', getenv('LARK_APP_ID') ?: 'YOUR_LARK_APP_ID');  // 飞书应用 ID

// 微信 OAuth 配置
// 注册应用: https://mp.weixin.qq.com/ (公众号) 或 https://open.weixin.qq.com/ (开放平台)
// 回调地址: http://localhost:8090/auth/wechat/callback
define('WECHAT_APP_ID', getenv('WECHAT_APP_ID') ?: 'YOUR_WECHAT_APP_ID');
define('WECHAT_APP_SECRET', getenv('WECHAT_APP_SECRET') ?: 'YOUR_WECHAT_APP_SECRET');
define('WECHAT_OPEN_PLATFORM', getenv('WECHAT_OPEN_PLATFORM') ?: false); // true=开放平台, false=公众号

// 邮件配置 - Gmail SMTP
// 使用应用专用密码（不是登录密码！）
// 生成应用专用密码: https://myaccount.google.com/apppasswords
define('MAIL_SMTP_HOST', getenv('MAIL_SMTP_HOST') ?: 'smtp.gmail.com');
define('MAIL_SMTP_PORT', (int)(getenv('MAIL_SMTP_PORT') ?: 587));
define('MAIL_SMTP_USERNAME', getenv('MAIL_SMTP_USERNAME') ?: 'YOUR_EMAIL@gmail.com');
define('MAIL_SMTP_PASSWORD', getenv('MAIL_SMTP_PASSWORD') ?: 'YOUR_APP_PASSWORD');
define('MAIL_SMTP_ENCRYPTION', getenv('MAIL_SMTP_ENCRYPTION') ?: 'tls');
define('MAIL_FROM_ADDRESS', getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.com');
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'FreeAgentSkills.com');

// 备用邮件服务配置（如果需要切换）
// Gmail SMTP (需要应用专用密码)
// define('MAIL_SMTP_HOST', 'smtp.gmail.com');
// define('MAIL_SMTP_PORT', 587);
// define('MAIL_SMTP_USERNAME', 'your_email@gmail.com');
// define('MAIL_SMTP_PASSWORD', 'your_gmail_app_password');

// 其他邮件服务:
// - Brevo (Sendinblue): smtp-relay.sendinblue.com:587
// - Mailjet: in-v3.mailjet.com:587
// - Mailgun: smtp.mailgun.org:587

// 数据库配置 (如果将来需要)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'freeagentskills');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// 其他配置
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: false, FILTER_VALIDATE_BOOLEAN));
define('APP_ENV', getenv('APP_ENV') ?: 'production'); // 'development' or 'production'

// 安全配置
define('CSRF_SECRET', getenv('CSRF_SECRET') ?: 'YOUR_CSRF_SECRET');
define('SESSION_SECRET', getenv('SESSION_SECRET') ?: 'YOUR_SESSION_SECRET');

// 验证码配置
define('VERIFICATION_CODE_LENGTH', getenv('VERIFICATION_CODE_LENGTH') ?: 6);
define('VERIFICATION_CODE_EXPIRY', getenv('VERIFICATION_CODE_EXPIRY') ?: 600); // 10分钟
define('VERIFICATION_MAX_ATTEMPTS', getenv('VERIFICATION_MAX_ATTEMPTS') ?: 3);
define('VERIFICATION_RATE_LIMIT', getenv('VERIFICATION_RATE_LIMIT') ?: 60); // 60秒
define('VERIFICATION_DAILY_LIMIT', getenv('VERIFICATION_DAILY_LIMIT') ?: 5); // 5次/天