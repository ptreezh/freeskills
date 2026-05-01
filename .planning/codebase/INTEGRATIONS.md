# FreeAgentSkills.com - External Integrations

## OAuth Providers

### GitHub OAuth
- **Purpose**: User authentication via GitHub accounts
- **Configuration**: `config.php` → `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`
- **Callback endpoint**: `public/auth/github/callback.php`
- **Environment override**: `getenv('GITHUB_CLIENT_ID')`, `getenv('GITHUB_CLIENT_SECRET')`
- **Mock mode**: `MOCK_OAUTH_ENABLED = true` (set in `config.php` for testing)
- **Mock endpoint**: `POST /public/api/mock-oauth.php`

### Google OAuth
- **Purpose**: User authentication via Google accounts
- **Configuration**: `config.php` → `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`
- **Callback endpoint**: `public/auth/google/callback.php`
- **Environment override**: `getenv('GOOGLE_CLIENT_ID')`, `getenv('GOOGLE_CLIENT_SECRET')`
- **Mock mode**: Supported via same `MOCK_OAUTH_ENABLED` flag

## GitHub API Integration

### GitHub Skills Fetcher
- **Purpose**: Automatically fetch popular AI agent skills from GitHub
- **Implementation**: `includes/recommendation/github_skills_fetcher.php`
- **Advanced version**: `includes/recommendation/advanced_github_skills_fetcher.php`
- **Search queries**:
  - Claude-related repositories
  - OpenAI-related repositories
  - General AI agent repositories
- **Cron schedule**: Daily at 2:00 AM (`docker/crontab`)
- **Cron script**: `fetch_github_skills.php`
- **Log file**: `logs/github_fetcher.log`
- **Output**: Updates `data/skills.json` with `is_github_skill: true` entries

### GitHub Skill Data
Fetched skill properties:
- `stars` - GitHub star count
- `forks` - Fork count
- `language` - Primary programming language
- `github_url` - Repository URL
- `is_github_skill` - Boolean flag (always true for GitHub-sourced)
- `topics` - Repository topics for categorization

## Email / SMTP Integration

- **Purpose**: User verification emails, notifications
- **Configuration** (all in `config.php`):
  - `MAIL_SMTP_HOST`: `smtp.gmail.com` (default)
  - `MAIL_SMTP_PORT`: `587` (default)
  - `MAIL_SMTP_ENCRYPTION`: `tls` (default)
  - `MAIL_FROM_ADDRESS`: `noreply@freeagentskills.com`
  - `MAIL_FROM_NAME`: `FreeAgentSkills.com`
- **Implementation**: `includes/smtp_client.php`, `includes/email.php`
- **Environment override**: All settings support `getenv()` fallback

## Semantic Search

- **Purpose**: AI-powered skill search and recommendations
- **Implementation**: `includes/recommendation/semantic_search.php`
- **API endpoint**: `GET /public/api/semantic_search.php`
- **Integration**: Context-aware suggestions via `GET /public/api/context_suggestions.php`

## Personalization & Recommendation Engine

### Components
- **Collaborative Filtering**: `includes/collaborative_filtering.php`, `includes/personalization/collaborative_filter.php`
- **Content-Based Filtering**: `includes/personalization/content_based_filter.php`
- **Similarity Calculator**: `includes/personalization/similarity_calculator.php`
- **Context Analyzer**: `includes/recommendation/context_analyzer.php`
- **User Behavior Tracker**: `includes/personalization/user_behavior_tracker.php`

### Data Storage (JSON)
- `data/soul/collaborative_filtering/user_item_matrix.json`
- `data/soul/collaborative_filtering/item_similarities.json`
- `data/soul/collaborative_filtering/user_similarities.json`
- `data/soul/user_profiles_index.json`
- `data/recommendation_cache/recommendation_cache.json`
- `data/users/user_behaviors.json`

## Security Scanning

- **Purpose**: Scan uploaded skills for security issues
- **Implementation**: `includes/security_scanner.php`, `includes/security_validation.php`
- **API endpoint**: `POST /public/api/security_scan.php`
- **Results storage**: `data/cache/security_scans.json`

## Ranking System

- **Implementation**: `includes/skill_ranking.php` → `includes/recommendation/skill_ranking.php`
- **Optimized version**: `includes/recommendation/optimized_skill_ranking.php`
- **Cron schedule**: Hourly (`docker/crontab`)
- **Cron script**: `includes/cron_update_ranking.php`
- **Log file**: `logs/ranking_update.log`
- **Cache file**: `cache/ranking.cache.json`

### Ranking Formulas
- **Local skills**: downloads (40%) + rating (30%) + likes (20%) + priority bonus (10%)
- **GitHub skills**: stars (40%) + forks (20%) + activity (20%) + language score (10%)
- **Priority period**: 14 days for new skills (boosts ranking)

## Third-Party Skills Sources

The platform integrates skills from multiple sources stored in `data/`:
- `data/skills_agentskills/` - AgentSkills.io sourced skills
- `data/skills_awesome_heilcheng/` - Awesome lists
- `data/skills_awesome_skillmatic/` - Skillmatic collections
- `data/skills_skillport/` - SkillPort collections
- `data/skills_scientific/` - Scientific/bioinformatics skills
- `data/skills_agent_context/` - Agent context skills

Each source includes `skills_index.json` and `security_report.json`.
