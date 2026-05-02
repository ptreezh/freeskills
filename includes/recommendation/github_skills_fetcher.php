<?php
// FreeAgentSkills.com - GitHub Skills Fetcher
// Fetches popular AI skills from GitHub and integrates them into local system

require_once __DIR__ . '/../vendor/autoload.php';

use CodeBuddy\Skills\Config\SecurityConfig;
use CodeBuddy\Skills\Security\SecurityLogger;
use CodeBuddy\Skills\Security\SSLCertificateValidator;

class GithubSkillsFetcher {
    private $githubToken;
    private $dataDir;
    private $indexPath;
    private SSLCertificateValidator $sslValidator;
    private SecurityLogger $logger;

    public function __construct($githubToken = null) {
        $this->githubToken = $githubToken;
        $this->dataDir = __DIR__ . '/../data/';
        $this->indexPath = $this->dataDir . 'skills_index.json';

        // Initialize security components
        $config = new SecurityConfig();
        $this->sslValidator = new SSLCertificateValidator($config);
        $this->logger = new SecurityLogger();

        // Ensure data directory exists
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
    }

    /**
     * Fetch popular AI skills from GitHub
     */
    public function fetchPopularSkills($query = 'claude skills OR openai functions OR ai agents', $limit = 50) {
        $url = 'https://api.github.com/search/repositories';
        $params = [
            'q' => $query,
            'sort' => 'stars',
            'order' => 'desc',
            'per_page' => min($limit, 100) // GitHub API max is 100 per page
        ];

        $queryString = http_build_query($params);
        $fullUrl = $url . '?' . $queryString;

        $headers = [
            'User-Agent: FreeAgentSkills-Collector',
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

        // Configure SSL verification using SSLCertificateValidator
        $this->sslValidator->configureCurlResource($ch);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // Log SSL connection event
        $this->logger->logSSLConnection($fullUrl, $error === '');

        // Handle errors
        if ($error) {
            error_log("GitHub API request failed: $error");
            return [];
        }

        if ($httpCode !== 200) {
            error_log("GitHub API request failed with HTTP code: $httpCode");
            return [];
        }

        $data = json_decode($response, true);

        if (!$data || !isset($data['items'])) {
            error_log("Invalid response from GitHub API");
            return [];
        }

        $skills = [];
        foreach ($data['items'] as $repo) {
            $skill = [
                'id' => 'github_' . $repo['id'],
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

                // Fields for compatibility with existing system
                'downloads' => $repo['stargazers_count'], // Using stars as proxy for popularity/downloads
                'rating' => 4.5, // Default rating for external skills
                'likes' => $repo['stargazers_count'], // Using stars as proxy for likes
                'upload_date' => $repo['created_at'],
                'status' => 'verified', // External skills are considered verified
                'categories' => $this->categorizeSkill($repo['name'], $repo['description'], $repo['topics']),
                'tags' => $repo['topics'],
                'ranking_score' => 0, // Will be calculated later
                'is_new' => false, // External skills are not new
                'priority_days_left' => 0
            ];

            $skills[] = $skill;
        }

        return $skills;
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
     * Integrate fetched skills into local index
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

        // Merge new skills with existing ones
        $updatedSkills = $existingSkillMap;

        foreach ($skills as $skill) {
            $skillId = $skill['id'];

            // If skill already exists, update only certain fields
            if (isset($updatedSkills[$skillId])) {
                // Update only star count, last updated, and other metrics
                $updatedSkills[$skillId]['stars'] = $skill['stars'];
                $updatedSkills[$skillId]['forks'] = $skill['forks'];
                $updatedSkills[$skillId]['updated_at'] = $skill['updated_at'];
                $updatedSkills[$skillId]['downloads'] = $skill['downloads'];
                $updatedSkills[$skillId]['likes'] = $skill['likes'];
            } else {
                // New skill, add it to collection
                $updatedSkills[$skillId] = $skill;
            }
        }

        // Convert back to indexed array
        $skillsArray = array_values($updatedSkills);

        // Prepare index data
        $indexData = [
            'skills' => $skillsArray,
            'last_updated' => date('Y-m-d H:i:s'),
            'source' => 'local_with_github_integration'
        ];

        // Save updated index
        $result = file_put_contents(
            $this->indexPath,
            json_encode($indexData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );

        return $result !== false;
    }

    /**
     * Fetch and integrate popular skills in one go
     */
    public function fetchAndIntegratePopularSkills($limit = 50) {
        echo "Fetching popular AI skills from GitHub...\n";

        // Fetch different types of skills
        $allSkills = [];

        // Fetch Claude-related skills
        $claudeSkills = $this->fetchPopularSkills('claude skills OR claude functions OR anthropic tools', $limit/3);
        $allSkills = array_merge($allSkills, $claudeSkills);
        echo "Found " . count($claudeSkills) . " Claude-related skills\n";

        // Fetch OpenAI-related skills
        $openaiSkills = $this->fetchPopularSkills('openai functions OR gpt tools OR chatgpt plugins', $limit/3);
        $allSkills = array_merge($allSkills, $openaiSkills);
        echo "Found " . count($openaiSkills) . " OpenAI-related skills\n";

        // Fetch general AI agent skills
        $generalSkills = $this->fetchPopularSkills('ai agents OR autonomous agents OR ai tools', $limit/3);
        $allSkills = array_merge($allSkills, $generalSkills);
        echo "Found " . count($generalSkills) . " general AI skills\n";

        // Integrate all skills
        $success = $this->integrateSkills($allSkills);

        if ($success) {
            echo "Successfully integrated " . count($allSkills) . " skills from GitHub\n";
            return true;
        } else {
            echo "Failed to integrate skills\n";
            return false;
        }
    }
}

// Example usage:
// $fetcher = new GithubSkillsFetcher('your_github_token_here'); // Optional GitHub token for higher rate limits
// $fetcher->fetchAndIntegratePopularSkills(30);
?>
