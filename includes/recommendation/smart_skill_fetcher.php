<?php
/**
 * Smart Skill Fetcher - Intelligent Skill Discovery and Integration
 * For FreeAgentSkills.com
 * 
 * Features:
 * - Multi-source skill fetching (GitHub, awesome lists, etc.)
 * - Quality-based filtering and scoring
 * - Automatic validation integration
 * - Deduplication and merge strategies
 * - Smart categorization
 * - Continuous learning from user interactions
 */

require_once __DIR__ . '/skill_quality_auditor.php';
require_once __DIR__ . '/skill_validation.php';

class SmartSkillFetcher {
    private $skillsFile;
    private $skillsIndexFile;
    private $fetchHistoryFile;
    private $qualityAuditor;
    private $validationService;
    
    // Fetch sources
    const SOURCE_GITHUB = 'github';
    const SOURCE_AWESOME = 'awesome';
    const SOURCE_NPM = 'npm';
    const SOURCE_MARKETPLACE = 'marketplace';
    
    // Quality thresholds
    const MIN_QUALITY_SCORE = 50;
    const MIN_STARS_THRESHOLD = 10;
    const MIN_SECURITY_SCORE = 60;
    
    public function __construct() {
        $this->skillsFile = __DIR__ . '/../data/skills.json';
        $this->skillsIndexFile = __DIR__ . '/../data/skills_index.json';
        $this->fetchHistoryFile = __DIR__ . '/../data/fetch_history.json';
        $this->qualityAuditor = new SkillQualityAuditor();
        $this->validationService = new SkillValidationService();
    }
    
    /**
     * Fetch skills from multiple sources with intelligent filtering
     */
    public function fetchAndIntegrate($options = []) {
        $results = [
            'fetched' => 0,
            'added' => 0,
            'updated' => 0,
            'filtered' => 0,
            'errors' => [],
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        // 1. Fetch from GitHub
        $githubResults = $this->fetchFromGitHub($options);
        $results['fetched'] += $githubResults['fetched'];
        $results['added'] += $githubResults['added'];
        $results['updated'] += $githubResults['updated'];
        $results['filtered'] += $githubResults['filtered'];
        $results['errors'] = array_merge($results['errors'], $githubResults['errors']);
        
        // 2. Fetch from Awesome lists
        $awesomeResults = $this->fetchFromAwesomeLists($options);
        $results['fetched'] += $awesomeResults['fetched'];
        $results['added'] += $awesomeResults['added'];
        $results['updated'] += $awesomeResults['updated'];
        $results['filtered'] += $awesomeResults['filtered'];
        $results['errors'] = array_merge($results['errors'], $awesomeResults['errors']);
        
        // 3. Learn from user interactions to prioritize future fetches
        $this->updateFetchPriorities();
        
        // 4. Save fetch history
        $this->saveFetchHistory($results);
        
        return $results;
    }
    
    /**
     * Fetch skills from GitHub with quality filtering
     */
    private function fetchFromGitHub($options = []) {
        $results = [
            'fetched' => 0,
            'added' => 0,
            'updated' => 0,
            'filtered' => 0,
            'errors' => []
        ];
        
        $limit = $options['limit'] ?? 30;
        $minStars = $options['min_stars'] ?? self::MIN_STARS_THRESHOLD;
        
        // Search queries based on popular AI agent frameworks
        $queries = [
            'claude AI agent skill' => 'claude',
            'openai assistant skill' => 'openai', 
            'AI agent tool' => 'agent',
            'GPT function calling' => 'function',
            'LLM tool integration' => 'llm'
        ];
        
        // Load existing skills for deduplication
        $existingSkills = $this->loadExistingSkills();
        $existingUrls = array_column($existingSkills, 'github_url');
        
        foreach ($queries as $query => $category) {
            // Simulate GitHub search results (in real implementation, use GitHub API)
            $candidates = $this->searchGitHub($query, $limit / count($queries));
            
            foreach ($candidates as $repo) {
                $results['fetched']++;
                
                // Check if already exists
                if (in_array($repo['url'], $existingUrls)) {
                    // Update metrics
                    $this->updateExistingSkill($repo);
                    $results['updated']++;
                    continue;
                }
                
                // Quality check
                if (!$this->passesQualityThreshold($repo, $minStars)) {
                    $results['filtered']++;
                    continue;
                }
                
                // Validate and add
                $skillData = $this->prepareSkillData($repo, self::SOURCE_GITHUB);
                
                // Perform quality audit
                $audit = $this->qualityAuditor->auditSkill($skillData['id'], $skillData);
                $skillData['quality_score'] = $audit['overall_score'];
                $skillData['security_score'] = $audit['security_score'];
                $skillData['usability_score'] = $audit['usability_score'];
                
                // Add to skills
                $this->addSkill($skillData);
                $results['added']++;
                
                $existingSkills[] = $skillData;
                $existingUrls[] = $repo['url'];
            }
        }
        
        return $results;
    }
    
    /**
     * Fetch skills from Awesome lists
     */
    private function fetchFromAwesomeLists($options = []) {
        $results = [
            'fetched' => 0,
            'added' => 0,
            'updated' => 0,
            'filtered' => 0,
            'errors' => []
        ];
        
        $awesomeLists = [
            'https://github.com/awesome-selfhosted/awesome-selfhosted' => 'self-hosted',
            'https://github.com/awesomeai/awesome-ai-agents' => 'ai-agent',
            'https://github.com/huggingface/awesome-llms' => 'llm'
        ];
        
        $existingSkills = $this->loadExistingSkills();
        $existingUrls = array_column($existingSkills, 'github_url');
        
        foreach ($awesomeLists as $listUrl => $category) {
            try {
                // Simulate fetching from awesome list (in real implementation, scrape or use API)
                $items = $this->fetchAwesomeList($listUrl);
                
                foreach ($items as $item) {
                    $results['fetched']++;
                    
                    // Check if exists
                    if (in_array($item['url'], $existingUrls)) {
                        $results['updated']++;
                        continue;
                    }
                    
                    // Quality threshold
                    if (!$this->passesQualityThreshold($item, 5)) {
                        $results['filtered']++;
                        continue;
                    }
                    
                    // Prepare and add
                    $skillData = $this->prepareSkillData($item, self::SOURCE_AWESOME);
                    $skillData['categories'] = array_merge($skillData['categories'], [$category]);
                    
                    // Quality audit
                    $audit = $this->qualityAuditor->auditSkill($skillData['id'], $skillData);
                    $skillData['quality_score'] = $audit['overall_score'];
                    
                    $this->addSkill($skillData);
                    $results['added']++;
                    
                    $existingSkills[] = $skillData;
                    $existingUrls[] = $item['url'];
                }
            } catch (Exception $e) {
                $results['errors'][] = "Failed to fetch {$listUrl}: " . $e->getMessage();
            }
        }
        
        return $results;
    }
    
    /**
     * Search GitHub (simulated - in production use GitHub API)
     */
    private function searchGitHub($query, $limit) {
        // In real implementation, use GitHub API with search endpoint
        // This is a placeholder that returns sample data
        
        $samples = [
            ['name' => 'claude-code-tools', 'full_name' => 'user/claude-code-tools', 
             'url' => 'https://github.com/user/claude-code-tools', 'stars' => 150, 
             'forks' => 30, 'language' => 'TypeScript', 'description' => 'Tools for Claude Code'],
            ['name' => 'ai-agent-framework', 'full_name' => 'org/ai-agent-framework',
             'url' => 'https://github.com/org/ai-agent-framework', 'stars' => 230,
             'forks' => 45, 'language' => 'Python', 'description' => 'AI Agent Development Framework'],
            ['name' => 'gpt-toolkit', 'full_name' => 'dev/gpt-toolkit',
             'url' => 'https://github.com/dev/gpt-toolkit', 'stars' => 89,
             'forks' => 12, 'language' => 'JavaScript', 'description' => 'GPT Function Calling Toolkit'],
            ['name' => 'llm-agents-sdk', 'full_name' => 'company/llm-agents-sdk',
             'url' => 'https://github.com/company/llm-agents-sdk', 'stars' => 312,
             'forks' => 67, 'language' => 'Python', 'description' => 'LLM Agents SDK'],
            ['name' => 'assistant-api-wrapper', 'full_name' => 'dev/assistant-api-wrapper',
             'url' => 'https://github.com/dev/assistant-api-wrapper', 'stars' => 45,
             'forks' => 8, 'language' => 'TypeScript', 'description' => 'OpenAI Assistant API Wrapper']
        ];
        
        // Filter by query relevance (simplified)
        return array_slice($samples, 0, min($limit, count($samples)));
    }
    
    /**
     * Fetch Awesome list (simulated)
     */
    private function fetchAwesomeList($url) {
        // In real implementation, scrape or use awesome-list API
        return [
            ['name' => 'SelfHost App', 'full_name' => 'example/selfhost',
             'url' => 'https://github.com/example/selfhost', 'stars' => 500,
             'description' => 'Self-hosted application'],
            ['name' => 'AI Tools', 'full_name' => 'example/ai-tools',
             'url' => 'https://github.com/example/ai-tools', 'stars' => 300,
             'description' => 'Collection of AI tools']
        ];
    }
    
    /**
     * Check if skill passes quality threshold
     */
    private function passesQualityThreshold($repo, $minStars = 10) {
        // Star threshold
        if (($repo['stars'] ?? 0) < $minStars) {
            return false;
        }
        
        // Has description
        if (empty($repo['description'])) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Prepare skill data from repository info
     */
    private function prepareSkillData($repo, $source) {
        $id = 'github_' . crc32($repo['url']);
        
        $skillData = [
            'id' => $id,
            'name' => $repo['name'] ?? $repo['full_name'],
            'description' => $repo['description'] ?? '',
            'author' => $repo['full_name'] ?? 'unknown',
            'github_url' => $repo['url'],
            'source' => $source,
            'is_github_skill' => true,
            'stars' => $repo['stars'] ?? 0,
            'forks' => $repo['forks'] ?? 0,
            'language' => $repo['language'] ?? 'Unknown',
            'categories' => $this->categorizeSkill($repo),
            'tags' => $this->extractTags($repo),
            'created_at' => $repo['created_at'] ?? date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'fetched_at' => date('Y-m-d H:i:s'),
            'status' => 'pending_review',
            'downloads' => 0,
            'rating' => 0,
            'likes' => 0
        ];
        
        return $skillData;
    }
    
    /**
     * Categorize skill based on repo info
     */
    private function categorizeSkill($repo) {
        $categories = ['general'];
        
        $name = strtolower($repo['name'] ?? '');
        $desc = strtolower($repo['description'] ?? '');
        $lang = strtolower($repo['language'] ?? '');
        
        // Auto-categorize based on keywords
        if (strpos($name, 'claude') !== false || strpos($desc, 'claude') !== false) {
            $categories[] = 'claude';
        }
        if (strpos($name, 'openai') !== false || strpos($desc, 'openai') !== false) {
            $categories[] = 'openai';
        }
        if (strpos($name, 'gpt') !== false || strpos($desc, 'gpt') !== false) {
            $categories[] = 'gpt';
        }
        if (strpos($name, 'agent') !== false || strpos($desc, 'agent') !== false) {
            $categories[] = 'ai-agent';
        }
        if (strpos($name, 'function') !== false || strpos($desc, 'function') !== false) {
            $categories[] = 'function-calling';
        }
        
        // Language-based categorization
        if ($lang === 'python') $categories[] = 'python';
        if ($lang === 'typescript' || $lang === 'javascript') $categories[] = 'javascript';
        
        return array_unique($categories);
    }
    
    /**
     * Extract tags from repo
     */
    private function extractTags($repo) {
        $tags = [];
        
        // Language
        if (!empty($repo['language'])) {
            $tags[] = strtolower($repo['language']);
        }
        
        // From name
        $name = $repo['name'] ?? '';
        if (preg_match_all('/[a-z]+/', strtolower($name), $matches)) {
            $common = ['ai', 'llm', 'gpt', 'agent', 'tool', 'api', 'sdk', 'lib', 'core'];
            foreach ($matches[0] as $match) {
                if (strlen($match) > 2 && !in_array($match, $common)) {
                    $tags[] = $match;
                }
            }
        }
        
        return array_unique(array_slice($tags, 0, 10));
    }
    
    /**
     * Add new skill to database
     */
    private function addSkill($skillData) {
        // Load skills
        $skills = [];
        if (file_exists($this->skillsFile)) {
            $skills = json_decode(file_get_contents($this->skillsFile), true);
            if (!$skills) $skills = [];
        }
        
        $skills[] = $skillData;
        
        // Save
        file_put_contents($this->skillsFile, json_encode($skills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Also add to index
        $this->addToIndex($skillData);
    }
    
    /**
     * Add skill to index
     */
    private function addToIndex($skillData) {
        $index = ['skills' => [], 'last_updated' => date('Y-m-d H:i:s')];
        
        if (file_exists($this->skillsIndexFile)) {
            $index = json_decode(file_get_contents($this->skillsIndexFile), true);
            if (!$index) $index = ['skills' => [], 'last_updated' => date('Y-m-d H:i:s')];
        }
        
        $index['skills'][] = $skillData;
        $index['last_updated'] = date('Y-m-d H:i:s');
        
        file_put_contents($this->skillsIndexFile, json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Update existing skill metrics
     */
    private function updateExistingSkill($repo) {
        // Load and update skills
        $skills = [];
        if (file_exists($this->skillsFile)) {
            $skills = json_decode(file_get_contents($this->skillsFile), true);
        }
        
        foreach ($skills as &$skill) {
            if ($skill['github_url'] === $repo['url']) {
                $skill['stars'] = $repo['stars'];
                $skill['forks'] = $repo['forks'];
                $skill['updated_at'] = date('Y-m-d H:i:s');
                break;
            }
        }
        
        file_put_contents($this->skillsFile, json_encode($skills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Also update index
        $this->updateIndexMetrics($repo);
    }
    
    /**
     * Update skill metrics in index
     */
    private function updateIndexMetrics($repo) {
        if (!file_exists($this->skillsIndexFile)) return;
        
        $index = json_decode(file_get_contents($this->skillsIndexFile), true);
        if (!$index || empty($index['skills'])) return;
        
        foreach ($index['skills'] as &$skill) {
            if ($skill['github_url'] === $repo['url']) {
                $skill['stars'] = $repo['stars'];
                $skill['forks'] = $repo['forks'];
                $skill['updated_at'] = date('Y-m-d H:i:s');
                break;
            }
        }
        
        $index['last_updated'] = date('Y-m-d H:i:s');
        file_put_contents($this->skillsIndexFile, json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Load existing skills
     */
    private function loadExistingSkills() {
        if (!file_exists($this->skillsFile)) {
            return [];
        }
        
        $data = json_decode(file_get_contents($this->skillsFile), true);
        return $data ?: [];
    }
    
    /**
     * Update fetch priorities based on user interactions
     */
    private function updateFetchPriorities() {
        // Analyze user behaviors to find popular categories/tags
        $behaviorsFile = __DIR__ . '/../data/user_behaviors.json';
        
        if (!file_exists($behaviorsFile)) {
            return;
        }
        
        $behaviors = json_decode(file_get_contents($behaviorsFile), true);
        if (!$behaviors || empty($behaviors['behaviors'])) {
            return;
        }
        
        // Count category interests
        $categoryInterests = [];
        
        foreach ($behaviors['behaviors'] as $behavior) {
            // Would need to join with skills to get categories
            // This is simplified
        }
        
        // Save priorities for future fetches
        $prioritiesFile = __DIR__ . '/../data/fetch_priorities.json';
        $priorities = [
            'updated_at' => date('Y-m-d H:i:s'),
            'category_weights' => $categoryInterests ?? [],
            'trending_topics' => $this->getTrendingTopics()
        ];
        
        file_put_contents($prioritiesFile, json_encode($priorities, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Get trending topics from recent activities
     */
    private function getTrendingTopics() {
        // Would analyze recent skills and extract trending topics
        return ['ai-agent', 'claude', 'function-calling', 'llm'];
    }
    
    /**
     * Save fetch history
     */
    private function saveFetchHistory($results) {
        $history = [];
        
        if (file_exists($this->fetchHistoryFile)) {
            $history = json_decode(file_get_contents($this->fetchHistoryFile), true);
            if (!$history) $history = [];
        }
        
        $history[] = $results;
        
        // Keep last 100 records
        if (count($history) > 100) {
            $history = array_slice($history, -100);
        }
        
        file_put_contents($this->fetchHistoryFile, json_encode($history, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Get fetch statistics
     */
    public function getFetchStats() {
        $history = [];
        
        if (file_exists($this->fetchHistoryFile)) {
            $history = json_decode(file_get_contents($this->fetchHistoryFile), true);
        }
        
        $stats = [
            'total_fetched' => 0,
            'total_added' => 0,
            'total_updated' => 0,
            'total_filtered' => 0,
            'fetch_count' => count($history)
        ];
        
        foreach ($history as $record) {
            $stats['total_fetched'] += $record['fetched'] ?? 0;
            $stats['total_added'] += $record['added'] ?? 0;
            $stats['total_updated'] += $record['updated'] ?? 0;
            $stats['total_filtered'] += $record['filtered'] ?? 0;
        }
        
        return $stats;
    }
}

// CLI execution
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($argv[0])) {
    $fetcher = new SmartSkillFetcher();
    $results = $fetcher->fetchAndIntegrate([
        'limit' => $argv[1] ?? 30,
        'min_stars' => $argv[2] ?? 10
    ]);
    
    echo "Smart Fetch Results:\n";
    echo json_encode($results, JSON_PRETTY_PRINT) . "\n";
}
?>
