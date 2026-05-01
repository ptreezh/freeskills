# FreeAgentSkills.com - Directory Structure

## Root Directory Layout

```
freeagentskills/
├── config.php                  # Main configuration file
├── config.env.php              # Environment-specific config (gitignored)
├── composer.json               # PHP dependencies (phpunit, phpstan)
├── package.json                # Node.js dependencies (playwright)
├── docker-compose.yml          # Docker orchestration
├── Dockerfile                  # PHP 8.2-Apache container
├── fetch_github_skills.php     # GitHub skills fetcher script
├── warm_cache.php              # Cache warming utility
├── update_similarity_matrices.php  # Similarity recalculation
├── scheduler_rankings.php      # Ranking scheduler
└── CLAUDE.md                   # Project instructions for AI assistants
```

## Core Directories

### `/public/` - Web Root
Entry point for all HTTP requests. Served by PHP built-in server or Apache.

```
public/
├── index.php                   # Main entry point (home page)
├── router.php                  # Routes all non-static requests
├── browse.php                  # Skill browsing page
├── search.php                  # Search page
├── upload.php                  # Upload form page
├── skill.php                   # Individual skill detail page
├── login.php                   # Login page
├── register.php                # Registration page
├── settings.php                # User settings page
├── profile.php                 # User profile page
├── auth/
│   ├── github/
│   │   └── callback.php        # GitHub OAuth callback
│   └── google/
│       └── callback.php        # Google OAuth callback
├── api/                        # API endpoints (all POST/GET handlers)
│   ├── comment.php             # Comment submission
│   ├── comment_like.php        # Comment like/unlike
│   ├── user.php                # User profile operations
│   ├── rating.php              # Skill rating
│   ├── rate.php                # Rate skill
│   ├── like.php                # Like skill
│   ├── bookmark.php            # Bookmark/favorite skill
│   ├── download.php            # Download skill files
│   ├── upload_handler.php      # Upload new skills
│   ├── semantic_search.php     # Semantic search
│   ├── context_suggestions.php # Context-aware suggestions
│   ├── security_scan.php       # Security scan results
│   ├── track_download.php      # Track download statistics
│   ├── mock-oauth.php          # Mock OAuth for testing
│   ├── recommendations.php    # Get recommendations
│   ├── enhanced_recommendations.php  # Enhanced recs
│   ├── install.php             # Install skill
│   ├── update_skill.php        # Update skill metadata
│   ├── upvote.php              # Upvote skill
│   ├── like.php                # Like/unlike skill
│   ├── data_merge.php          # Data merge operations
│   ├── check_email_has_password.php  # Email check
│   ├── send_verification_code.php    # SMS/email verification
│   ├── verify_code_login.php   # Code-based login
│   └── skill_quality_audit.php # Quality audit endpoint
└── assets/
    ├── css/                    # Stylesheets
    └── js/                     # JavaScript files
```

### `/includes/` - Core PHP Classes
Business logic, services, and utilities.

```
includes/
├── auth.php                    # Auth compatibility alias → auth/auth.php
├── skill_ranking.php           # Ranking alias → recommendation/skill_ranking.php
├── i18n.php                    # i18n alias → utils/i18n.php
├── template_engine.php         # Template alias → templates/template_engine.php
├── security_scanner.php        # Security scanning
├── security_validation.php     # Security validation
├── security_validator.php      # Security validator
├── skill_validator.php         # Skill validation
├── comment.php                 # Comment model/logic
├── vote_system.php             # Voting system
├── cache_manager.php           # Cache management
├── category_manager.php        # Category operations
├── session_manager.php         # Session handling
├── email.php                   # Email sending
├── smtp_client.php             # SMTP client
├── verification_code.php       # Verification codes
├── user_evaluation.php         # User evaluation logic
├── error_handler.php           # Error handling
├── semantic_search.php         # Semantic search
├── collaborative_filtering.php # Collaborative filtering
├── personalization_integration.php  # Personalization integration
├── content_hash_dedup.php      # Content hash deduplication
├── evaluation_anti_spam.php    # Anti-spam evaluation
├── cron_update_ranking.php     # Hourly ranking cron
├── cron_github_fetcher.php    # Daily GitHub fetch cron
├── cron_auto_learning.php     # Auto-learning cron
├── auto_learning_scheduler.php # Auto-learning scheduler
│
├── auth/
│   └── auth.php                # Main authentication class (OAuth + email)
├── recommendation/             # Recommendation engine components
│   ├── skill_ranking.php      # Core ranking logic
│   ├── optimized_skill_ranking.php  # Optimized version
│   ├── github_skills_fetcher.php    # GitHub API integration
│   ├── advanced_github_skills_fetcher.php  # Advanced fetcher
│   ├── semantic_search.php    # Semantic search implementation
│   ├── context_analyzer.php   # Context analysis
│   ├── hot_ranking.php        # Hot/trending ranking
│   ├── smart_skill_fetcher.php  # Smart fetching
│   ├── optimized_skill_fetcher.php  # Optimized fetcher
│   └── user_evaluation.php    # User evaluation for recommendations
├── personalization/           # Personalization engine
│   ├── recommendation_engine.php  # Main engine
│   ├── enhanced_recommendation_engine.php  # Enhanced version
│   ├── collaborative_filter.php  # Collaborative filtering
│   ├── content_based_filter.php  # Content-based filtering
│   ├── similarity_calculator.php  # Similarity calculations
│   ├── context_analyzer.php   # Context analysis
│   ├── user_behavior_tracker.php  # Behavior tracking
│   ├── recommendation_cache.php  # Cache layer
│   ├── matrix_operations.php  # Matrix math
│   ├── sparse_matrix_ops.php  # Sparse matrix operations
│   ├── data_merger.php        # Data merging
│   ├── privacy_protection.php # Privacy controls
│   ├── bookmark_validation.php  # Bookmark validation
│   ├── performance_optimizer.php  # Performance tuning
│   ├── anonymous_session_handler.php  # Anonymous sessions
│   └── user_story_1_logger.php  # User story logging
├── validation/                # Skill validation
│   ├── skill_validator.php    # Main validator
│   ├── skill_validation.php   # Validation logic
│   ├── skill_reviewer.php     # Human review
│   ├── enhanced_skill_reviewer.php  # Enhanced review
│   ├── skill_quality_auditor.php  # Quality auditing
│   ├── skill_installation.php  # Installation validation
│   └── agentskills_validator.php  # AgentSkills format validator
├── security/                  # Security modules
│   ├── security_validator.php  # Validation
│   ├── security_validation.php  # Validation logic
│   ├── security_scanner.php   # Scanning
│   └── security_hardener.php  # Hardening rules
├── templates/                 # Template engine implementations
│   ├── template_engine.php    # Main engine
│   ├── simple_template_engine.php  # Simple implementation
│   └── simple_template_converter.php  # Converter
├── utils/                     # Utility classes
│   ├── i18n.php               # Internationalization
│   ├── cache_manager.php      # Cache management
│   ├── category_manager.php   # Category management
│   ├── config.php             # Config utilities
│   ├── error_handler.php      # Error handling
│   ├── error_formatter.php    # Error formatting
│   ├── error_handling.php     # Error handling logic
│   ├── error_handler_init.php  # Error init
│   └── update_transaction.php  # Update transactions
└── models/                    # Data models
    ├── base_model.php         # Base model class
    ├── user_profile.php       # User profile model
    ├── user_behavior.php      # User behavior model
    ├── bookmark.php           # Bookmark model
    ├── skill_attributes.php   # Skill attributes model
    ├── user_skill_interaction_matrix.php  # Interaction matrix
    ├── item_similarity_matrix.php  # Item similarity
    ├── user_similarity_matrix.php  # User similarity
    ├── recommendation_cache_model.php  # Cache model
    ├── personalization_settings.php  # Settings model
    ├── anonymous_session.php  # Anonymous session model
    ├── error.php              # Error model
    ├── error_context.php      # Error context model
    ├── error_type.php         # Error type model
    ├── error_severity.php     # Error severity model
    └── error_logger.php       # Error logger
```

### `/templates/` - View Templates
PHP templates with Twig-like `{{ variable }}` syntax.

```
templates/
├── layouts/
│   ├── layout.html.php        # Main layout wrapper
│   └── base.html             # Base template
├── pages/
│   ├── index.html.php        # Home page
│   ├── browse.html.php       # Browse skills
│   ├── search.html.php       # Search results
│   ├── skill_details.html.php  # Skill detail page
│   ├── login.html.php        # Login form
│   ├── register.html.php     # Registration form
│   ├── upload.html.php       # Upload form
│   ├── settings.html.php     # User settings
│   ├── profile.html.php      # User profile
│   ├── new_skills.html.php   # New skills page
│   ├── personalized_home.html.php  # Personalized home
│   ├── validation_process.html.php  # Validation process
│   └── error.html.php       # Error page
├── components/
│   ├── recommendation_carousel.html.php  # Rec carousel
│   ├── personalized_feed.html.php  # Personalized feed
│   ├── data_merge_consent.html.php  # Data merge consent
│   └── bookmark_button.html.php  # Bookmark button
└── agent.md                  # Agent instructions template
```

### `/data/` - JSON Data Storage (Database-Free)
All application data stored as JSON files.

```
data/
├── skills.json                # Main skill registry
├── skills_index.json          # Optimized index with ranking
├── users.json                 # User accounts
├── categories.json            # Skill categories
├── users/
│   ├── sessions.json         # Custom session storage
│   ├── users.json            # User data (duplicate)
│   ├── user_evaluations.json # User evaluations
│   ├── user_behaviors.json  # User behavior data
│   ├── personalization_settings.json  # Settings
│   ├── verification_codes.json  # Verification codes
│   ├── email_send_log.json  # Email log
│   └── learning_insights.json  # Learning data
├── comments/
│   └── index.json            # Comment storage
├── ratings/
│   ├── github_*.json        # Per-skill rating files
│   └── ...                  # (one file per skill)
├── favorites/
│   └── index.json           # Favorite/bookmark data
├── likes/
│   ├── test123.json          # Per-skill like files
│   └── github_*.json        # (one file per skill)
├── upvotes/
│   └── github_*.json        # Per-skill upvote files
├── cache/
│   ├── quality_audit_cache.json  # Quality audit cache
│   ├── fetch_history.json   # Fetch history
│   ├── security_scans.json  # Security scan results
│   └── semantic_cache.json  # Semantic search cache
├── skills/                   # Skill data subdirectory
│   ├── skills.json          # (duplicate of root)
│   ├── skills_index.json    # (duplicate of root)
│   ├── categories.json      # Skill categories
│   ├── github_repositories.json  # GitHub repo data
│   ├── converted_agentskills_specs.json  # Converted specs
│   ├── awesome_claude_skills.json  # Awesome list
│   ├── agentskills_official.json  # Official skills
│   ├── agentskills_real.json  # Real skills
│   ├── agentskills_quality.json  # Quality-rated skills
│   └── skill_attributes.json  # Skill attributes
├── skills_agentskills/       # AgentSkills.io imported skills
├── skills_awesome_heilcheng/ # Awesome list skills
├── skills_awesome_skillmatic/  # Skillmatic collections
├── skills_skillport/         # SkillPort collections
├── skills_scientific/        # Scientific skills
├── skills_agent_context/      # Agent context skills
├── soul/                     # Personalization engine data
│   ├── collaborative_filtering/
│   │   ├── user_item_matrix.json  # User-skill interactions
│   │   ├── item_similarities.json  # Item similarity matrix
│   │   └── user_similarities.json  # User similarity matrix
│   ├── user_profiles_index.json  # User profiles
│   ├── pk_votes.json         # PK votes data
│   ├── trust_scores.json     # Trust scores
│   └── scenario_tags.json    # Scenario tags
├── recommendation_cache/
│   └── recommendation_cache.json  # Rec cache
├── reports/
│   ├── update_transactions.json  # Transaction log
│   └── batch_integration_report.json  # Batch report
└── security_scan_results/     # Security scan outputs
```

### `/locales/` - Translations
Internationalization files (JSON format).

```
locales/
├── en/
│   └── messages.json         # English translations
├── zh/
│   ├── messages.json         # Chinese translations
│   └── messages.json.bak     # Backup
├── ja/
│   └── messages.json         # Japanese translations
└── ko/
    └── messages.json         # Korean translations
```

### `/cache/` - Application Caches
```
cache/
├── templates/                 # Compiled templates
├── skills.cache.json         # Skills cache
├── ranking.cache.json        # Ranking cache
└── sessions/                 # PHP session files
```

### `/logs/` - Application Logs
```
logs/
├── php_errors.log            # PHP error log
├── github_fetcher.log        # GitHub fetcher log
├── ranking_update.log        # Ranking update log
└── cron.log                  # Cron job log (Docker)
```

### `/uploads/` - User Uploads
```
uploads/
└── skills/                   # Uploaded skill ZIP files
```

### `/tests/` - Test Suite
```
tests/
├── *.spec.js                 # Playwright E2E tests
├── homepage-walkthrough.test.js  # Homepage walkthrough
├── quick-perf-check.spec.js  # Performance checks
└── ...                       # Additional test files
```

### `/docker/` - Docker Configuration
```
docker/
└── crontab                   # Cron job definitions for container
```

## Key File Reference

| File | Purpose |
|------|---------|
| `config.php` | All application constants and configuration |
| `public/router.php` | Request routing for PHP built-in server |
| `public/index.php` | Home page controller + view |
| `includes/auth.php` | Authentication (OAuth + email) |
| `includes/skill_ranking.php` | Skill ranking system |
| `includes/i18n.php` | Internationalization loader |
| `includes/template_engine.php` | Template engine loader |
| `fetch_github_skills.php` | GitHub skills fetch script |
| `data/skills.json` | Main skill data store |
| `locales/en/messages.json` | English translation keys |
