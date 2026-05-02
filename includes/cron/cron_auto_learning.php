<?php
/**
 * Auto-Learning Cron Job
 * Runs the autonomous learning scheduler
 * 
 * This cron job integrates with the existing cron system and adds
 * intelligent skill discovery, quality auditing, and continuous learning.
 */

require_once __DIR__ . '/auto_learning_scheduler.php';

echo "=================================================\n";
echo "Auto-Learning Scheduler - Cron Job\n";
echo "=================================================\n";
echo "Started at: " . date('Y-m-d H:i:s') . "\n\n";

// Initialize scheduler
$scheduler = new AutoLearningScheduler();

// Get status before run
echo "Current Status:\n";
$status = $scheduler->getStatus();
echo "- Enabled: " . ($status['enabled'] ? 'Yes' : 'No') . "\n";
echo "- Tasks configured: " . count($status['tasks']) . "\n\n";

// Run scheduled tasks
echo "Running scheduled tasks...\n";
$results = $scheduler->runScheduledTasks();

echo "\n--- Results ---\n";
echo "Tasks run: " . $results['tasks_run'] . "\n";
echo "Tasks skipped: " . $results['tasks_skipped'] . "\n";

if (!empty($results['errors'])) {
    echo "\nErrors:\n";
    foreach ($results['errors'] as $error) {
        echo "- {$error}\n";
    }
}

if (!empty($results['details'])) {
    echo "\nTask Details:\n";
    foreach ($results['details'] as $taskName => $detail) {
        echo "\n[{$taskName}]\n";
        
        if (is_array($detail)) {
            foreach ($detail as $key => $value) {
                if (is_array($value)) {
                    echo "  {$key}: " . json_encode($value) . "\n";
                } else {
                    echo "  {$key}: {$value}\n";
                }
            }
        } else {
            echo "  " . $detail . "\n";
        }
    }
}

echo "\nCompleted at: " . date('Y-m-d H:i:s') . "\n";
echo "=================================================\n";

// Usage instructions:
// Linux/Mac: 0 * * * * /usr/bin/php /path/to/includes/cron_auto_learning.php >> /path/to/logs/auto_learning_cron.log 2>&1
// This runs every hour
?>
