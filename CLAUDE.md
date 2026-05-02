# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

FreeAgentSkills.com is a **database-free** PHP platform for discovering and managing AI agent skills. All data is stored as JSON files in the `data/` directory. The platform integrates both local user-uploaded skills and popular skills fetched automatically from GitHub.

## Key Architecture

### Database-Free Storage
- **skills.json**: Main skill registry with all skill metadata
- **skills_index.json**: Optimized index for quick lookups, includes ranking scores
- **users.json**: User accounts and authentication data
- **sessions.json**: Custom session storage (not PHP native sessions)
- **comments/index.json**: Comment storage
- **ratings/index.json**: Skill ratings
- **favorites/index.json**: User favorites/bookmarks
- All data files use JSON format with `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE`

### Entry Point
- `public/` is the web root
- `public/index.php` is the main entry point for the home page
- `public/router.php` routes all non-static requests to index.php (for PHP built-in server)
- Use: `php -S localhost:8000 -t public public/router.php` for local development

### Core Systems

**Template Engine** (`includes/template_engine.php`):
- Configured via `TEMPLATE_ENGINE` in `config.php` (options: `twig`, `native`)
- Uses Twig-like `{{ variable }}` syntax in templates
- Native PHP templates extract variables directly (no conversion layer)
- Templates are in `templates/` directory
- Cache directory: `cache/templates/`

**Internationalization** (`includes/i18n.php`):
- Translation files in `locales/{lang}/messages.json`
- Use `t('key')` function in templates for translations
- Supports dot notation for nested keys (e.g., `t('app.name')`)
- Language detection: URL param `?lang=xx`, session, or Accept-Language header
- Supported languages: `en`, `zh`, `ja`, `ko` (configurable in `config.php`)

**Authentication** (`includes/auth.php`):
- Email/password registration with verification
- OAuth via GitHub and Google
- Session data stored in `data/sessions.json` (not PHP native sessions)
- OAuth callbacks in `public/auth/{github,google}/callback.php`
- Mock OAuth available for testing via `public/api/mock-oauth.php`

**Skill Ranking** (`includes/skill_ranking.php`):
- Hybrid scoring system: different formulas for local vs GitHub skills
- Local skills: downloads (40%), rating (30%), likes (20%), priority bonus (10%)
- GitHub skills: stars (40%), forks (20%), activity (20%), language score (10%)
- **Priority period**: New skills get boosted ranking for 14 days (configurable)
- Ranks skills for display on home page

**GitHub Integration** (`includes/github_skills_fetcher.php`):
- Fetches popular AI skills via GitHub API search
- Queries for Claude, OpenAI, and general AI agent repositories
- Skills marked with `is_github_skill: true`
- Automatically categorizes based on topics and content
- Merges with existing skills (updates metrics for existing, adds new)

**Error Handling** (`includes/error_handler.php`):
- Centralized error handling with custom ErrorFormatter
- Logs errors to `logs/php_errors.log`
- Provides consistent error responses across API endpoints
- Configurable via DEBUG constant in config.php

### API Endpoints
- `POST /public/api/comment.php` - Comment submission
- `POST /public/api/comment_like.php` - Comment likes
- `POST /public/api/user.php` - User profile operations
- `POST /public/api/rating.php` - Skill rating
- `POST /public/api/rate.php` - Rate skill
- `POST /public/api/like.php` - Like skill
- `POST /public/api/bookmark.php` - Bookmark/favorite skill
- `GET /public/api/download.php` - Download skill files
- `POST /public/api/upload_handler.php` - Upload new skills
- `POST /public/api/semantic_search.php` - Semantic search
- `GET /public/api/context_suggestions.php` - Context-aware suggestions
- `POST /public/api/security_scan.php` - Security scan results
- `POST /public/api/track_download.php` - Track download statistics
- `POST /public/api/mock-oauth.php` - Mock OAuth for testing

### Cron Jobs
Two automated tasks (configured in `docker/crontab`):
1. **GitHub fetcher** (daily at 2 AM): `includes/cron_github_fetcher.php`
   - Fetches ~60 skills from GitHub (Claude, OpenAI, general AI)
2. **Ranking updater** (hourly): `includes/cron_update_ranking.php`

## Common Development Commands

### Local Development Server
```bash
# Standard PHP server (port 8000)
php -S localhost:8000 -t public public/router.php

# Using npm script
npm run start-server
```

### Testing
```bash
# Run all Playwright tests
npm test

# Run tests with UI
npm run test:ui

# Run tests in headed mode
npm run test:headed

# Run specific test file
npx playwright test tests/quick-perf-check.spec.js

# Run E2E walkthrough
npm run e2e

# Run PHP unit tests (if PHPUnit is configured)
composer test
```

**Note:** Playwright tests use a global setup that automatically starts a PHP server on port 8090. If you have a server running, the tests will use it instead.

### Data Management
```bash
# Fetch GitHub skills manually
php fetch_github_skills.php

# Update skill rankings
php includes/cron_update_ranking.php

# Update similarity matrices
php update_similarity_matrices.php

# Update rankings (scheduler)
php scheduler_rankings.php

# Warm cache
php warm_cache.php
```

### Docker
```bash
# Build and start
docker-compose up -d

# View logs
docker-compose logs -f

# Execute commands in container
docker-compose exec app bash
```

### PHP Static Analysis (if configured)
```bash
# Run PHPStan analysis
composer analyze
```

## Directory Structure Notes

- `includes/`: Core PHP classes (auth, i18n, template_engine, skill_ranking, github_skills_fetcher, comment, error_handler, cache_manager, category_manager)
- `templates/`: PHP templates with Twig-like syntax
- `public/`: Web root, contains entry points and API endpoints
- `public/auth/`: OAuth authentication callbacks for GitHub and Google
- `public/api/`: API endpoints for all interactive features
- `data/`: All JSON data files (database-free storage)
- `locales/`: Translation files (`{lang}/messages.json`)
- `cache/`: Template cache, session storage, and skill/ranking cache
- `logs/`: Application logs (php_errors.log, github_fetcher.log, ranking_update.log)
- `uploads/skills/`: User-uploaded skill files
- `tests/`: Playwright test files (`*.spec.js`) and PHP unit tests (`tests/` directory)
- `php/`: Local PHP installation (Windows development environment)

## Configuration

Edit `config.php` for:
- Template engine selection (native, twig, smarty, blade)
- Default/supported languages
- File upload settings (MAX_FILE_SIZE, ALLOWED_FILE_TYPES)
- Security settings (CSRF, rate limiting)
- Cache configuration (CACHE_ENABLED, CACHE_TTL, OPCACHE_ENABLED)
- Pagination limits
- Session configuration (cookie security, save path)
- Error reporting settings

**Environment Configuration:**
- Create `config.env.php` for environment-specific settings (OAuth credentials, email SMTP)
- `MOCK_OAUTH_ENABLED` in config.php - Set to true for testing OAuth without real providers
- OAuth providers: GitHub and Google (requires client ID/secret)
- Email SMTP settings for verification emails

## Adding Features

When adding new features:
1. If storing data, add to appropriate JSON file in `data/`
2. Use `I18n` class and `t()` function for user-facing text
3. Templates go in `templates/` directory
4. API endpoints go in `public/api/` directory
5. Core classes go in `includes/` directory
6. Add error handling using the error handler system

## Skill Data Structure

Skills have two sources with slightly different structures:
- **Local skills**: `id`, `name`, `description`, `author`, `downloads`, `rating`, `likes`, `upload_date`, `categories`, `tags`, `status`
- **GitHub skills**: `id` (prefixed with `github_`), `stars`, `forks`, `language`, `github_url`, `is_github_skill`, plus compatibility fields

Both types include `ranking_score` calculated by `SkillRanking` class.

## Important Implementation Notes

### Session Management
- Session data is stored in `data/sessions.json` (not PHP native sessions)
- Session configuration is in `config.php` with security settings (HttpOnly, Secure, SameSite)
- Custom session handling via `Auth` class

### Template Variable Access
- In native PHP templates, variables are extracted directly from the data array
- Use `$variable` syntax (not `$data['variable']`)
- Global variables available: `$i18n`, `$app`, `$user`, `$flash`

### Error Handling
- All errors are logged to `logs/php_errors.log`
- Use error_handler for consistent API error responses
- Set `DEBUG` constant in config.php for development mode

### OAuth Testing
- Set `MOCK_OAUTH_ENABLED = true` in config.php for testing without real OAuth providers
- Mock OAuth endpoint: `POST /public/api/mock-oauth.php`
- Supports both GitHub and Google mock flows

### Caching Strategy
- Template cache: `cache/templates/`
- Skills cache: `cache/skills.cache.json`
- Ranking cache: `cache/ranking.cache.json`
- Use `cache_manager.php` for cache operations
- Clear template cache after template changes: `rm -rf cache/templates/*`
