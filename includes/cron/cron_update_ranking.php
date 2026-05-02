<?php
// FreeAgentSkills.com - Cron Job to Update Skill Rankings
// Run this script daily to update ranking scores

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/skill_ranking.php';

// Initialize ranking system
$skillRanking = new SkillRanking(14);

// Update all skill rankings
function updateAllSkillRankings($ranking) {
    $indexPath = __DIR__ . '/../data/skills_index.json';
    
    if (!file_exists($indexPath)) {
        echo "No skills index file found.\n";
        return false;
    }
    
    $index = json_decode(file_get_contents($indexPath), true);
    $skills = $index['skills'] ?? [];
    
    $updatedCount = 0;
    
    foreach ($skills as &$skill) {
        $oldScore = $skill['ranking_score'] ?? 0;
        $newScore = $ranking->calculateRankingScore($skill);
        
        if ($oldScore != $newScore) {
            $skill['ranking_score'] = $newScore;
            $skill['is_new'] = $ranking->isNewSkill($skill['upload_date'] ?? '');
            $skill['priority_days_left'] = $ranking->getPriorityDaysLeft($skill['upload_date'] ?? '');
            $updatedCount++;
        }
    }
    
    // Save updated index
    $index['skills'] = $skills;
    $index['last_ranking_update'] = date('Y-m-d H:i:s');
    
    if (file_put_contents($indexPath, json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        echo "Rankings updated successfully. {$updatedCount} skills had score changes.\n";
        return true;
    } else {
        echo "Failed to save updated rankings.\n";
        return false;
    }
}

// Generate ranking report
function generateRankingReport($ranking) {
    $report = "=== Skill Ranking Report ===\n";
    $report .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";
    
    // Top 10 ranked skills
    $topSkills = $ranking->getRankedSkills(10);
    $report .= "Top 10 Ranked Skills:\n";
    foreach ($topSkills as $index => $skill) {
        $report .= sprintf(
            "%d. %s (Score: %.2f, Downloads: %d, Rating: %.1f)\n",
            $index + 1,
            $skill['name'] ?? 'Unknown',
            $skill['ranking_score'] ?? 0,
            $skill['downloads'] ?? 0,
            $skill['rating'] ?? 0
        );
    }
    
    // New skills (within priority period)
    $newSkills = $ranking->getNewSkills();
    $report .= "\nNew Skills (within 14-day priority period):\n";
    foreach ($newSkills as $skill) {
        $report .= sprintf(
            "- %s (Days left: %d, Score: %.2f)\n",
            $skill['name'] ?? 'Unknown',
            $skill['priority_days_left'] ?? 0,
            $skill['ranking_score'] ?? 0
        );
    }
    
    return $report;
}

// Main execution
echo "Starting skill ranking update...\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

// Update rankings
$updateSuccess = updateAllSkillRankings($skillRanking);

if ($updateSuccess) {
    // Generate and save report
    $report = generateRankingReport($skillRanking);
    $reportFile = __DIR__ . '/../logs/ranking_report_' . date('Y-m-d') . '.log';
    
    if (file_put_contents($reportFile, $report)) {
        echo "Ranking report saved to: {$reportFile}\n";
    }
    
    // Display report
    echo "\n" . $report;
} else {
    echo "Failed to update rankings.\n";
}

echo "\nRanking update completed.\n";

// Usage instructions for cron:
// 0 0 * * * /usr/bin/php /path/to/freeagentskills/includes/cron_update_ranking.php >> /path/to/freeagentskills/logs/cron.log 2>&1