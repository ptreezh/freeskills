# FreeAgentSkills.com - Concerns & Tech Debt

> **Purpose**: Actionable list of security, performance, scalability, and code quality issues discovered during codebase analysis.

---

## 1. Security Concerns

### 1.1 CSRF Protection (HIGH)
- **Issue**: CSRF token validation is optional in `upload_handler.php` (line 23: `if (isset($_POST['csrf_token']))` — only checks if token *exists*, not required).
- **Issue**: Most API endpoints (`comment.php`, `rating.php`, `user.php`) have **no CSRF protection**.
- **Issue**: No CSRF token generation helper found in template engine or auth system.
- **Risk**: Cross-site request forgery on all state-changing operations.
- **Fix**: Enforce CSRF token on all POST/PUT/DELETE endpoints; generate tokens in `Auth` class.

### 1.2 CORS Misconfiguration (HIGH)
- **Files**: `public/api/comment.php:4`, `public/api/user.php:4`
- **Issue**: `Access-Control-Allow-Origin: *` allows any domain to call APIs.
- **Risk**: Credentialed requests expose user data to malicious sites.
- **Fix**: Restrict to known origins or remove entirely for same-origin deployment.

### 1.3 XSS / Output Escaping (HIGH)
- **Issue**: No `htmlspecialchars()` or equivalent found in template rendering or API output.
- **Issue**: User-supplied content (skill names, descriptions, comments, avatar URLs) rendered without escaping.
- **Example**: `comment.php` line 57-59 passes `$currentUser['name']` directly to comment storage; if retrieved and echoed in template, XSS possible.
- **Fix**: Apply escaping in `template_engine.php` output; sanitize all user input on display.

### 1.4 OAuth State Validation (MEDIUM)
- **File**: `includes/auth/auth.php`
- **Issue**: OAuth `state` parameter stored in `$_SESSION['oauth_state']` (lines 272, 289, 307, etc.) but **never validated** in callback handlers.
- **Risk**: CSRF against OAuth flow — attacker can initiate OAuth and intercept callbacks.
- **Fix**: Compare `$_GET['state']` against `$_SESSION['oauth_state']` in all OAuth callbacks.

### 1.5 File Upload Security (MEDIUM)
- **File**: `public/api/upload_handler.php`
- **Issue**: Only MIME type checked via `finfo_file()` (line 66); file contents not scanned for malicious payloads beyond basic pattern matching.
- **Issue**: `.php` files explicitly listed as dangerous in `security_scanner.php:43` but ZIP extraction doesn't prevent overwriting existing files or path traversal during extract.
- **Issue**: No virus scanning integration.
- **Fix**: Use `zip_entry` name validation; consider sandbox extraction; add file signature validation beyond MIME.

### 1.6 Session Security (MEDIUM)
- **File**: `includes/auth/auth.php`
- **Issue**: Session ID **not regenerated** on login (`createSession()` line 732-749) — session fixation risk.
- **Issue**: `config.php:92` sets `cookie_secure = 0` (HTTP only) — unsafe for production HTTPS.
- **Issue**: Expired sessions never cleaned from `sessions.json` — file grows unbounded.
- **Fix**: Call `session_regenerate_id(true)` on login; set `cookie_secure = 1` in production; add cron to purge expired sessions.

### 1.7 Path Traversal in File Operations (MEDIUM)
- **File**: `public/api/rating.php:34`
- **Issue**: `$skillId` used directly in filename: `data/ratings/' . $skillId . '.json'` without sanitization.
- **Risk**: `../` in skill ID could write to arbitrary paths.
- **Fix**: Validate `$skillId` with `preg_replace('/[^a-zA-Z0-9_-]/', '', $skillId)` before use in file paths.

### 1.8 Rate Limiting Not Implemented (LOW)
- **Config**: `config.php:34-35` defines `RATE_LIMIT_WINDOW` and `MAX_REQUESTS_PER_WINDOW` but no code enforces them.
- **Risk**: Brute force login, comment spam, rating manipulation.
- **Fix**: Implement rate limiting using `sessions.json` or in-memory cache.

---

## 2. Performance Issues

### 2.1 Full JSON File Reads on Every Request (HIGH)
- **Files**: `includes/auth/auth.php` (`loadUsers()` line 785, `loadSessions()` line 799)
- **Issue**: Entire `users.json` and `sessions.json` decoded on every auth check, login, and API call.
- **Impact**: O(n) scan of all users for `getCurrentUser()` (line 239-247); O(n) scan for OAuth lookup (lines 127-133).
- **Fix**: Index users by ID in memory; use cached lookups; consider splitting large JSON files.

### 2.2 Uncached API Responses (MEDIUM)
- **Files**: `public/api/rating.php`, `public/api/comment.php`
- **Issue**: No cache headers or server-side caching on read endpoints (`action=get`, `action=count`).
- **Fix**: Add `Cache-Control` headers; use `CACHE_ENABLED` and `CACHE_TTL` from config.

### 2.3 skills.json Linear Scans (MEDIUM)
- **File**: `public/api/rating.php:71-78`
- **Issue**: Rating update loops through entire `skills_index.json` to find one skill by ID.
- **Impact**: With 1000+ skills, each rating update scans full index.
- **Fix**: Use associative array keyed by `skill_id` instead of numeric index.

### 2.4 No File Locking on Writes (MEDIUM)
- **Files**: `includes/auth/auth.php` (`saveUsers()` line 792, `saveSessions()` line 806)
- **Issue**: `file_put_contents()` without `LOCK_EX` — concurrent writes can corrupt JSON.
- **Risk**: Race condition between simultaneous requests.
- **Fix**: Use `flock()` or `file_put_contents($file, $data, LOCK_EX)`.

### 2.5 Template Cache Not Leveraged (LOW)
- **Config**: `TEMPLATE_AUTO_RELOAD = false` (production setting) but no evidence of cache being used in `templates/template_engine.php`.
- **Impact**: Templates re-parsed on every request.

---

## 3. Scalability Concerns

### 3.1 JSON File Storage Limits (HIGH)
- **Issue**: All data in single JSON files (`skills.json`, `users.json`, `sessions.json`).
- **Current**: `skills.json` already 250+ lines with sample + GitHub skills.
- **Limit**: File-based storage practical to ~5,000-10,000 records before noticeable latency.
- **Impact**: GitHub fetcher adds ~60 skills daily; `skills.json` grows unbounded.
- **Fix**: Partition by first letter or date; migrate to SQLite for larger datasets.

### 3.2 No Data Partitioning (MEDIUM)
- **Issue**: Comments stored in single `comments/index.json`; ratings in per-skill files under `ratings/`.
- **Inconsistency**: Ratings use one-file-per-skill (good), comments use monolithic file (bad).
- **Fix**: Migrate comments to per-skill files like ratings.

### 3.3 GitHub API Rate Limits (MEDIUM)
- **File**: `includes/cron_github_fetcher.php`
- **Issue**: No GitHub API token configured — limited to 60 requests/hour unauthenticated.
- **Impact**: Fetcher may fail silently when rate limit exceeded.
- **Fix**: Add GitHub personal access token; implement rate limit retry logic with `X-RateLimit-Remaining` header.

### 3.4 Session Storage Unbounded (LOW)
- **Issue**: Expired sessions never removed from `sessions.json`.
- **Impact**: File grows indefinitely with abandoned sessions.
- **Fix**: Add session GC in `cron_update_ranking.php` or dedicated cron.

---

## 4. Code Quality Issues

### 4.1 Syntax Errors in Auth Class (HIGH)
- **File**: `includes/auth/auth.php`
- **Issue**: Multiple missing commas in array returns (PHP would fatal error):
  - Line 87: `return ['success' => false, 'message' => '...']` — missing comma before `'message'`
  - Line 93, 114, 121, 165, 172, 182, 205, 264, 331, 338, 349, 372, 416, 423, 434, 457, 485, 492, 503, 526, 888, 908, 932
  - Same issue in `public/api/comment.php` and `public/api/user.php`
- **Note**: This suggests the auth file may not be actively used or tested.
- **Fix**: Run PHP linter (`php -l`) on all files; add to CI pipeline.

### 4.2 Compatibility Shim Proliferation (MEDIUM)
- **Issue**: Many files are 1-2 line shims requiring the real implementation:
  - `includes/auth.php` → `includes/auth/auth.php`
  - `includes/security_scanner.php` → `includes/security/security_scanner.php`
  - `includes/session_manager.php` → `includes/auth/session_manager.php`
  - `includes/skill_ranking.php` → `includes/recommendation/skill_ranking.php`
  - `includes/cache_manager.php` → `includes/utils/cache_manager.php`
  - `includes/error_handler.php` → `includes/utils/error_handler.php`
  - `includes/comment.php` → `includes/recommendation/comment.php`
  - `includes/template_engine.php` → `includes/templates/template_engine.php`
- **Impact**: Harder to navigate; double include overhead; confusing for new developers.
- **Fix**: Update all `require_once` paths to point directly to implementation files; remove shims.

### 4.3 No Autoloading (MEDIUM)
- **Issue**: Manual `require_once` for every class in every file.
- **Impact**: Class loading not standardized; easy to miss dependencies.
- **Fix**: Implement PSR-4 autoloader (Composer) or simple `spl_autoload_register()`.

### 4.4 Inconsistent Error Handling (LOW)
- **Issue**: Some endpoints use try-catch (`comment.php:151`, `user.php:157`), others don't (`rating.php`, `upload_handler.php`).
- **Issue**: `config.php:107-115` sets `display_errors=0` in production but error log path is `logs/php_errors.log` — directory may not exist at runtime.
- **Fix**: Standardize error handling via `error_handler.php` (currently just a shim).

### 4.5 Missing .htaccess / Web Server Protection (HIGH)
- **Issue**: No `.htaccess` file found in `public/` or `data/` directories.
- **Risk**: Direct access to `data/skills.json`, `data/users.json`, `data/sessions.json` via browser.
- **Fix**: Add `.htaccess` denying direct access to `data/`, `cache/`, `logs/` directories:
  ```
  Order Deny,Allow
  Deny from all
  ```

---

## 5. Missing Features / Technical Debt

### 5.1 No Database Migration System
- **Issue**: JSON schema changes require manual edits; no versioning of data format.
- **Example**: `skills.json` has mixed formats (sample skill vs GitHub skill) — no migration path.

### 5.2 No Input Validation Framework
- **Issue**: Each API endpoint validates inputs ad-hoc or not at all.
- **Example**: `skill_id`, `user_id`, `comment_id` parameters passed directly without type/format checks.

### 5.3 No Logging Strategy
- **Issue**: Error logging to `logs/php_errors.log` but no application-level logging (info, warn, audit).
- **Missing**: Login attempts, upload events, admin actions not logged.

### 5.4 No Health Check Endpoint
- **Issue**: No `/health` or `/api/status` endpoint for monitoring.
- **Impact**: Hard to monitor if cron jobs are running, disk space for JSON files, etc.

### 5.5 Mock OAuth in Production Config
- **Config**: `config.php:65` — `MOCK_OAUTH_ENABLED = true`
- **Risk**: If deployed without changing, OAuth flows will use mock mode.
- **Fix**: Set based on environment; default to `false` in production.

### 5.6 No PHP Built-in Server Router for All Routes
- **File**: `public/router.php`
- **Issue**: Only specific routes allowed (line 10-22); API routes matched by regex but other PHP files accessible.
- **Risk**: Direct access to `public/api/upload_handler.php` bypasses router.

---

## Summary Priority Matrix

| Priority | Concern | Effort |
|----------|----------|--------|
| 🔴 HIGH | Fix syntax errors in auth.php (missing commas) | Low |
| 🔴 HIGH | Add .htaccess to protect data/ directory | Low |
| 🔴 HIGH | CSRF protection on all state-changing endpoints | Medium |
| 🔴 HIGH | XSS output escaping in templates | Medium |
| 🔴 HIGH | File locking (LOCK_EX) on JSON writes | Low |
| 🟡 MEDIUM | OAuth state validation | Low |
| 🟡 MEDIUM | Session ID regeneration on login | Low |
| 🟡 MEDIUM | Input sanitization for file paths (path traversal) | Low |
| 🟡 MEDIUM | Remove compatibility shims; use direct includes | Medium |
| 🟢 LOW | Rate limiting implementation | Medium |
| 🟢 LOW | Session garbage collection cron | Low |
| 🟢 LOW | Add health check endpoint | Low |
