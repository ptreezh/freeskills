# FreeAgentSkills Quick Start Guide

## Option 1: PHP Built-in Server (Recommended for Development)

### Prerequisites
- PHP 8.0 or higher installed

### Steps

1. **Install PHP** (if not already installed)
   - Download from: https://windows.php.net/download/
   - Extract to: `C:\php` (or any location)
   - Add `C:\php` to your system PATH

2. **Start Server**
   ```bash
   # Windows
   start-server-8090.bat

   # Or manually:
   php -S localhost:8090 -t public public/router.php
   ```

3. **Access Application**
   Open browser: http://localhost:8090

### Troubleshooting

**Problem**: `php: command not found`
- **Solution**: Add PHP directory to PATH
  1. Right-click "This PC" → Properties
  2. Advanced system settings → Environment Variables
  3. Edit "Path" → Add PHP directory (e.g., `C:\php`)
  4. Restart command prompt

**Problem**: Port 8090 already in use
- **Solution**: Change port number
  ```bash
  php -S localhost:8091 -t public public/router.php
  ```

**Problem**: Permission denied errors
- **Solution**: Ensure data directory is writable
  ```bash
  icacls data /grant Everyone:F
  icacls cache /grant Everyone:F
  icacls logs /grant Everyone:F
  ```

---

## Option 2: Docker (Recommended for Production)

### Prerequisites
- Docker Desktop installed and running

### Steps

1. **Check Docker Status**
   ```bash
   docker version
   ```

2. **Build and Start**
   ```bash
   docker-compose up -d --build
   ```

3. **View Logs**
   ```bash
   docker-compose logs -f
   ```

4. **Access Application**
   Open browser: http://localhost:8090

### Troubleshooting

**Problem**: Docker not running
- **Solution**: Start Docker Desktop from Start menu

**Problem**: `volumes must be a mapping` error
- **Solution**: Ensure docker-compose.yml format is correct
  ```yaml
  volumes:
    - .:/var/www/html
  ```

**Problem**: Permission denied in container
- **Solution**: Fix file permissions
  ```bash
  docker-compose exec app chown -R www-data:www-data /var/www/html/data
  docker-compose exec app chown -R www-data:www-data /var/www/html/cache
  ```

---

## Configuration

### Edit `config.php`

```php
// Default language
define('DEFAULT_LANGUAGE', 'en');

// Supported languages
define('SUPPORTED_LANGUAGES', ['en', 'zh', 'ja', 'ko']);

// Template engine: 'twig', 'native'
define('TEMPLATE_ENGINE', 'native');

// Upload settings
define('UPLOAD_MAX_SIZE', 10485760); // 10MB in bytes
define('ALLOWED_FILE_TYPES', ['zip']);

// Security settings
define('CSRF_ENABLED', true);
define('RATE_LIMIT_ENABLED', true);
```

---

## Directory Permissions

Ensure these directories are writable:

| Directory | Purpose |
|-----------|---------|
| `data/` | JSON data files |
| `cache/` | Template cache |
| `logs/` | Application logs |
| `uploads/` | User uploads |

**Windows**:
```bash
icacls data /grant Everyone:F
icacls cache /grant Everyone:F
icacls logs /grant Everyone:F
icacls uploads /grant Everyone:F
```

**Linux/Mac**:
```bash
chmod -R 755 data cache logs uploads
```

---

## OAuth Configuration

### GitHub OAuth

1. Go to https://github.com/settings/developers
2. Create new OAuth App
3. Settings:
   - Application name: FreeAgentSkills
   - Homepage URL: http://localhost:8090
   - Authorization callback URL: http://localhost:8090/auth/github/callback
4. Copy Client ID and Client Secret to `config.oauth.email.php`

### Google OAuth

1. Go to https://console.cloud.google.com/
2. Create new project
3. Enable Google+ API
4. Create OAuth 2.0 credentials
5. Settings:
   - Authorized redirect URI: http://localhost:8090/auth/google/callback
6. Copy Client ID and Client Secret to `config.oauth.email.php`

### Email Configuration

Edit `config.oauth.email.php`:

```php
<?php
define('GITHUB_CLIENT_ID', 'your_github_client_id');
define('GITHUB_CLIENT_SECRET', 'your_github_client_secret');
define('GOOGLE_CLIENT_ID', 'your_google_client_id');
define('GOOGLE_CLIENT_SECRET', 'your_google_client_secret');

// SMTP settings
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your_email@example.com');
define('SMTP_PASSWORD', 'your_password');
define('SMTP_FROM', 'noreply@freeagentskills.com');
?>
```

---

## Testing

Run interactive tests:
```bash
INTERACTIVE_TEST_PLAN.bat
```

Follow checklist: `INTERACTIVE_TEST_CHECKLIST.md`

---

## Common Issues

### Session not persisting
- Check `data/sessions.json` is writable
- Verify session cookie is set in browser

### Skills not displaying
- Check `data/skills.json` exists and is valid JSON
- Verify ranking scores are calculated
- Run: `php includes/cron_update_ranking.php`

### GitHub skills not fetching
- Check `includes/cron_github_fetcher.php` runs
- Verify GitHub API token (if rate limited)
- Check logs: `logs/github_fetcher.log`

### Translations not working
- Check `locales/{lang}/messages.json` exists
- Verify language code is in `SUPPORTED_LANGUAGES`
- Clear cache: `del cache\templates\*`

---

## Production Deployment

1. Change environment in `docker-compose.yml`:
   ```yaml
   environment:
     - APP_ENV=production
   ```

2. Update OAuth redirect URIs to production domain

3. Set up cron jobs:
   ```bash
   # GitHub fetcher (daily at 2 AM)
   0 2 * * * php /path/to/includes/cron_github_fetcher.php

   # Ranking updater (hourly)
   0 * * * * php /path/to/includes/cron_update_ranking.php
   ```

4. Enable HTTPS/SSL

5. Set up proper backup strategy

---

## Support

For issues and questions:
- Check logs in `logs/` directory
- Review `README.md` for architecture details
- Check existing test reports: `*.md` files

---

## Quick Reference

| Command | Purpose |
|---------|---------|
| `php -S localhost:8090 -t public public/router.php` | Start server |
| `php includes/cron_github_fetcher.php` | Fetch GitHub skills |
| `php includes/cron_update_ranking.php` | Update rankings |
| `docker-compose up -d` | Start with Docker |
| `docker-compose logs -f` | View Docker logs |
| `docker-compose down` | Stop Docker |

| File | Purpose |
|------|---------|
| `config.php` | Main configuration |
| `data/skills.json` | Skill data |
| `data/users.json` | User data |
| `public/index.php` | Homepage |
| `includes/skill_ranking.php` | Ranking logic |
| `includes/github_skills_fetcher.php` | GitHub integration |
