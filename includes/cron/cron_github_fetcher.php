<?php
// FreeAgentSkills.com - GitHub Skills Fetcher Cron Job
// Fetches popular AI skills from GitHub and integrates them into the local system

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/github_skills_fetcher.php';

echo "Starting GitHub Skills Fetcher Cron Job...\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

// Initialize the fetcher
// You can add your GitHub token here to increase API rate limits
// $fetcher = new GithubSkillsFetcher('your_github_token_here');
$fetcher = new GithubSkillsFetcher();

// Fetch and integrate popular skills
$limit = 60; // Number of skills to fetch
$success = $fetcher->fetchAndIntegratePopularSkills($limit);

if ($success) {
    echo "\nGitHub Skills Fetcher completed successfully.\n";
    
    // Generate a report
    $indexPath = __DIR__ . '/data/skills_index.json';
    if (file_exists($indexPath)) {
        $index = json_decode(file_get_contents($indexPath), true);
        $totalSkills = count($index['skills'] ?? []);
        $githubSkills = 0;
        foreach ($index['skills'] ?? [] as $skill) {
            if (isset($skill['is_github_skill']) && $skill['is_github_skill']) {
                $githubSkills++;
            }
        }
        
        echo "Total skills in index: $totalSkills\n";
        echo "GitHub skills: $githubSkills\n";
        echo "Last updated: " . ($index['last_updated'] ?? 'Unknown') . "\n";
    }
} else {
    echo "\nGitHub Skills Fetcher failed.\n";
}

echo "\nCron job completed.\n";

// Usage instructions for cron:
// To run this daily at 2 AM, add this line to your crontab (Linux/Mac) or scheduled tasks (Windows):
// 0 2 * * * /usr/bin/php /path/to/freeagentskills/includes/cron_github_fetcher.php >> /path/to/freeagentskills/logs/github_fetcher.log 2>&1
?>