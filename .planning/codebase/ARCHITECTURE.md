# FreeAgentSkills.com - Architecture

## High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                      Client Browser                        │
└───────────────────────────┬───────────────────────────────┘
                            │ HTTP
┌───────────────────────────▼───────────────────────────────┐
│                   PHP Built-in Server / Apache            │
│                   (public/router.php)                     │
└───────────────────────────┬───────────────────────────────┘
                            │
┌───────────────────────────▼───────────────────────────────┐
│                     Application Layer                       │
│  ┌─────────────┐ ┌──────────────┐ ┌──────────────────┐  │
│  │   Router    │ │  Templates   │ │  API Endpoints   │  │
│  │router.php   │ │  (Twig-like) │ │  (public/api/)   │  │
│  └─────────────┘ └──────────────┘ └──────────────────┘  │
└───────────────────────────┬───────────────────────────────┘
                            │
┌───────────────────────────▼───────────────────────────────┐
│                      Core Services                         │
│  ┌──────────┐ ┌───────────┐ ┌──────────────────────┐   │
│  │  Auth    │ │ Ranking   │ │  Personalization     │   │
│  │(OAuth+)  │ │(Hybrid)   │ │  (Collab+Content)    │   │
│  └──────────┘ └───────────┘ └──────────────────────┘   │
│  ┌──────────┐ ┌───────────┐ ┌──────────────────────┐   │
│  │ i18n     │ │ Security  │ │  Semantic Search     │   │
│  │(4 langs) │ │ Scanner   │ │  (Context-aware)     │   │
│  └──────────┘ └───────────┘ └──────────────────────┘   │
└───────────────────────────┬───────────────────────────────┘
                            │
┌───────────────────────────▼───────────────────────────────┐
│                   Data Layer (JSON Files)                  │
│  ┌──────────┐ ┌───────────┐ ┌──────────────────────┐   │
│  │ skills.  │ │ users.    │ │  sessions.           │   │
│  │ json     │ │ json      │ │  json                │   │
│  └──────────┘ └───────────┘ └──────────────────────┘   │
│  ┌──────────┐ ┌───────────┐ ┌──────────────────────┐   │
│  │comments/ │ │ ratings/  │ │  favorites/          │   │
│  │ index.json│ │index.json│ │  index.json          │   │
│  └──────────┘ └───────────┘ └──────────────────────┘   │
└──────────────────────────────────────────────────────────┘
```

## Key Architectural Patterns

### 1. Database-Free Storage
All persistent data stored as JSON files in `data/`. No relational database required.

**Benefits**:
- Zero infrastructure dependencies beyond filesystem
- Human-readable data files
- Easy backup/migration (copy `data/` directory)
- Version-controllable (can git-track data)

**Trade-offs**:
- No complex queries (filtering in PHP)
- No transactions (file locking needed for writes)
- Limited scalability for very large datasets

### 2. Template Engine Abstraction
Configured in `config.php` via `TEMPLATE_ENGINE`:
- `native` (current) - Uses `{{ variable }}` syntax, extracts PHP variables directly
- `twig` - Twig templating engine
- `smarty` - Smarty templating engine
- `blade` - Laravel Blade-style templates

Templates in `templates/` with layouts in `templates/layouts/`.

### 3. Custom Session Management
Sessions stored in `data/sessions.json` instead of PHP native sessions:
- `Auth` class manages session lifecycle
- Cookie-based session ID (`session_id` cookie)
- Security: HttpOnly, SameSite settings in `config.php`
- Session directory: `cache/sessions/`

### 4. Hybrid Skill Ranking
Different ranking formulas for local vs GitHub skills:

**Local Skills**:
```
score = downloads × 0.4 + rating × 0.3 + likes × 0.2 + priority_bonus × 0.1
```

**GitHub Skills**:
```
score = stars × 0.4 + forks × 0.2 + activity × 0.2 + language_score × 0.1
```

**Priority Period**: New skills get ranking boost for 14 days (configurable).

### 5. Personalization Engine
Multi-strategy recommendation system:

| Strategy | Implementation | Data Source |
|----------|----------------|-------------|
| Collaborative Filtering | `collaborative_filter.php` | `user_item_matrix.json` |
| Content-Based | `content_based_filter.php` | `skill_attributes.json` |
| Context-Aware | `context_analyzer.php` | User behavior + session |
| Similarity-Based | `similarity_calculator.php` | `item_similarities.json` |

### 6. Internationalization (i18n)
- **Translation files**: `locales/{lang}/messages.json`
- **Function**: `t('key')` in templates, supports dot notation (`t('app.name')`)
- **Languages**: `en` (default), `zh`, `ja`, `ko`
- **Detection order**: URL param `?lang=xx` → session → `Accept-Language` header
- **Implementation**: `includes/i18n.php` → `includes/utils/i18n.php`

## Data Flow

### Request Lifecycle
1. **Router** (`public/router.php`) parses `REQUEST_URI`
2. Routes to specific PHP file or falls back to `index.php`
3. **Config** (`config.php`) loads environment, defines constants
4. **Services** initialize: `I18n`, `TemplateEngine`, `SkillRanking`, `PersonalizationIntegration`
5. **Controller logic** prepares data (fetch from JSON files)
6. **Template** renders with `TemplateEngine->render()`
7. **Response** sent to client

### Skill Upload Flow
1. User uploads ZIP via `public/upload.php`
2. `public/api/upload_handler.php` processes file
3. `SkillValidator` / `SecurityScanner` validate and scan
4. Skill data written to `data/skills.json`
5. `SkillRanking` recalculates scores
6. Cache invalidated (`cache/skills.cache.json`)

### GitHub Fetch Flow (Cron)
1. Cron triggers `fetch_github_skills.php` (daily 2 AM)
2. `GitHubSkillsFetcher` queries GitHub API
3. Searches: "Claude AI agents", "OpenAI agents", general AI
4. Results merged into `data/skills.json` (updates existing, adds new)
5. `SkillRanking` updates scores
6. Cache refreshed

## Caching Strategy

| Cache Type | Location | TTL | Invalidation |
|------------|----------|-----|--------------|
| Template | `cache/templates/` | Until template changes | Manual clear |
| Skills | `cache/skills.cache.json` | 60 min (configurable) | On upload/update |
| Ranking | `cache/ranking.cache.json` | 60 min (configurable) | Hourly cron |
| Semantic | `data/cache/semantic_cache.json` | - | On data change |
| Recommendation | `data/recommendation_cache/` | - | Periodic refresh |

OPcache enabled for PHP opcode caching (`OPCACHE_ENABLED = true`).

## Cron Jobs

Defined in `docker/crontab`:

| Schedule | Command | Purpose |
|----------|---------|---------|
| Daily 2 AM | `fetch_github_skills.php` | Fetch ~60 skills from GitHub |
| Hourly (0 min) | `includes/cron_update_ranking.php` | Recalculate skill rankings |

Logs: `logs/github_fetcher.log`, `logs/ranking_update.log`
