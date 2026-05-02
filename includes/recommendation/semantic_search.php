<?php
/**
 * Semantic Search Service for FreeAgentSkills.com
 * 
 * This service integrates with an LLM API to provide semantic search capabilities
 * for finding skills based on meaning rather than keyword matching.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/skill_validation.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Assuming OpenAI PHP SDK is installed via Composer

class SemanticSearchService 
{
    private $client;
    private $model;
    private $skillValidator;
    
    public function __construct() 
    {
        // Initialize skill validator
        $this->skillValidator = new SkillValidationService();
        
        // Load configuration from environment or config file
        $this->model = $_ENV['DEFAULT_MODEL'] ?? 'nvidia/nemotron-3-nano-30b-a3b';
        
        // Initialize the OpenAI client
        $baseUrl = $_ENV['NVIDIA_BASE_URL'] ?? 'https://integrate.api.nvidia.com/v1';
        $apiKey = $_ENV['NVIDIA_API_KEY_1'] ?? '';
        
        if (empty($apiKey)) {
            throw new Exception("NVIDIA API key not configured");
        }
        
        // Initialize the OpenAI client
        $this->client = \OpenAI::factory()
            ->withBaseUri($baseUrl)
            ->withHttpHeader('Authorization', 'Bearer ' . $apiKey)
            ->withHttpHeader('Content-Type', 'application/json')
            ->make();
    }

    /**
     * Perform semantic search for skills based on user query
     */
    public function searchSkills($query, $limit = 10, $useReasoning = true) 
    {
        try {
            // Load skills from JSON file
            $skillsFile = __DIR__ . '/../data/skills.json';
            if (!file_exists($skillsFile)) {
                return [
                    'success' => false,
                    'query' => $query,
                    'results' => [],
                    'semantic_match' => false,
                    'error' => 'Skills data file not found'
                ];
            }
            
            $allSkills = json_decode(file_get_contents($skillsFile), true);
            $skills = $allSkills['skills'] ?? [];
            
            // Check if we have a cached result for this query
            $cachedResult = $this->getCachedResult($query);
            if ($cachedResult) {
                // Update the cache timestamp and return cached result
                $this->updateSemanticCache($query, $cachedResult);
                return [
                    'success' => true,
                    'query' => $query,
                    'results' => $cachedResult,
                    'semantic_match' => true,
                    'model_used' => $this->model,
                    'reasoning_used' => false, // Cached results don't use reasoning
                    'total_results' => count($cachedResult),
                    'cached' => true
                ];
            }
            
            // Prepare the system message to guide the LLM
            $systemMessage = "You are a semantic search assistant for AI skills. Given a user's query, identify the key concepts and suggest relevant skills that match the semantic meaning rather than just keyword matching. Respond with a list of relevant skill IDs that match the user's intent in the format: ['skill_id_1', 'skill_id_2', ...]";
            
            // Prepare the user message with more context
            $userMessage = "Query: {$query}\n\nPlease respond with only the skill IDs that match the user's intent in the format: ['skill_id_1', 'skill_id_2', ...]";
            
            // Create the completion request
            $response = $this->client->chat()->create([
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemMessage],
                    ['role' => 'user', 'content' => $userMessage]
                ],
                'temperature' => 0.3,
                'max_tokens' => 500
            ]);

            // Extract the response
            $content = $response->choices[0]->message->content;
            
            // Process the response to extract relevant skill IDs
            $relevantSkills = $this->extractSkillIds($content, $skills);
            
            // Retrieve the actual skill data
            $results = [];
            foreach ($skills as $skill) {
                if (in_array($skill['id'], $relevantSkills) && count($results) < $limit) {
                    $results[] = $skill;
                }
            }
            
            // Rank results based on relevance, popularity, and recency
            $rankedResults = $this->rankResults($results, $query);
            
            // Update cache with results
            $this->updateSemanticCache($query, $rankedResults);
            
            return [
                'success' => true,
                'query' => $query,
                'results' => $rankedResults,
                'semantic_match' => true,
                'model_used' => $this->model,
                'reasoning_used' => $useReasoning,
                'total_results' => count($rankedResults)
            ];
            
        } catch (Exception $e) {
            // Log the error
            error_log("Semantic search error: " . $e->getMessage());
            
            // Fall back to traditional search
            return $this->fallbackSearch($query, $limit);
        }
    }

    /**
     * Extract skill IDs from LLM response
     */
    private function extractSkillIds($content, $allSkills) 
    {
        // Extract skill IDs from the response using regex
        preg_match_all('/skill_[a-zA-Z0-9_]+/', $content, $matches);
        $potentialIds = $matches[0];
        
        // Verify these IDs actually exist in our skills data
        $validIds = [];
        $skillIds = array_column($allSkills, 'id');
        
        foreach ($potentialIds as $id) {
            if (in_array($id, $skillIds)) {
                $validIds[] = $id;
            }
        }
        
        return array_unique($validIds);
    }

    /**
     * Fallback to traditional keyword search
     */
    private function fallbackSearch($query, $limit) 
    {
        // Implementation of traditional search
        $skillsFile = __DIR__ . '/../data/skills.json';
        
        if (!file_exists($skillsFile)) {
            return [
                'success' => false,
                'query' => $query,
                'results' => [],
                'semantic_match' => false,
                'fallback_used' => true,
                'error' => 'Skills data file not found'
            ];
        }

        $allSkills = json_decode(file_get_contents($skillsFile), true);
        $skills = $allSkills['skills'] ?? [];
        $queryLower = strtolower($query);
        $results = [];

        foreach ($skills as $skill) {
            $match = false;
            
            // Check various fields for keyword match
            if (strpos(strtolower($skill['name'] ?? ''), $queryLower) !== false) {
                $match = true;
            } elseif (strpos(strtolower($skill['description'] ?? ''), $queryLower) !== false) {
                $match = true;
            } elseif (is_array($skill['tags'] ?? [])) {
                foreach ($skill['tags'] as $tag) {
                    if (strpos(strtolower($tag), $queryLower) !== false) {
                        $match = true;
                        break;
                    }
                }
            } elseif (is_array($skill['categories'] ?? [])) {
                foreach ($skill['categories'] as $category) {
                    if (strpos(strtolower($category), $queryLower) !== false) {
                        $match = true;
                        break;
                    }
                }
            }
            
            if ($match && count($results) < $limit) {
                $results[] = $skill;
            }
        }

        return [
            'success' => true,
            'query' => $query,
            'results' => $results,
            'semantic_match' => false,
            'fallback_used' => true,
            'total_results' => count($results)
        ];
    }
    
    /**
     * Generate embeddings for skills to enable semantic search
     */
    public function generateSkillEmbeddings() 
    {
        // This would normally connect to an embedding API
        // For now, we'll just return a success message
        return [
            'success' => true,
            'message' => 'Skill embeddings generation would happen here in a full implementation'
        ];
    }
    
    /**
     * Get cached result for a query if it exists and hasn't expired
     */
    public function getCachedResult($query) 
    {
        $cacheFile = __DIR__ . '/../data/semantic_cache.json';
        
        if (!file_exists($cacheFile)) {
            return null;
        }
        
        $cache = json_decode(file_get_contents($cacheFile), true);
        $queryHash = md5($query);
        
        // Find the cached entry for this query
        foreach ($cache['semantic_cache'] as $entry) {
            if ($entry['query_hash'] === $queryHash) {
                // Check if the cache entry has expired
                $now = new DateTime();
                $expiry = new DateTime($entry['expires_at']);
                
                if ($now < $expiry) {
                    // Return the cached skills
                    $skillsFile = __DIR__ . '/../data/skills.json';
                    if (!file_exists($skillsFile)) {
                        return null;
                    }
                    
                    $allSkills = json_decode(file_get_contents($skillsFile), true);
                    $cachedSkills = [];
                    
                    foreach ($allSkills['skills'] as $skill) {
                        if (in_array($skill['id'], $entry['related_skills'])) {
                            $cachedSkills[] = $skill;
                        }
                    }
                    
                    return $cachedSkills;
                } else {
                    // Entry has expired, remove it
                    $this->removeExpiredCacheEntries();
                    return null;
                }
            }
        }
        
        return null;
    }
    
    /**
     * Remove expired cache entries
     */
    private function removeExpiredCacheEntries() 
    {
        $cacheFile = __DIR__ . '/../data/semantic_cache.json';
        
        if (!file_exists($cacheFile)) {
            return;
        }
        
        $cache = json_decode(file_get_contents($cacheFile), true);
        $now = new DateTime();
        
        // Filter out expired entries
        $validEntries = [];
        foreach ($cache['semantic_cache'] as $entry) {
            $expiry = new DateTime($entry['expires_at']);
            if ($now < $expiry) {
                $validEntries[] = $entry;
            }
        }
        
        // Update the cache with only valid entries
        $cache['semantic_cache'] = $validEntries;
        $cache['metadata']['last_updated'] = date('c');
        $cache['metadata']['total_count'] = count($validEntries);
        
        // Save the updated cache
        file_put_contents($cacheFile, json_encode($cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Update the semantic cache with new relationships
     */
    public function updateSemanticCache($query, $results) 
    {
        $cacheFile = __DIR__ . '/../data/semantic_cache.json';
        
        if (!file_exists($cacheFile)) {
            $cache = [
                'semantic_cache' => [],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 0
                ]
            ];
        } else {
            $cache = json_decode(file_get_contents($cacheFile), true);
        }
        
        // Create a hash of the query for caching
        $queryHash = md5($query);
        
        // Add or update the cached result
        $cacheEntry = [
            'id' => $queryHash,
            'query_hash' => $queryHash,
            'query_text' => $query,
            'related_skills' => array_column($results, 'id'),
            'similarity_scores' => [], // Would contain actual similarity scores in a full implementation
            'created_at' => date('c'),
            'expires_at' => date('c', strtotime('+1 day')), // Expires in 1 day
            'query_vector' => [] // Would contain actual vector in a full implementation
        ];
        
        // Remove existing entry if it exists
        $cache['semantic_cache'] = array_filter(
            $cache['semantic_cache'], 
            function($entry) use ($queryHash) {
                return $entry['query_hash'] !== $queryHash;
            }
        );
        
        // Add new entry
        $cache['semantic_cache'][] = $cacheEntry;
        $cache['metadata']['last_updated'] = date('c');
        $cache['metadata']['total_count'] = count($cache['semantic_cache']);
        
        // Save the updated cache
        file_put_contents($cacheFile, json_encode($cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true,
            'message' => 'Semantic cache updated successfully'
        ];
    }
    
    /**
     * Rank results based on relevance, popularity, and recency
     */
    private function rankResults($results, $query) 
    {
        // Calculate relevance scores based on various factors
        $rankedResults = array_map(function($skill) use ($query) {
            // Calculate a composite score based on multiple factors
            $relevanceScore = 0;
            
            // Factor 1: Rating (0-5 scale, normalized to 0-1)
            $relevanceScore += ($skill['rating'] / 5.0) * 0.3; // 30% weight
            
            // Factor 2: Download count (normalized)
            $maxDownloads = 10000; // Assuming max downloads for normalization
            $relevanceScore += min($skill['downloads'] / $maxDownloads, 1.0) * 0.2; // 20% weight
            
            // Factor 3: Recent activity bonus (if skill was recently updated)
            $dateUpdated = new DateTime($skill['updated_at']);
            $now = new DateTime();
            $daysSinceUpdate = $now->diff($dateUpdated)->days;
            if ($daysSinceUpdate <= 14) { // Bonus for skills updated in last 14 days
                $relevanceScore += 0.1; // 10% bonus
            }
            
            // Factor 4: Category match (if query matches categories)
            $queryLower = strtolower($query);
            $categoryMatch = false;
            foreach ($skill['categories'] as $category) {
                if (strpos(strtolower($category), $queryLower) !== false) {
                    $categoryMatch = true;
                    break;
                }
            }
            if ($categoryMatch) {
                $relevanceScore += 0.15; // 15% bonus
            }
            
            // Factor 5: Tag match (if query matches tags)
            $tagMatch = false;
            foreach ($skill['tags'] as $tag) {
                if (strpos(strtolower($tag), $queryLower) !== false) {
                    $tagMatch = true;
                    break;
                }
            }
            if ($tagMatch) {
                $relevanceScore += 0.15; // 15% bonus
            }
            
            // Factor 6: Name/description match (bonus for keyword matches)
            $nameMatch = strpos(strtolower($skill['name']), $queryLower) !== false;
            $descMatch = strpos(strtolower($skill['description']), $queryLower) !== false;
            if ($nameMatch || $descMatch) {
                $relevanceScore += 0.1; // 10% bonus
            }
            
            // Ensure score doesn't exceed 1.0
            $relevanceScore = min($relevanceScore, 1.0);
            
            // Add the calculated score to the skill
            $skill['relevance_score'] = $relevanceScore;
            return $skill;
        }, $results);
        
        // Sort by relevance score (descending)
        usort($rankedResults, function($a, $b) {
            return $b['relevance_score'] <=> $a['relevance_score'];
        });
        
        return $rankedResults;
    }
    
    /**
     * Add performance monitoring to semantic search
     */
    public function searchSkillsWithMonitoring($query, $limit = 10, $useReasoning = true) 
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        $result = $this->searchSkills($query, $limit, $useReasoning);
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        $memoryUsed = $endMemory - $startMemory;
        
        // Log performance metrics
        error_log(sprintf(
            "Semantic Search Performance - Query: '%s', Time: %.2f ms, Memory: %d bytes, Results: %d",
            substr($query, 0, 50), // Log first 50 chars of query
            $executionTime,
            $memoryUsed,
            count($result['results'] ?? [])
        ));
        
        // Add performance data to result if needed
        $result['execution_time_ms'] = round($executionTime, 2);
        $result['memory_used_bytes'] = $memoryUsed;
        
        return $result;
    }
}

// Example usage:
/*
$semanticSearch = new SemanticSearchService();
$results = $semanticSearch->searchSkills("Analyze social media data and generate reports", 5);
print_r($results);
*/
?>