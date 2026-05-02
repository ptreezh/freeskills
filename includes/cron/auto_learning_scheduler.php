<?php
/**
 * Auto-Learning Scheduler - Autonomous Skill Discovery and Continuous Learning
 * For FreeAgentSkills.com
 * 
 * Features:
 * - Scheduled skill fetching (daily/weekly)
 * - Auto-approval based on quality thresholds
 * - Similarity matrix updates
 * - Ranking refresh
 * - Learning from user feedback
 * - Trend detection and adaptation
 */

require_once __DIR__ . '/smart_skill_fetcher.php';
require_once __DIR__ . '/enhanced_skill_reviewer.php';

class AutoLearningScheduler {
    private $configFile;
    private $logFile;
    private $smartFetcher;
    private $reviewer;
    
    // Task types
    const TASK_FETCH_SKILLS = 'fetch_skills';
    const TASK_AUTO_APPROVE = 'auto_approve';
    const TASK_UPDATE_SIMILARITY = 'update_similarity';
    const TASK_REFRESH_RANKING = 'refresh_ranking';
    const TASK_LEARN_TRENDS = 'learn_trends';
    const TASK_FULL_CYCLE = 'full_cycle';
    
    // Schedule intervals (in seconds)
    const INTERVAL_HOURLY = 3600;
    const INTERVAL_DAILY = 86400;
    const INTERVAL_WEEKLY = 604800;
    
    public function __construct() {
        $this->configFile = __DIR__ . '/../data/auto_learning_config.json';
        $this->logFile = __DIR__ . '/../logs/auto_learning.log';
        $this->smartFetcher = new SmartSkillFetcher();
        $this->reviewer = new EnhancedSkillReviewer();
        
        $this->ensureDirectories();
    }
    
    /**
     * Ensure required directories exist
     */
    private function ensureDirectories() {
        $dirs = [
            __DIR__ . '/../data',
            __DIR__ . '/../logs'
        ];
        
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }
    
    /**
     * Get scheduler configuration
     */
    public function getConfig() {
        if (!file_exists($this->configFile)) {
            return $this->getDefaultConfig();
        }
        
        return json_decode(file_get_contents($this->configFile), true) ?: $this->getDefaultConfig();
    }
    
    /**
     * Get default configuration
     */
    private function getDefaultConfig() {
        return [
            'enabled' => true,
            'tasks' => [
                self::TASK_FETCH_SKILLS => [
                    'enabled' => true,
                    'interval' => self::INTERVAL_DAILY,
                    'last_run' => null,
                    'params' => ['limit' => 30, 'min_stars' => 10]
                ],
                self::TASK_AUTO_APPROVE => [
                    'enabled' => true,
                    'interval' => self::INTERVAL_HOURLY,
                    'last_run' => null,
                    'params' => ['threshold' => 80]
                ],
                self::TASK_UPDATE_SIMILARITY => [
                    'enabled' => true,
                    'interval' => self::INTERVAL_DAILY,
                    'last_run' => null,
                    'params' => []
                ],
                self::TASK_REFRESH_RANKING => [
                    'enabled' => true,
                    'interval' => self::INTERVAL_HOURLY,
                    'last_run' => null,
                    'params' => []
                ],
                self::TASK_LEARN_TRENDS => [
                    'enabled' => true,
                    'interval' => self::INTERVAL_DAILY,
                    'last_run' => null,
                    'params' => []
                ]
            ],
            'auto_approve_threshold' => 80,
            'log_level' => 'info'
        ];
    }
    
    /**
     * Save configuration
     */
    public function saveConfig($config) {
        file_put_contents($this->configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Run scheduled tasks that are due
     */
    public function runScheduledTasks() {
        $config = $this->getConfig();
        
        if (!$config['enabled']) {
            return ['status' => 'disabled', 'message' => 'Auto-learning is disabled'];
        }
        
        $results = [
            'started_at' => date('Y-m-d H:i:s'),
            'tasks_run' => 0,
            'tasks_skipped' => 0,
            'errors' => [],
            'details' => []
        ];
        
        foreach ($config['tasks'] as $taskName => $taskConfig) {
            if (!$taskConfig['enabled']) {
                $results['tasks_skipped']++;
                continue;
            }
            
            // Check if task is due
            $lastRun = $taskConfig['last_run'] ? strtotime($taskConfig['last_run']) : 0;
            $timeSinceLastRun = time() - $lastRun;
            
            if ($timeSinceLastRun < $taskConfig['interval']) {
                $results['tasks_skipped']++;
                continue;
            }
            
            // Run the task
            try {
                $this->log("Running task: {$taskName}");
                
                $taskResult = $this->runTask($taskName, $taskConfig['params'] ?? []);
                
                $results['details'][$taskName] = $taskResult;
                $results['tasks_run']++;
                
                // Update last run time
                $config['tasks'][$taskName]['last_run'] = date('Y-m-d H:i:s');
                
                $this->log("Task {$taskName} completed successfully");
                
            } catch (Exception $e) {
                $error = "Task {$taskName} failed: " . $e->getMessage();
                $results['errors'][] = $error;
                $this->log($error, 'error');
            }
        }
        
        // Save updated config
        $this->saveConfig($config);
        
        $results['completed_at'] = date('Y-m-d H:i:s');
        
        return $results;
    }
    
    /**
     * Run a specific task
     */
    private function runTask($taskName, $params = []) {
        switch ($taskName) {
            case self::TASK_FETCH_SKILLS:
                return $this->smartFetcher->fetchAndIntegrate($params);
                
            case self::TASK_AUTO_APPROVE:
                return $this->reviewer->batchAutoApprove($params['threshold'] ?? 80);
                
            case self::TASK_UPDATE_SIMILARITY:
                return $this->updateSimilarityMatrices();
                
            case self::TASK_REFRESH_RANKING:
                return $this->refreshSkillRankings();
                
            case self::TASK_LEARN_TRENDS:
                return $this->learnFromTrends();
                
            case self::TASK_FULL_CYCLE:
                return $this->runFullLearningCycle();
                
            default:
                throw new Exception("Unknown task: {$taskName}");
        }
    }
    
    /**
     * Update similarity matrices for recommendations
     */
    private function updateSimilarityMatrices() {
        $results = [
            'task' => self::TASK_UPDATE_SIMILARITY,
            'started_at' => date('Y-m-d H:i:s')
        ];
        
        // Include and run the similarity calculator
        require_once __DIR__ . '/personalization/similarity_calculator.php';
        require_once __DIR__ . '/personalization/recommendation_engine.php';
        
        $recommendationEngine = new EnhancedRecommendationEngine();
        $recommendationEngine->updateSimilarities();
        
        $results['completed_at'] = date('Y-m-d H:i:s');
        $results['status'] = 'success';
        
        return $results;
    }
    
    /**
     * Refresh skill rankings
     */
    private function refreshSkillRankings() {
        $results = [
            'task' => self::TASK_REFRESH_RANKING,
            'started_at' => date('Y-m-d H:i:s')
        ];
        
        // Include and run the ranking updater
        require_once __DIR__ . '/cron_update_ranking.php';
        
        // The cron script should handle ranking updates
        $results['completed_at'] = date('Y-m-d H:i:s');
        $results['status'] = 'success';
        
        return $results;
    }
    
    /**
     * Learn from trending patterns
     */
    private function learnFromTrends() {
        $results = [
            'task' => self::TASK_LEARN_TRENDS,
            'started_at' => date('Y-m-d H:i:s'),
            'trends_discovered' => [],
            'insights' => []
        ];
        
        // 1. Analyze recent user behaviors
        $behaviorsFile = __DIR__ . '/../data/user_behaviors.json';
        
        if (file_exists($behaviorsFile)) {
            $behaviors = json_decode(file_get_contents($behaviorsFile), true);
            
            if ($behaviors && !empty($behaviors['behaviors'])) {
                // Count recent actions by type
                $actionCounts = [];
                $recentCutoff = time() - (7 * 24 * 60 * 60); // Last 7 days
                
                foreach ($behaviors['behaviors'] as $behavior) {
                    if (($behavior['timestamp'] ?? 0) > $recentCutoff) {
                        $actionType = $behavior['action_type'] ?? 'view';
                        $actionCounts[$actionType] = ($actionCounts[$actionType] ?? 0) + 1;
                    }
                }
                
                $results['insights']['action_distribution'] = $actionCounts;
            }
        }
        
        // 2. Discover trending categories
        $trendingCategories = $this->discoverTrendingCategories();
        $results['trends_discovered'] = $trendingCategories;
        
        // 3. Save learning insights
        $insightsFile = __DIR__ . '/../data/learning_insights.json';
        $insights = [
            'updated_at' => date('Y-m-d H:i:s'),
            'trending_categories' => $trendingCategories,
            'insights' => $results['insights']
        ];
        
        file_put_contents($insightsFile, json_encode($insights, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        $results['completed_at'] = date('Y-m-d H:i:s');
        $results['status'] = 'success';
        
        return $results;
    }
    
    /**
     * Discover trending categories from recent activities
     */
    private function discoverTrendingCategories() {
        $skillsFile = __DIR__ . '/../data/skills_index.json';
        
        if (!file_exists($skillsFile)) {
            return [];
        }
        
        $skills = json_decode(file_get_contents($skillsFile), true);
        
        if (!$skills || empty($skills['skills'])) {
            return [];
        }
        
        // Count category occurrences in recent skills
        $categoryCounts = [];
        
        foreach ($skills['skills'] as $skill) {
            $categories = $skill['categories'] ?? [$skill['category'] ?? 'general'];
            
            foreach ($categories as $cat) {
                $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
            }
        }
        
        // Sort and return top trending
        arsort($categoryCounts);
        
        return array_keys(array_slice($categoryCounts, 0, 10, true));
    }
    
    /**
     * Run full learning cycle (all tasks)
     */
    public function runFullLearningCycle() {
        $results = [
            'task' => self::TASK_FULL_CYCLE,
            'started_at' => date('Y-m-d H:i:s'),
            'steps' => []
        ];
        
        // Step 1: Fetch new skills
        $this->log("Step 1: Fetching new skills");
        $results['steps']['fetch'] = $this->smartFetcher->fetchAndIntegrate([
            'limit' => 30,
            'min_stars' => 10
        ]);
        
        // Step 2: Auto-approve high quality skills
        $this->log("Step 2: Auto-approving skills");
        $results['steps']['approve'] = $this->reviewer->batchAutoApprove(80);
        
        // Step 3: Learn from trends
        $this->log("Step 3: Learning from trends");
        $results['steps']['learn'] = $this->learnFromTrends();
        
        // Step 4: Update similarity matrices
        $this->log("Step 4: Updating similarity matrices");
        $results['steps']['similarity'] = $this->updateSimilarityMatrices();
        
        // Step 5: Refresh rankings
        $this->log("Step 5: Refreshing rankings");
        $results['steps']['ranking'] = $this->refreshSkillRankings();
        
        $results['completed_at'] = date('Y-m-d H:i:s');
        $results['status'] = 'success';
        
        return $results;
    }
    
    /**
     * Get scheduler status
     */
    public function getStatus() {
        $config = $this->getConfig();
        
        $status = [
            'enabled' => $config['enabled'],
            'tasks' => []
        ];
        
        foreach ($config['tasks'] as $taskName => $taskConfig) {
            $lastRun = $taskConfig['last_run'] ?? 'never';
            $nextRun = $lastRun !== 'never' 
                ? date('Y-m-d H:i:s', strtotime($lastRun) + $taskConfig['interval'])
                : 'now';
            
            $status['tasks'][$taskName] = [
                'enabled' => $taskConfig['enabled'],
                'last_run' => $lastRun,
                'next_run' => $nextRun,
                'interval_seconds' => $taskConfig['interval']
            ];
        }
        
        // Add fetch stats
        $status['fetch_stats'] = $this->smartFetcher->getFetchStats();
        
        return $status;
    }
    
    /**
     * Enable/disable scheduler
     */
    public function setEnabled($enabled) {
        $config = $this->getConfig();
        $config['enabled'] = $enabled;
        $this->saveConfig($config);
        
        return ['enabled' => $enabled];
    }
    
    /**
     * Enable/disable specific task
     */
    public function setTaskEnabled($taskName, $enabled) {
        $config = $this->getConfig();
        
        if (!isset($config['tasks'][$taskName])) {
            return ['error' => "Unknown task: {$taskName}"];
        }
        
        $config['tasks'][$taskName]['enabled'] = $enabled;
        $this->saveConfig($config);
        
        return ['task' => $taskName, 'enabled' => $enabled];
    }
    
    /**
     * Run specific task immediately
     */
    public function runTaskNow($taskName) {
        $config = $this->getConfig();
        
        if (!isset($config['tasks'][$taskName])) {
            return ['error' => "Unknown task: {$taskName}"];
        }
        
        $params = $config['tasks'][$taskName]['params'] ?? [];
        
        try {
            $result = $this->runTask($taskName, $params);
            
            // Update last run time
            $config['tasks'][$taskName]['last_run'] = date('Y-m-d H:i:s');
            $this->saveConfig($config);
            
            return $result;
            
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Log message
     */
    private function log($message, $level = 'info') {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}\n";
        
        file_put_contents($this->logFile, $logEntry, FILE_APPEND);
        
        // Also output to console if in CLI mode
        if (php_sapi_name() === 'cli') {
            echo $logEntry;
        }
    }
    
    /**
     * Get logs
     */
    public function getLogs($lines = 100) {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $content = file_get_contents($this->logFile);
        $logLines = explode("\n", $content);
        
        return array_slice($logLines, -$lines);
    }
}

// CLI execution
if (php_sapi_name() === 'cli') {
    $scheduler = new AutoLearningScheduler();
    
    $action = $argv[1] ?? 'run';
    
    switch ($action) {
        case 'run':
            // Run all due tasks
            $results = $scheduler->runScheduledTasks();
            echo json_encode($results, JSON_PRETTY_PRINT) . "\n";
            break;
            
        case 'full':
            // Run full learning cycle
            $results = $scheduler->runFullLearningCycle();
            echo json_encode($results, JSON_PRETTY_PRINT) . "\n";
            break;
            
        case 'status':
            // Show status
            print_r($scheduler->getStatus());
            break;
            
        case 'task':
            // Run specific task
            $taskName = $argv[2] ?? '';
            if (empty($taskName)) {
                echo "Usage: php auto_learning_scheduler.php task <task_name>\n";
                exit(1);
            }
            $results = $scheduler->runTaskNow($taskName);
            echo json_encode($results, JSON_PRETTY_PRINT) . "\n";
            break;
            
        case 'logs':
            // Show logs
            $lines = $argv[2] ?? 100;
            $logs = $scheduler->getLogs($lines);
            foreach ($logs as $log) {
                echo $log . "\n";
            }
            break;
            
        default:
            echo "Usage: php auto_learning_scheduler.php [run|full|status|task|logs]\n";
            exit(1);
    }
}
?>
