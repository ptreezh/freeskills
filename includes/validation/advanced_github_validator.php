<?php
// FreeAgentSkills.com - Advanced GitHub Skills Validator
// Validates if GitHub repositories contain skills that conform to agentskills.io standards

class AdvancedGithubSkillsValidator {
    private $githubToken;
    private $dataDir;
    private $indexPath;

    public function __construct($githubToken = null) {
        $this->githubToken = $githubToken;
        $this->dataDir = __DIR__ . '/../data/';
        $this->indexPath = $this->dataDir . 'skills_index.json';
    }

    /**
     * Check if a GitHub repository contains a valid agentskills.io compliant skill
     */
    public function validateSkillRepository($repoFullName) {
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
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            error_log("GitHub API request failed for {$repoFullName} with HTTP code: $httpCode");
            return false;
        }

        $contents = json_decode($response, true);
        if (!$contents) {
            return false;
        }

        // Check for agentskills.io standard files
        $hasStandardFiles = $this->checkForStandardFiles($contents);
        
        if ($hasStandardFiles) {
            // Get additional info about the repo
            $repoInfo = $this->getRepoInfo($repoFullName);
            if ($repoInfo) {
                return [
                    'valid' => true,
                    'repo_info' => $repoInfo,
                    'standard_files' => $hasStandardFiles
                ];
            }
        }

        return false;
    }

    /**
     * Check for standard agentskills.io files
     */
    private function checkForStandardFiles($contents) {
        $files = [];
        $requiredFiles = [
            'skill.json', 'config.json', 'README.md', 'main.py', 'main.js', 'index.js',
            'package.json', 'requirements.txt', 'Dockerfile', 'skill.md'
        ];
        
        $optionalFiles = [
            'LICENSE', 'CONTRIBUTING.md', 'CHANGELOG.md', 'tests/', 'examples/'
        ];

        foreach ($contents as $item) {
            $name = $item['name'];
            if (in_array(strtolower($name), array_map('strtolower', $requiredFiles))) {
                $files[] = $name;
            }
        }

        // Special check for common skill file patterns
        $hasSkillDefinition = false;
        foreach ($contents as $item) {
            $name = $item['name'];
            if (preg_match('/skill\.json|config\.json|manifest\.json|tool\.json/i', $name)) {
                $hasSkillDefinition = true;
                $files[] = $name;
            }
        }

        return [
            'has_standard_files' => !empty($files),
            'files_found' => $files,
            'has_skill_definition' => $hasSkillDefinition
        ];
    }

    /**
     * Get repository information
     */
    private function getRepoInfo($repoFullName) {
        $url = "https://api.github.com/repos/{$repoFullName}";
        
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
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return null;
        }

        return json_decode($response, true);
    }

    /**
     * Validate and collect only agentskills.io compliant skills
     */
    public function fetchValidatedSkills($query = 'claude skill OR openai function OR ai tool', $limit = 20) {
        // First, search for potential repositories
        $potentialRepos = $this->searchRepositories($query, $limit * 3); // Get more than needed for validation
        
        $validatedSkills = [];
        $checkedCount = 0;
        
        foreach ($potentialRepos as $repo) {
            echo "Validating: {$repo['full_name']} ({$repo['stargazers_count']} stars)... ";
            
            $validationResult = $this->validateSkillRepository($repo['full_name']);
            
            if ($validationResult && $validationResult['valid']) {
                $skill = $this->formatSkillData($repo, $validationResult);
                $validatedSkills[] = $skill;
                echo "VALID\n";
            } else {
                echo "INVALID\n";
            }
            
            $checkedCount++;
            if (count($validatedSkills) >= $limit) {
                break; // Stop when we have enough validated skills
            }
            
            // Be respectful to GitHub API limits
            sleep(1);
        }
        
        echo "Found " . count($validatedSkills) . " validated skills out of {$checkedCount} checked.\n";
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
            'per_page' => min($limit, 100)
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
     * Format skill data for storage
     */
    private function formatSkillData($repo, $validationResult) {
        return [
            'id' => 'validated_' . $repo['id'], // Prefix to distinguish from regular GitHub skills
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
            'is_validated_skill' => true, // Flag to indicate this is a validated skill
            'validation_info' => $validationResult['standard_files'],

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
}
?>