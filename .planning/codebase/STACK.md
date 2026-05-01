# FreeAgentSkills.com - Technology Stack

## Languages

| Language | Version | Usage |
|----------|---------|-------|
| PHP | >= 7.4 (8.2 in Docker) | Backend application logic, all server-side processing |
| JavaScript | ES2020+ | Playwright E2E tests (`tests/*.spec.js`) |
| HTML/CSS | HTML5, CSS3 | Templates in `templates/`, assets in `public/assets/` |
| JSON | - | Data storage format (database-free architecture) |
| Shell (Bash/PowerShell) | - | Cron jobs, Docker entrypoint, setup scripts |

## Frameworks & Runtimes

| Framework/Runtime | Version | Purpose |
|-------------------|---------|---------|
| PHP Built-in Server | Bundled with PHP | Local development (`php -S localhost:8000`) |
| Apache HTTP Server | - | Production serving (Docker: `php:8.2-apache`) |
| Playwright Test | ^1.57.0 | End-to-end browser testing |
| Node.js | (Latest LTS) | Playwright test runner runtime |

## PHP Dependencies (Composer)

Defined in `composer.json`:
- **phpunit/phpunit**: ^9.5 (dev) - Unit testing
- **phpstan/phpstan**: ^1.10 (dev) - Static analysis

No production PHP dependencies required (database-free, no ORM/framework).

## Node.js Dependencies (npm)

Defined in `package.json`:
- **@playwright/test**: ^1.57.0 - Test framework
- **playwright**: ^1.57.0 - Browser automation

## Template Engine

Configured via `config.php` → `TEMPLATE_ENGINE`:
- **Current**: `native` (PHP-native templates with `{{ variable }}` Twig-like syntax)
- **Supported options**: `twig`, `smarty`, `blade`, `native`
- Template directory: `templates/`
- Cache directory: `cache/templates/`

## Data Storage

**Database-Free Architecture** - All data stored as JSON files in `data/`:
- `skills.json` - Main skill registry
- `skills_index.json` - Optimized lookup index with ranking scores
- `users.json` - User accounts
- `sessions.json` - Custom session storage (not PHP native sessions)
- `comments/index.json` - Comment storage
- `ratings/index.json` - Skill ratings
- `favorites/index.json` - User favorites

JSON encoding uses `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE`.

## Docker Infrastructure

**Dockerfile** (`Dockerfile`):
- Base: `php:8.2-apache`
- Installed extensions: `pdo_mysql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `gd`
- Tools: `git`, `curl`, `composer`, `cron`
- Web root: `/var/www/html/public`
- Port: 80 (mapped to 8090 on host)

**Docker Compose** (`docker-compose.yml`):
- Service: `app` on port 8090
- Volumes: `/var/www/html`, `/var/www/html/logs`, `/var/www/html/data`, `/var/www/html/cache`
- Optional MySQL 8.0 (commented out - not currently used)

## Caching

- **Template cache**: `cache/templates/`
- **Skills cache**: `cache/skills.cache.json`
- **Ranking cache**: `cache/ranking.cache.json`
- **OPcache**: Enabled (`OPCACHE_ENABLED = true`)
- Cache TTL: 3600 seconds (configurable via `CACHE_TTL`)
