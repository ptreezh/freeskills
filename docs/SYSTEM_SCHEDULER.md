# FreeAgentSkills.com - System Scheduler Configuration

## Overview
This document describes the scheduled tasks that run automatically in the FreeAgentSkills.com system.

## Scheduled Tasks

### 1. Ranking Updates
- **Frequency**: Every 4 hours
- **Script**: `update_rankings.php`
- **Purpose**: Recalculates skill rankings based on usage, ratings, and other metrics
- **Details**: Updates the hybrid ranking system combining local usage metrics with GitHub popularity (stars, forks)

### 2. Similarity Matrix Updates
- **Frequency**: Daily at 2 AM
- **Script**: `update_similarity_matrices.php`
- **Purpose**: Recalculates user and skill similarity matrices for collaborative filtering
- **Details**: Updates user-to-user and skill-to-skill similarity scores based on latest behavior data

### 3. GitHub Skill Fetching
- **Frequency**: Daily at 2 AM (different day segments)
- **Script**: `fetch_github_skills.php`
- **Purpose**: Automatically fetches popular AI skills from GitHub
- **Details**: Maintains GitHub metrics (stars, forks) for ranking system

### 4. Data Backup
- **Frequency**: Daily at 3 AM
- **Purpose**: Backs up critical JSON data files
- **Details**: Creates timestamped backups of all data directories

## Scheduler Implementation

The system supports multiple scheduling methods:

### Docker Environment
- Cron jobs configured in docker-compose.yml
- Automatic startup with the application container

### Standalone Environment
- Windows: Use Task Scheduler with start_ranking_scheduler.bat
- Linux/Unix: Use system cron with appropriate timing

## Configuration

The scheduler can be configured by modifying:
- `scheduler_rankings.php` - Main scheduling logic
- `update_rankings.php` - Ranking update implementation
- `data/ranking_update_status.json` - Status tracking file

## Monitoring

Scheduler status is tracked in:
- `data/ranking_update_status.json` - Last run and next scheduled time
- `logs/ranking_updates.log` - Detailed execution logs