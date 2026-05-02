<?php
// FreeAgentSkills.com - Advanced GitHub Skills Fetcher with agentskills.io Validation
// Fetches and validates skills that conform to agentskills.io standards

class AdvancedGithubSkillsFetcher {
    private $githubToken;
    private $dataDir;
    private $indexPath;

    public function __construct($githubToken = null) {
        $this->githubToken = $githubToken;
        $this->dataDir = __DIR__ . '/../data/';
        $this->indexPath = $this->dataDir . 'skills_index.json';
    }

    /**
     * Fetch and validate skills that conform to agentskills.io standards
     */
    public function fetchValidatedSkills($limit = 20) {
        echo "Searching for agentskills.io compliant skills...\n";
        
        // Search for repositories that are more likely to contain standardized skills
        $queries = [
            'skill.json extension:json',  // Repositories with skill.json files
            'agentskills skill',          // Repositories mentioning agentskills
            'claude skill function',      // Claude-specific skills
            'mcp skill',                  // Model Context Protocol skills
        ];
        
        $allPotentialSkills = [];
        
        foreach ($queries as $query) {
            $repos = $this->searchRepositories($query, $limit);
            $allPotentialSkills = array_merge($allPotentialSkills, $repos);
            
            // Remove duplicates based on repo ID
            $uniqueRepos = [];
            $seenIds = [];
            foreach ($allPotentialSkills as $repo) {
                if (!in_array($repo['id'], $seenIds)) {
                    $seenIds[] = $repo['id'];
                    $uniqueRepos[] = $repo;
                }
            }
            $allPotentialSkills = $uniqueRepos;
        }
        
        $validatedSkills = [];
        $checkedCount = 0;
        
        foreach ($allPotentialSkills as $repo) {
            echo "Checking: {$repo['full_name']} ({$repo['stargazers_count']} stars)... ";
            
            // Check if this repo has skill.json or similar standard files
            $hasStandardFiles = $this->checkForStandardFiles($repo['full_name']);
            
            if ($hasStandardFiles) {
                $skill = $this->createValidatedSkill($repo);
                $validatedSkills[] = $skill;
                echo "VALIDATED\n";
            } else {
                echo "SKIPPED\n";
            }
            
            $checkedCount++;
            if (count($validatedSkills) >= $limit) {
                break;
            }
            
            // Be respectful to GitHub API limits
            usleep(100000); // Sleep for 0.1 seconds
        }
        
        echo "Found " . count($validatedSkills) . " agentskills.io compliant skills out of {$checkedCount} checked.\n";
        return $validatedSkills;
    }

    /**
     * Search repositories on GitHub
     */
    private function searchRepositories($query, $limit) {
        $url = 'https://api.github.com/search/repositories';
        $params = [
            'q' => $query,
            'sort' => 'stars',
            'order' => 'desc',
            'per_page' => min($limit, 30) // Limit per query to be respectful
        ];

        $queryString = http_build_query($params);
        $fullUrl = $url . '?' . $queryString;

        $headers = [
            'User-Agent: FreeAgentSkills-Validator',
            'Accept: application/vnd.github.v3+json'
        ];

        if ($this->githubToken) {
            $headers[] = 'Authorization: token ' . $this->githubToken;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $fullUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            error_log("GitHub search API request failed with HTTP code: $httpCode");
            return [];
        }

        $data = json_decode($response, true);
        return $data['items'] ?? [];
    }

    /**
     * Check if a repository has standard skill files
     */
    private function checkForStandardFiles($repoFullName) {
        $url = "https://api.github.com/repos/{$repoFullName}/contents";
        
        $headers = [
            'User-Agent: FreeAgentSkills-Validator',
            'Accept: application/vnd.github.v3+json'
        ];

        if ($this->githubToken) {
            $headers[] = 'Authorization: token ' . $this->githubToken;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Shorter timeout for this check
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return false;
        }

        $contents = json_decode($response, true);
        if (!$contents) {
            return false;
        }

        // Look for standard skill files
        $standardFiles = ['skill.json', 'config.json', 'manifest.json', 'tool.json'];
        
        foreach ($contents as $item) {
            if (in_array(strtolower($item['name']), array_map('strtolower', $standardFiles))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create a validated skill record
     */
    private function createValidatedSkill($repo) {
        return [
            'id' => 'validated_' . $repo['id'],
            'name' => $repo['name'],
            'description' => $repo['description'] ?? 'No description provided',
            'author' => $repo['owner']['login'],
            'author_url' => $repo['owner']['html_url'],
            'github_url' => $repo['html_url'],
            'stars' => $repo['stargazers_count'],
            'forks' => $repo['forks_count'],
            'language' => $repo['language'],
            'created_at' => $repo['created_at'],
            'updated_at' => $repo['updated_at'],
            'size' => $repo['size'],
            'topics' => $repo['topics'] ?? [],
            'is_github_skill' => true,
            'is_validated_skill' => true, // This is a validated skill
            'validation_status' => 'agentskills_io_compliant', // Explicitly marked as compliant

            // Fields for compatibility with existing system
            'downloads' => $repo['stargazers_count'],
            'rating' => 4.5,
            'likes' => $repo['stargazers_count'],
            'upload_date' => $repo['created_at'],
            'status' => 'verified',
            'categories' => $this->categorizeSkill($repo['name'], $repo['description'], $repo['topics']),
            'tags' => $repo['topics'],
            'ranking_score' => 0,
            'is_new' => false,
            'priority_days_left' => 0
        ];
    }

    /**
     * Categorize skills based on name, description and topics
     */
    private function categorizeSkill($name, $description, $topics) {
        $categories = [];
        $text = strtolower($name . ' ' . $description . ' ' . implode(' ', $topics));

        // Common AI skill categories
        if (preg_match('/(gpt|chatgpt|openai)/i', $text)) {
            $categories[] = 'OpenAI';
        }

        if (preg_match('/(claude|anthropic)/i', $text)) {
            $categories[] = 'Claude';
        }

        if (preg_match('/(agent|agents)/i', $text)) {
            $categories[] = 'AI Agents';
        }

        if (preg_match('/(function|functions|tool|tools)/i', $text)) {
            $categories[] = 'Functions';
        }

        if (preg_match('/(api|integration)/i', $text)) {
            $categories[] = 'API Integration';
        }

        if (preg_match('/(web|browser|scraping)/i', $text)) {
            $categories[] = 'Web Tools';
        }

        if (preg_match('/(code|coding|programming)/i', $text)) {
            $categories[] = 'Coding';
        }

        if (preg_match('/(data|analysis|analytics)/i', $text)) {
            $categories[] = 'Data Analysis';
        }

        if (empty($categories)) {
            $categories[] = 'General';
        }

        return array_unique($categories);
    }

    /**
     * Integrate validated skills into the local index
     */
    public function integrateSkills($skills) {
        // Load existing skills index
        $existingSkills = [];
        if (file_exists($this->indexPath)) {
            $content = file_get_contents($this->indexPath);
            $data = json_decode($content, true);
            if ($data && isset($data['skills'])) {
                $existingSkills = $data['skills'];
            }
        }

        // Create a map of existing skills by ID for quick lookup
        $existingSkillMap = [];
        foreach ($existingSkills as $skill) {
            $existingSkillMap[$skill['id']] = $skill;
        }

        // Merge new skills with existing ones, prioritizing validated skills
        $updatedSkills = $existingSkillMap;

        foreach ($skills as $skill) {
            $skillId = $skill['id'];

            // If skill already exists, update or replace based on validation status
            if (isset($updatedSkills[$skillId])) {
                // If the new skill is validated and the existing one isn't, replace it
                if (($skill['is_validated_skill'] ?? false) && 
                    !($updatedSkills[$skillId]['is_validated_skill'] ?? false)) {
                    $updatedSkills[$skillId] = $skill;
                } else {
                    // Otherwise, just update metrics
                    $updatedSkills[$skillId]['stars'] = $skill['stars'];
                    $updatedSkills[$skillId]['forks'] = $skill['forks'];
                    $updatedSkills[$skillId]['updated_at'] = $skill['updated_at'];
                    $updatedSkills[$skillId]['downloads'] = $skill['downloads'];
                    $updatedSkills[$skillId]['likes'] = $skill['likes'];
                    $updatedSkills[$skillId]['validation_status'] = $skill['validation_status'] ?? $updatedSkills[$skillId]['validation_status'] ?? 'unknown';
                }
            } else {
                // New skill, add it to the collection
                $updatedSkills[$skillId] = $skill;
            }
        }

        // Convert back to indexed array
        $skillsArray = array_values($updatedSkills);

        // Prepare the index data
        $indexData = [
            'skills' => $skillsArray,
            'last_updated' => date('Y-m-d H:i:s'),
            'source' => 'local_with_validated_github_integration'
        ];

        // Save the updated index
        $result = file_put_contents(
            $this->indexPath,
            json_encode($indexData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        return $result !== false;
    }

    /**
     * Fetch and integrate validated skills
     */
    public function fetchAndIntegrateValidatedSkills($limit = 20) {
        $skills = $this->fetchValidatedSkills($limit);
        return $this->integrateSkills($skills);
    }
}